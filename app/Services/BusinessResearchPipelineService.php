<?php

namespace App\Services;

use App\Models\Business;
use App\Models\BusinessSource;
use App\Models\ClarificationRequest;
use App\Models\UploadedFile;
use App\Models\VerificationRecord;
use Illuminate\Support\Facades\DB;

class BusinessResearchPipelineService
{
    public function __construct(
        protected PdfExtractionService $pdfExtractor,
        protected WebResearchService $webResearch,
        protected GeminiClientService $gemini,
        protected FactVerificationService $factVerification
    ) {}

    /**
     * Execute the full 8-stage research and extraction pipeline for a business.
     *
     * @return array<int, array<string, mixed>>
     */
    public function run(Business $business): array
    {
        $business->update(['status' => 'researching']);

        $stages = [];

        // Clear previous unconfirmed automated extraction run to keep results fresh and traceable
        DB::transaction(function () use ($business): void {
            $business->extractedDetails()->delete();
            $business->sources()->delete();
            $business->clarificationRequests()->where('status', 'open')->delete();
        });

        // STAGE 1: Reading business information
        $userSource = $business->sources()->create([
            'source_type' => 'user_input',
            'source_name' => 'Owner Submission Form',
            'status' => 'user_provided',
            'raw_excerpt' => json_encode([
                'name' => $business->name,
                'city' => $business->city,
                'full_address' => $business->full_address,
                'category' => $business->category,
                'description' => $business->description,
            ]),
            'fetched_at' => now(),
        ]);

        $this->recordDetail($business, $userSource, null, 'business_name', 'Business Name', $business->name, null, 'Owner Submission Form', null, 'user_provided', 1.0, true);
        $this->recordDetail($business, $userSource, null, 'city', 'City', $business->city, null, 'Owner Submission Form', null, 'user_provided', 1.0, true);

        if (filled($business->full_address)) {
            $this->recordDetail($business, $userSource, null, 'address', 'Business Address', $business->full_address, null, 'Owner Submission Form', null, 'user_provided', 1.0, true);
        }
        if (filled($business->category)) {
            $this->recordDetail($business, $userSource, null, 'category', 'Business Category', $business->category, null, 'Owner Submission Form', null, 'user_provided', 1.0, true);
        }
        if (filled($business->description)) {
            $this->recordDetail($business, $userSource, null, 'description', 'Business Description', $business->description, null, 'Owner Submission Form', null, 'user_provided', 1.0, true);
        }

        $stages[] = [
            'step' => 1,
            'label' => 'Reading business information',
            'status' => 'completed',
            'detail' => "Recorded owner submission for {$business->name} in {$business->city}.",
        ];

        // STAGE 2: Processing uploaded PDF documents & files
        $files = $business->uploadedFiles()->get();
        $processedDocs = 0;
        $emptyOrCorrupted = 0;
        $documentTexts = [];

        foreach ($files as $file) {
            if ($file->isImage()) {
                $file->update(['extraction_status' => 'processed', 'extraction_error' => null]);

                continue;
            }

            $result = $this->pdfExtractor->extract($file);
            $file->update([
                'extraction_status' => $result['status'],
                'extracted_text' => $result['text'] !== '' ? $result['text'] : null,
                'extraction_error' => $result['error'],
            ]);

            $docSource = $business->sources()->create([
                'source_type' => $file->file_category === 'price_list' ? 'uploaded_price_list' : 'uploaded_pdf',
                'source_name' => $file->original_name,
                'status' => $result['status'] === 'processed' ? 'user_provided' : 'unavailable',
                'status_reason' => $result['error'],
                'raw_excerpt' => $result['text'] !== '' ? mb_substr($result['text'], 0, 8000) : null,
                'fetched_at' => now(),
            ]);

            if ($result['status'] === 'processed') {
                $processedDocs++;
                $documentTexts[] = [
                    'file' => $file,
                    'source' => $docSource,
                    'text' => $result['text'],
                ];
            } else {
                $emptyOrCorrupted++;
            }
        }

        $stages[] = [
            'step' => 2,
            'label' => 'Processing uploaded PDF documents',
            'status' => $files->isEmpty() ? 'skipped' : ($emptyOrCorrupted > 0 && $processedDocs === 0 ? 'partial' : 'completed'),
            'detail' => $files->isEmpty()
                ? 'No documents were uploaded.'
                : "Processed {$processedDocs} readable document(s); {$emptyOrCorrupted} unreadable/empty.",
        ];

        // STAGE 3: Extracting price lists and service details
        $extractedServiceCount = 0;
        foreach ($documentTexts as $doc) {
            /** @var UploadedFile $file */
            $file = $doc['file'];
            /** @var BusinessSource $docSource */
            $docSource = $doc['source'];
            $text = $doc['text'];

            $parsed = $this->extractStructuredFromDocumentText($text, $business->name);

            foreach ($parsed['phones'] as $phone) {
                $this->recordDetail($business, $docSource, $file, 'phone', 'Phone Number', $phone, null, $file->original_name, "Uploaded file: {$file->original_name}", 'needs_confirmation', 0.85, false);
            }
            foreach ($parsed['emails'] as $email) {
                $this->recordDetail($business, $docSource, $file, 'email', 'Email Address', $email, null, $file->original_name, "Uploaded file: {$file->original_name}", 'needs_confirmation', 0.90, false);
            }
            if (! empty($parsed['opening_hours'])) {
                $this->recordDetail($business, $docSource, $file, 'opening_hours', 'Opening Hours', $parsed['opening_hours'], null, $file->original_name, "Uploaded file: {$file->original_name}", 'needs_confirmation', 0.80, false);
            }
            if (! empty($parsed['address'])) {
                $this->recordDetail($business, $docSource, $file, 'address', 'Business Address', $parsed['address'], null, $file->original_name, "Uploaded file: {$file->original_name}", 'needs_confirmation', 0.80, false);
            }
            if (! empty($parsed['items'])) {
                $key = $this->isProductOriented($business->category, $file->file_category) ? 'products' : 'services';
                $label = $key === 'products' ? 'Products & Menu Items' : 'Services & Pricing';
                $summary = collect($parsed['items'])->map(fn ($i): string => $i['name'].(! empty($i['price']) ? " ({$i['price']})" : ''))->implode(', ');
                $this->recordDetail($business, $docSource, $file, $key, $label, $summary, $parsed['items'], $file->original_name, "Uploaded file: {$file->original_name}", 'user_provided', 0.90, true);
                $extractedServiceCount += count($parsed['items']);
            }
        }

        $stages[] = [
            'step' => 3,
            'label' => 'Extracting price lists and service details',
            'status' => $extractedServiceCount > 0 ? 'completed' : ($documentTexts === [] ? 'skipped' : 'partial'),
            'detail' => $extractedServiceCount > 0
                ? "Extracted {$extractedServiceCount} verified service/price item(s) from uploaded files."
                : 'No structured price items extracted from documents.',
        ];

        // STAGE 4: Analysing available website information
        if (filled($business->existing_website_url)) {
            $siteResult = $this->webResearch->inspectWebsiteUrl($business->existing_website_url);
            $siteSource = $business->sources()->create([
                'source_type' => 'existing_website',
                'source_name' => 'Existing Business Website',
                'source_url' => $business->existing_website_url,
                'status' => $siteResult['status'],
                'status_reason' => $siteResult['reason'],
                'raw_excerpt' => $siteResult['excerpt'] !== '' ? $siteResult['excerpt'] : null,
                'fetched_at' => now(),
            ]);

            if ($siteResult['status'] === 'verified') {
                foreach ((array) ($siteResult['extracted']['phones'] ?? []) as $phone) {
                    $this->recordDetail($business, $siteSource, null, 'phone', 'Phone Number', $phone, null, 'Existing Website', $business->existing_website_url, 'needs_confirmation', 0.85, false);
                }
                foreach ((array) ($siteResult['extracted']['emails'] ?? []) as $email) {
                    $this->recordDetail($business, $siteSource, null, 'email', 'Email Address', $email, null, 'Existing Website', $business->existing_website_url, 'needs_confirmation', 0.85, false);
                }
                if (! empty($siteResult['extracted']['description'])) {
                    $this->recordDetail($business, $siteSource, null, 'description', 'Business Description', $siteResult['extracted']['description'], null, 'Existing Website', $business->existing_website_url, 'needs_confirmation', 0.80, false);
                }
            }

            $stages[] = [
                'step' => 4,
                'label' => 'Analysing available website information',
                'status' => $siteResult['status'] === 'verified' ? 'completed' : 'unavailable',
                'detail' => $siteResult['status'] === 'verified'
                    ? 'Fetched and parsed existing website metadata.'
                    : ($siteResult['reason'] ?? 'Existing website could not be accessed.'),
            ];
        } else {
            $stages[] = [
                'step' => 4,
                'label' => 'Analysing available website information',
                'status' => 'skipped',
                'detail' => 'No existing website URL provided.',
            ];
        }

        // STAGE 5: Checking accessible Instagram and Facebook information
        $socialStatuses = [];
        foreach (['instagram' => $business->instagram_url, 'facebook' => $business->facebook_url] as $platform => $url) {
            if (! filled($url)) {
                continue;
            }
            $res = $this->webResearch->inspectSocialOrProfileUrl($url, $platform);
            $socialSource = $business->sources()->create([
                'source_type' => $platform,
                'source_name' => ucfirst($platform).' Profile',
                'source_url' => $url,
                'status' => $res['status'],
                'status_reason' => $res['reason'],
                'raw_excerpt' => $res['excerpt'] !== '' ? $res['excerpt'] : null,
                'fetched_at' => now(),
            ]);

            if ($res['status'] === 'unavailable') {
                $business->clarificationRequests()->create([
                    'field_key' => "{$platform}_content",
                    'issue_type' => 'restricted_source',
                    'title' => ucfirst($platform).' Page Could Not Be Accessed',
                    'prompt_message' => $res['reason'],
                    'candidate_options' => null,
                    'status' => 'open',
                ]);
            } elseif (! empty($res['extracted']['description'])) {
                $this->recordDetail($business, $socialSource, null, 'description', 'Business Description', $res['extracted']['description'], null, ucfirst($platform), $url, 'needs_confirmation', 0.70, false);
            }

            $socialStatuses[] = ucfirst($platform).': '.$res['status'];
        }

        if (filled($business->google_business_url)) {
            $gbpRes = $this->webResearch->inspectSocialOrProfileUrl($business->google_business_url, 'google_business');
            $business->sources()->create([
                'source_type' => 'google_business',
                'source_name' => 'Google Business Profile',
                'source_url' => $business->google_business_url,
                'status' => $gbpRes['status'],
                'status_reason' => $gbpRes['reason'],
                'raw_excerpt' => $gbpRes['excerpt'] !== '' ? $gbpRes['excerpt'] : null,
                'fetched_at' => now(),
            ]);
            $socialStatuses[] = 'Google Business: '.$gbpRes['status'];
        }

        $stages[] = [
            'step' => 5,
            'label' => 'Checking accessible Instagram and Facebook information',
            'status' => $socialStatuses === [] ? 'skipped' : 'completed',
            'detail' => $socialStatuses === [] ? 'No social profile URLs provided.' : implode(' | ', $socialStatuses),
        ];

        // STAGE 6: Searching publicly available business information
        $searchResult = $this->webResearch->searchBusiness($business->name, $business->city, $business->category);
        $searchSource = $business->sources()->create([
            'source_type' => 'web_search',
            'source_name' => 'Public Web Search',
            'status' => $searchResult['status'],
            'status_reason' => $searchResult['reason'],
            'metadata' => ['results_count' => count($searchResult['results'])],
            'fetched_at' => now(),
        ]);

        $placeCandidates = [];
        foreach ($searchResult['results'] as $item) {
            if (($item['type'] ?? '') === 'place') {
                $placeCandidates[] = $item;
                if (! empty($item['phone'])) {
                    $this->recordDetail($business, $searchSource, null, 'phone', 'Phone Number', $item['phone'], null, 'Web Search Listing ('.($item['title'] ?? $business->name).')', $item['website'] ?? null, 'needs_confirmation', 0.65, false);
                }
                if (! empty($item['address'])) {
                    $this->recordDetail($business, $searchSource, null, 'address', 'Business Address', $item['address'], null, 'Web Search Listing ('.($item['title'] ?? $business->name).')', $item['website'] ?? null, 'needs_confirmation', 0.65, false);
                }
            }
        }

        $stages[] = [
            'step' => 6,
            'label' => 'Searching publicly available business information',
            'status' => $searchResult['status'] === 'unavailable' ? 'unavailable' : 'completed',
            'detail' => $searchResult['reason'] ?? ('Found '.count($searchResult['results']).' public web result(s) for verification.'),
        ];

        // STAGE 7 & 8: Identifying missing details & checking conflicting information
        [$missingCount, $conflictCount] = $this->reconcileAndCreateClarifications($business, $placeCandidates);

        $stages[] = [
            'step' => 7,
            'label' => 'Identifying missing details',
            'status' => 'completed',
            'detail' => $missingCount > 0 ? "Identified {$missingCount} missing detail(s) requiring owner input." : 'All core details are present.',
        ];

        $stages[] = [
            'step' => 8,
            'label' => 'Checking conflicting information',
            'status' => 'completed',
            'detail' => $conflictCount > 0 ? "Flagged {$conflictCount} conflicting or ambiguous record(s) for owner confirmation." : 'No conflicting business details detected.',
        ];

        $openClarifications = $business->clarificationRequests()->where('status', 'open')->count();
        $business->update([
            'pipeline_log' => $stages,
            'status' => $openClarifications > 0 ? 'needs_clarification' : 'ready_to_generate',
        ]);

        $this->factVerification->buildConfirmedSnapshot($business);

        return $stages;
    }

