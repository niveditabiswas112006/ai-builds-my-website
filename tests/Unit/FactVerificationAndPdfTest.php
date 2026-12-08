<?php

namespace Tests\Unit;

use App\Models\Business;
use App\Models\UploadedFile as UploadedFileModel;
use App\Models\User;
use App\Services\FactVerificationService;
use App\Services\PdfExtractionService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class FactVerificationAndPdfTest extends TestCase
{
    use RefreshDatabase;

    public function test_corrupted_and_empty_pdfs_are_handled_gracefully(): void
    {
        Storage::fake('local');
        $user = User::factory()->create();
        $business = Business::factory()->create(['user_id' => $user->id]);

        Storage::disk('local')->put("businesses/{$business->id}/corrupt.pdf", 'not a real pdf binary');
        $corrupt = UploadedFileModel::create([
            'business_id' => $business->id,
            'user_id' => $user->id,
            'file_category' => 'pdf',
            'original_name' => 'corrupt.pdf',
            'stored_path' => "businesses/{$business->id}/corrupt.pdf",
            'disk' => 'local',
            'mime_type' => 'application/pdf',
            'file_size' => 22,
            'sha256_hash' => hash('sha256', 'corrupt'),
        ]);

        Storage::disk('local')->put("businesses/{$business->id}/empty.pdf", '');
        $empty = UploadedFileModel::create([
            'business_id' => $business->id,
            'user_id' => $user->id,
            'file_category' => 'pdf',
            'original_name' => 'empty.pdf',
            'stored_path' => "businesses/{$business->id}/empty.pdf",
            'disk' => 'local',
            'mime_type' => 'application/pdf',
            'file_size' => 0,
            'sha256_hash' => hash('sha256', 'empty'),
        ]);

        $extractor = app(PdfExtractionService::class);
        $this->assertSame('corrupted', $extractor->extract($corrupt)['status']);
        $this->assertSame('empty', $extractor->extract($empty)['status']);

        // Valid minimal PDF containing extractable text with exact xref offsets
        $header = "%PDF-1.4\n";
        $objs = [
            "1 0 obj << /Type /Catalog /Pages 2 0 R >> endobj\n",
            "2 0 obj << /Type /Pages /Kids [3 0 R] /Count 1 >> endobj\n",
            "3 0 obj << /Type /Page /Parent 2 0 R /Resources << /Font << /F1 4 0 R >> >> /MediaBox [0 0 300 144] /Contents 5 0 R >> endobj\n",
            "4 0 obj << /Type /Font /Subtype /Type1 /BaseFont /Helvetica >> endobj\n",
            "5 0 obj << /Length 51 >>\nstream\nBT /F1 12 Tf 20 80 Td (Classic Haircut - \$45) Tj ET\nendstream\nendobj\n",
        ];
        $body = $header;
        $offsets = [];
        foreach ($objs as $obj) {
            $offsets[] = strlen($body);
            $body .= $obj;
        }
        $xrefPos = strlen($body);
        $xref = "xref\n0 6\n0000000000 65535 f \n";
        foreach ($offsets as $off) {
            $xref .= sprintf("%010d 00000 n \n", $off);
        }
        $validPdf = $body.$xref."trailer << /Size 6 /Root 1 0 R >>\nstartxref\n{$xrefPos}\n%%EOF";

        Storage::disk('local')->put("businesses/{$business->id}/valid.pdf", $validPdf);
        $valid = UploadedFileModel::create([
            'business_id' => $business->id,
            'user_id' => $user->id,
            'file_category' => 'pdf',
            'original_name' => 'valid.pdf',
            'stored_path' => "businesses/{$business->id}/valid.pdf",
            'disk' => 'local',
            'mime_type' => 'application/pdf',
            'file_size' => strlen($validPdf),
            'sha256_hash' => hash('sha256', $validPdf),
        ]);

        $validResult = $extractor->extract($valid);
        $this->assertSame('processed', $validResult['status']);
        $this->assertStringContainsString('Classic Haircut', $validResult['text']);
    }

    public function test_fact_verification_strips_forbidden_ai_phrases_and_xss(): void
    {
        $service = app(FactVerificationService::class);
        $verified = [
            'business_name' => 'Saffron Table',
            'city' => 'Boston',
            'phone' => '+1 617 555 0190',
            'email' => 'table@saffron.test',
            'address' => '12 Newbury St',
            'opening_hours' => 'Daily 11am-10pm',
            'services' => [],
            'products' => [['name' => 'Truffle Pasta', 'price' => '$24']],
            'social_links' => [],
            'photos' => [],
        ];

        $payload = [
            'sections' => [
                'about' => [
                    'heading' => '<script>alert(1)</script>Our Kitchen',
                    'description' => 'Created by Artificial Intelligence for Saffron Table. Email fake@spam.com.',
                ],
                'products' => [
                    'items' => [
                        ['name' => 'Truffle Pasta', 'price' => '$24'],
                        ['name' => 'Invented Dish', 'price' => '$999'],
                    ],
                ],
                'contact' => [
                    'phone' => '+1 000 000 0000',
                    'email' => 'wrong@fake.com',
                    'address' => 'Wrong Street',
                ],
            ],
        ];

        $result = $service->validateAndSanitizeWebsiteData($payload, $verified);
        $clean = $result['sanitized'];

        $this->assertSame('alert(1)Our Kitchen', $clean['sections']['about']['heading']);
        $this->assertStringNotContainsStringIgnoringCase('Created by Artificial Intelligence', $clean['sections']['about']['description']);
        $this->assertStringNotContainsString('fake@spam.com', $clean['sections']['about']['description']);
        $this->assertSame('$24', $clean['sections']['products']['items'][0]['price']);
        $this->assertNull($clean['sections']['products']['items'][1]['price']);
        $this->assertSame('+1 617 555 0190', $clean['sections']['contact']['phone']);
    }
}
