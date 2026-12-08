<?php

namespace App\Services;

use App\Models\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Smalot\PdfParser\Parser;

class PdfExtractionService
{
    /**
     * Extract text from an uploaded file stored on private disk.
     *
     * @return array{status: string, text: string, error: ?string}
     */
    public function extract(UploadedFile $file): array
    {
        $disk = Storage::disk($file->disk);
        if (! $disk->exists($file->stored_path)) {
            return [
                'status' => 'failed',
                'text' => '',
                'error' => 'Stored file could not be located on disk.',
            ];
        }

        $fullPath = $disk->path($file->stored_path);

        if ($file->file_size === 0 || filesize($fullPath) === 0) {
            return [
                'status' => 'empty',
                'text' => '',
                'error' => 'The uploaded file is empty (0 bytes).',
            ];
        }

        if ($file->isImage()) {
            return [
                'status' => 'processed',
                'text' => '',
                'error' => null,
            ];
        }

        $mime = strtolower($file->mime_type);
        $ext = strtolower(pathinfo($file->original_name, PATHINFO_EXTENSION));

        if ($mime === 'application/pdf' || $ext === 'pdf') {
            return $this->extractFromPdf($fullPath);
        }

        if (in_array($ext, ['txt', 'csv', 'tsv', 'md', 'json'], true) || str_starts_with($mime, 'text/')) {
            $raw = @file_get_contents($fullPath);
            if ($raw === false) {
                return [
                    'status' => 'failed',
                    'text' => '',
                    'error' => 'Unable to read text document.',
                ];
            }

            $clean = trim(mb_convert_encoding($raw, 'UTF-8', 'UTF-8, ISO-8859-1'));
            if ($clean === '') {
                return [
                    'status' => 'empty',
                    'text' => '',
                    'error' => 'The uploaded text/CSV document contains no readable text.',
                ];
            }

            return [
                'status' => 'processed',
                'text' => mb_substr($clean, 0, 50000),
                'error' => null,
            ];
        }

        return [
            'status' => 'unsupported',
            'text' => '',
            'error' => "File format ({$file->mime_type}) cannot be parsed as text automatically.",
        ];
    }

    /**
     * Parse PDF text using smalot/pdfparser and handle empty/corrupted PDFs cleanly.
     *
     * @return array{status: string, text: string, error: ?string}
     */
    protected function extractFromPdf(string $fullPath): array
    {
        $header = @file_get_contents($fullPath, false, null, 0, 8);
        if ($header === false || ! str_starts_with($header, '%PDF-')) {
            return [
                'status' => 'corrupted',
                'text' => '',
                'error' => 'Invalid or corrupted PDF header. Please re-export the PDF or upload images/text instead.',
            ];
        }

        try {
            $parser = new Parser;
            $pdf = $parser->parseFile($fullPath);
            $text = trim($pdf->getText());
            $text = preg_replace('/[ \t]+/', ' ', $text) ?? $text;
            $text = preg_replace('/\n{3,}/', "\n\n", $text) ?? $text;

            if ($text === '') {
                return [
                    'status' => 'empty',
                    'text' => '',
                    'error' => 'This PDF has no extractable text (it may be blank or scanned as an image). Please upload a text-based PDF or enter the details manually.',
                ];
            }

            return [
                'status' => 'processed',
                'text' => mb_substr($text, 0, 60000),
                'error' => null,
            ];
        } catch (\Throwable $e) {
            return [
                'status' => 'corrupted',
                'text' => '',
                'error' => 'Failed to parse PDF document (corrupted, malformed, or password-protected): '.$e->getMessage(),
            ];
        }
    }
}