    /**
     * Reconcile extracted details into VerificationRecord rows and generate ClarificationRequest items.
     *
     * @param  array<int, array<string, mixed>>  $placeCandidates
     * @return array{0: int, 1: int}
     */
    protected function reconcileAndCreateClarifications(Business $business, array $placeCandidates): array
    {
        $missingCount = 0;
        $conflictCount = 0;

        // Case 1: Multiple businesses with identical/similar names from web search
        if (count($placeCandidates) > 1) {
            $conflictCount++;
            $business->clarificationRequests()->create([
                'field_key' => 'business_identity',
                'issue_type' => 'ambiguous_business',
                'title' => "Multiple Businesses Found Named \"{$business->name}\"",
                'prompt_message' => 'Several businesses with a similar name appeared in public listings. Please confirm which listing belongs to your business (or confirm your own details).',
                'candidate_options' => $placeCandidates,
                'status' => 'open',
            ]);
        }

        $allDetails = $business->extractedDetails()->get()->groupBy('field_key');

        // Core fields to verify
        $fieldsToAudit = [
            'address' => [
                'label' => 'Business Address',
                'missing_prompt' => 'Business address not found. Please provide your correct business address.',
                'conflict_prompt' => 'Different business addresses were found across sources. Please confirm which address belongs to your business.',
            ],
            'phone' => [
                'label' => 'Phone Number',
                'missing_prompt' => 'Phone number not available. Please provide your business contact number.',
                'conflict_prompt' => 'Different phone numbers were found. Please confirm which number belongs to your business.',
            ],
            'opening_hours' => [
                'label' => 'Opening Hours',
                'missing_prompt' => 'Opening hours not found. Please enter your operating hours or skip if you prefer not to list them.',
                'conflict_prompt' => 'Conflicting opening hours were found across sources. Please confirm your accurate hours.',
            ],
            'description' => [
                'label' => 'Business Description',
                'missing_prompt' => 'No verified business description was provided or extracted. Please write a short description of your business.',
                'conflict_prompt' => 'Multiple descriptions were found. Please confirm or refine your preferred description.',
            ],
        ];

        foreach ($fieldsToAudit as $fieldKey => $meta) {
            $entries = $allDetails->get($fieldKey, collect());

            if ($entries->isEmpty()) {
                $missingCount++;
                VerificationRecord::updateOrCreate(
                    ['business_id' => $business->id, 'field_key' => $fieldKey],
                    [
                        'field_label' => $meta['label'],
                        'confirmed_value' => null,
                        'verification_status' => 'not_found',
                    ]
                );

                $business->clarificationRequests()->create([
                    'field_key' => $fieldKey,
                    'issue_type' => 'missing',
                    'title' => "{$meta['label']} Missing",
                    'prompt_message' => $meta['missing_prompt'],
                    'candidate_options' => null,
                    'status' => 'open',
                ]);

                continue;
            }

            // Normalize values to check for real conflicts
            $distinctNormalized = $entries->groupBy(function ($item) use ($fieldKey): string {
                if ($fieldKey === 'phone') {
                    return preg_replace('/\D/', '', $item->extracted_value) ?: strtolower(trim($item->extracted_value));
                }

                return strtolower(preg_replace('/\s+/', ' ', trim($item->extracted_value)) ?? '');
            });

            if ($distinctNormalized->count() > 1) {
                $conflictCount++;
                $options = $entries->map(fn ($e): array => [
                    'value' => $e->extracted_value,
                    'source_name' => $e->source_name,
                    'source_reference' => $e->source_reference,
                ])->values()->all();

                $entries->each(fn ($e) => $e->update(['verification_status' => 'conflicting', 'is_confirmed' => false]));

                VerificationRecord::updateOrCreate(
                    ['business_id' => $business->id, 'field_key' => $fieldKey],
                    [
                        'field_label' => $meta['label'],
                        'confirmed_value' => null,
                        'verification_status' => 'conflicting',
                    ]
                );

                $business->clarificationRequests()->create([
                    'field_key' => $fieldKey,
                    'issue_type' => 'conflicting',
                    'title' => "Conflicting {$meta['label']}",
                    'prompt_message' => $meta['conflict_prompt'],
                    'candidate_options' => $options,
                    'status' => 'open',
                ]);
            } else {
                $first = $entries->first();
                $isOwnerConfirmed = $first->verification_status === 'user_provided' || $first->is_confirmed;
                $status = $isOwnerConfirmed ? 'user_provided' : 'needs_confirmation';

                VerificationRecord::updateOrCreate(
                    ['business_id' => $business->id, 'field_key' => $fieldKey],
                    [
                        'field_label' => $meta['label'],
                        'confirmed_value' => $first->extracted_value,
                        'confirmed_structured' => $first->structured_value,
                        'verification_status' => $status,
                        'chosen_source_name' => $first->source_name,
                        'chosen_source_reference' => $first->source_reference,
                        'verified_at' => $isOwnerConfirmed ? now() : null,
                    ]
                );

                if (! $isOwnerConfirmed) {
                    $business->clarificationRequests()->create([
                        'field_key' => $fieldKey,
                        'issue_type' => 'needs_confirmation',
                        'title' => "Confirm {$meta['label']}",
                        'prompt_message' => "We found \"{$first->extracted_value}\" from {$first->source_name}. Please confirm or correct it.",
                        'candidate_options' => [[
                            'value' => $first->extracted_value,
                            'source_name' => $first->source_name,
                            'source_reference' => $first->source_reference,
                        ]],
                        'status' => 'open',
                    ]);
                }
            }
        }

        // Sync any single-source verified/extracted fields like business_name, city, category, email, services, products
        foreach (['business_name' => 'Business Name', 'city' => 'City', 'category' => 'Category', 'email' => 'Email Address', 'services' => 'Services', 'products' => 'Products'] as $key => $label) {
            $entries = $allDetails->get($key, collect());
            if ($entries->isEmpty()) {
                continue;
            }
            $first = $entries->first();
            VerificationRecord::updateOrCreate(
                ['business_id' => $business->id, 'field_key' => $key],
                [
                    'field_label' => $label,
                    'confirmed_value' => $first->extracted_value,
                    'confirmed_structured' => $first->structured_value,
                    'verification_status' => $first->verification_status === 'user_provided' ? 'user_provided' : 'verified',
                    'chosen_source_name' => $first->source_name,
                    'chosen_source_reference' => $first->source_reference,
                    'verified_at' => now(),
                ]
            );
        }

        // Case 6: No business photos uploaded
        $photoCount = $business->uploadedFiles()->whereIn('file_category', ['photo', 'logo'])->count();
        if ($photoCount === 0) {
            $missingCount++;
            $business->clarificationRequests()->create([
                'field_key' => 'photos',
                'issue_type' => 'missing',
                'title' => 'No Business Photos or Logo Uploaded',
                'prompt_message' => 'No real business photographs or logo were found. We never invent real photos—please upload photos of your space, products, or logo (or skip to use decorative illustrations only).',
                'candidate_options' => null,
                'status' => 'open',
            ]);
        }

        return [$missingCount, $conflictCount];
    }

    /**
     * Extract structured phones, emails, hours, addresses, and service/price items from uploaded document text.
     * Uses Gemini structured extraction when configured, combined with deterministic regex parsing.
     *
     * @return array{phones: array<int, string>, emails: array<int, string>, opening_hours: ?string, address: ?string, items: array<int, array<string, mixed>>}
     */
    protected function extractStructuredFromDocumentText(string $text, string $businessName): array
    {
        $result = [
            'phones' => [],
            'emails' => [],
            'opening_hours' => null,
            'address' => null,
            'items' => [],
        ];

        // Deterministic regex extraction
        if (preg_match_all('/(?:\+?\d[\d\s\-\(\)]{7,16}\d)/', $text, $phoneMatches)) {
            foreach ($phoneMatches[0] as $p) {
                $digits = preg_replace('/\D/', '', $p) ?? '';
                if (strlen($digits) >= 8 && strlen($digits) <= 15) {
                    $result['phones'][] = trim($p);
                }
            }
        }
        if (preg_match_all('/[A-Za-z0-9._%+\-]+@[A-Za-z0-9.\-]+\.[A-Za-z]{2,}/', $text, $emailMatches)) {
            foreach ($emailMatches[0] as $email) {
                if (filter_var($email, FILTER_VALIDATE_EMAIL)) {
                    $result['emails'][] = strtolower($email);
                }
            }
        }

        // Extract lines looking like "Item Name .... $25" or "Item Name - ₹500" or "Item, 25.00, description"
        $lines = preg_split('/\r\n|\r|\n/', $text) ?: [];
        foreach ($lines as $line) {
            $line = trim($line);
            if ($line === '' || mb_strlen($line) < 4) {
                continue;
            }

            if (preg_match('/^(?:hours|opening hours|timings)\s*[:\-]\s*(.+)$/i', $line, $m)) {
                $result['opening_hours'] ??= trim($m[1]);

                continue;
            }

            if (preg_match('/^(?:address|location)\s*[:\-]\s*(.+)$/i', $line, $m)) {
                $result['address'] ??= trim($m[1]);

                continue;
            }

            if (preg_match('/^([A-Za-z0-9 &\-\/\(\)\']{3,70}?)\s*(?:[-–:|]|\.{2,}|,)\s*([\$£€₹]\s?\d+(?:[.,]\d{1,2})?|\d+(?:[.,]\d{1,2})?\s?(?:USD|INR|EUR|GBP))(?:\s*[-–:,]\s*(.+))?$/iu', $line, $m)) {
                $result['items'][] = [
                    'name' => trim($m[1]),
                    'price' => trim($m[2]),
                    'description' => isset($m[3]) ? trim($m[3]) : null,
                ];
            }
        }

        // Enhance with Gemini extraction if API key is configured
        if ($this->gemini->isConfigured()) {
            $geminiRes = $this->gemini->generateJson(
                'You are a strict document fact extractor. Extract ONLY facts explicitly written in the document text. Never guess or invent missing values. Return JSON with keys: phones (array of strings), emails (array of strings), address (string|null), opening_hours (string|null), items (array of {name, price, description}).',
                "Business Name: {$businessName}\n\nDocument Text:\n".mb_substr($text, 0, 12000),
                [],
                0.1
            );

            if (($geminiRes['ok'] ?? false) && is_array($geminiRes['data'] ?? null)) {
                $data = $geminiRes['data'];
                foreach ((array) ($data['phones'] ?? []) as $p) {
                    if (is_string($p) && trim($p) !== '') {
                        $result['phones'][] = trim($p);
                    }
                }
                foreach ((array) ($data['emails'] ?? []) as $e) {
                    if (is_string($e) && filter_var(trim($e), FILTER_VALIDATE_EMAIL)) {
                        $result['emails'][] = strtolower(trim($e));
                    }
                }
                if (is_string($data['opening_hours'] ?? null) && trim($data['opening_hours']) !== '') {
                    $result['opening_hours'] ??= trim($data['opening_hours']);
                }
                if (is_string($data['address'] ?? null) && trim($data['address']) !== '') {
                    $result['address'] ??= trim($data['address']);
                }
                if (! empty($data['items']) && is_array($data['items'])) {
                    $aiItems = [];
                    foreach ($data['items'] as $item) {
                        if (is_array($item) && ! empty($item['name'])) {
                            $aiItems[] = [
                                'name' => trim((string) $item['name']),
                                'price' => isset($item['price']) && trim((string) $item['price']) !== '' ? trim((string) $item['price']) : null,
                                'description' => isset($item['description']) && trim((string) $item['description']) !== '' ? trim((string) $item['description']) : null,
                            ];
                        }
                    }
                    if ($aiItems !== []) {
                        $result['items'] = $aiItems;
                    }
                }
            }
        }

        $result['phones'] = array_values(array_unique($result['phones']));
        $result['emails'] = array_values(array_unique($result['emails']));

        return $result;
    }

    protected function recordDetail(
        Business $business,
        ?BusinessSource $source,
        ?UploadedFile $file,
        string $fieldKey,
        string $fieldLabel,
        string $value,
        ?array $structuredValue,
        string $sourceName,
        ?string $sourceReference,
        string $status,
        float $confidence,
        bool $isConfirmed
    ): void {
        $business->extractedDetails()->create([
            'business_source_id' => $source?->id,
            'uploaded_file_id' => $file?->id,
            'field_key' => $fieldKey,
            'field_label' => $fieldLabel,
            'extracted_value' => $value,
            'structured_value' => $structuredValue,
            'source_name' => $sourceName,
            'source_reference' => $sourceReference,
            'verification_status' => $status,
            'confidence' => $confidence,
            'is_confirmed' => $isConfirmed,
        ]);
    }

    protected function isProductOriented(?string $category, string $fileCategory): bool
    {
        if ($fileCategory === 'catalogue') {
            return true;
        }
        $cat = strtolower((string) $category);

        return str_contains($cat, 'restaurant')
            || str_contains($cat, 'cafe')
            || str_contains($cat, 'bakery')
            || str_contains($cat, 'shop')
            || str_contains($cat, 'store')
            || str_contains($cat, 'clothing')
            || str_contains($cat, 'boutique');
    }
}
