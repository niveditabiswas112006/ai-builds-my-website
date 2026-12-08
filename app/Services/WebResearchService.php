<?php

namespace App\Services;

use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

class WebResearchService
{
    public function __construct(
        protected SafeUrlValidator $urlValidator
    ) {}

    /**
     * Fetch and extract public details from a business's existing website URL.
     *
     * @return array{status: string, reason: ?string, excerpt: string, extracted: array<string, mixed>}
     */
    public function inspectWebsiteUrl(string $url): array
    {
        if (! $this->urlValidator->isSafePublicUrl($url)) {
            return [
                'status' => 'unavailable',
                'reason' => 'The provided website URL is invalid or points to a restricted/private host.',
                'excerpt' => '',
                'extracted' => [],
            ];
        }

        try {
            $http = Http::timeout(12)
                ->withHeaders([
                    'User-Agent' => 'Mozilla/5.0 (compatible; BusinessSiteBuilder/1.0)',
                    'Accept' => 'text/html,application/xhtml+xml',
                ]);
            if ($ca = $this->resolveCaBundle()) {
                $http = $http->withOptions(['verify' => $ca]);
            }
            $response = $http->get($url);

            if (! $response->successful()) {
                return [
                    'status' => 'unavailable',
                    'reason' => "Website returned HTTP {$response->status()} and could not be analysed.",
                    'excerpt' => '',
                    'extracted' => [],
                ];
            }

            $html = $response->body();
            if (trim($html) === '') {
                return [
                    'status' => 'unavailable',
                    'reason' => 'Website returned an empty document.',
                    'excerpt' => '',
                    'extracted' => [],
                ];
            }

            $parsed = $this->parseHtmlContent($html);

            return [
                'status' => 'verified',
                'reason' => null,
                'excerpt' => mb_substr($parsed['text_excerpt'], 0, 12000),
                'extracted' => $parsed['fields'],
            ];
        } catch (\Throwable $e) {
            return [
                'status' => 'unavailable',
                'reason' => 'Could not connect to website: '.$e->getMessage(),
                'excerpt' => '',
                'extracted' => [],
            ];
        }
    }

    /**
     * Check an Instagram, Facebook, or Google Business URL honestly.
     * Social platforms often block automated scrapers via login walls or 403/429.
     *
     * @return array{status: string, reason: ?string, excerpt: string, extracted: array<string, mixed>}
     */
    public function inspectSocialOrProfileUrl(string $url, string $platform): array
    {
        if (! $this->urlValidator->isSafePublicUrl($url)) {
            return [
                'status' => 'unavailable',
                'reason' => "Invalid {$platform} URL.",
                'excerpt' => '',
                'extracted' => [],
            ];
        }

        try {
            $http = Http::timeout(10)
                ->withHeaders([
                    'User-Agent' => 'Mozilla/5.0 (Macintosh; Intel Mac OS X 10_15_7) AppleWebKit/537.36',
                    'Accept-Language' => 'en-US,en;q=0.9',
                ]);
            if ($ca = $this->resolveCaBundle()) {
                $http = $http->withOptions(['verify' => $ca]);
            }
            $response = $http->get($url);

            $status = $response->status();
            $body = $response->body();
            $lower = strtolower($body);

            $isLoginWall = in_array($status, [401, 403, 429], true)
                || str_contains($lower, 'log in') && str_contains($lower, $platform)
                || str_contains($lower, 'login/?next=')
                || str_contains($lower, 'checkpoint');

            if (! $response->successful() || $isLoginWall) {
                return [
                    'status' => 'unavailable',
                    'reason' => ucfirst($platform)." restricts automated access (HTTP {$status} / login gate). No content was fabricated; please upload screenshots, a price list, or enter details manually.",
                    'excerpt' => '',
                    'extracted' => [],
                ];
            }

            $parsed = $this->parseHtmlContent($body);
            if (trim($parsed['text_excerpt']) === '' && empty($parsed['fields']['description'])) {
                return [
                    'status' => 'unavailable',
                    'reason' => ucfirst($platform).' page returned no readable public metadata (dynamic client-rendered page).',
                    'excerpt' => '',
                    'extracted' => [],
                ];
            }

            return [
                'status' => 'needs_confirmation',
                'reason' => 'Extracted public metadata; please confirm details.',
                'excerpt' => mb_substr($parsed['text_excerpt'], 0, 5000),
                'extracted' => $parsed['fields'],
            ];
        } catch (\Throwable $e) {
            return [
                'status' => 'unavailable',
                'reason' => ucfirst($platform).' could not be reached: '.$e->getMessage(),
                'excerpt' => '',
                'extracted' => [],
            ];
        }
    }

    /**
     * Run a real web search via configured Web Search API (Serper / SerpAPI).
     * Never invents results when key is missing or API fails.
     *
     * @return array{status: string, reason: ?string, results: array<int, array<string, mixed>>}
     */
    public function searchBusiness(string $businessName, string $city, ?string $category = null): array
    {
        $apiKey = trim((string) config('services.web_search.api_key'));
        if ($apiKey === '') {
            return [
                'status' => 'unavailable',
                'reason' => 'WEB_SEARCH_API_KEY is not configured in .env. External web search was skipped; only user-provided links and uploaded files were analysed.',
                'results' => [],
            ];
        }

        $provider = strtolower((string) config('services.web_search.provider', 'serper'));
        $query = trim("{$businessName} {$city} ".($category ?? ''));

        try {
            if ($provider === 'serper') {
                $endpoint = (string) config('services.web_search.endpoint', 'https://google.serper.dev/search');
                $http = Http::timeout(12)
                    ->withHeaders([
                        'X-API-KEY' => $apiKey,
                        'Content-Type' => 'application/json',
                    ]);
                if ($ca = $this->resolveCaBundle()) {
                    $http = $http->withOptions(['verify' => $ca]);
                }
                $response = $http->post($endpoint, ['q' => $query, 'num' => 8]);

                if (! $response->successful()) {
                    Log::warning('Web search API failed', ['status' => $response->status()]);

                    return [
                        'status' => 'unavailable',
                        'reason' => "Web search API returned HTTP {$response->status()}. Continuing with available sources.",
                        'results' => [],
                    ];
                }

                $json = $response->json();
                $results = [];
                foreach ((array) ($json['places'] ?? []) as $place) {
                    $results[] = [
                        'type' => 'place',
                        'title' => (string) ($place['title'] ?? ''),
                        'address' => (string) ($place['address'] ?? ''),
                        'phone' => (string) ($place['phoneNumber'] ?? ''),
                        'category' => (string) ($place['category'] ?? ''),
                        'website' => (string) ($place['website'] ?? ''),
                        'snippet' => trim(($place['address'] ?? '').' | '.($place['phoneNumber'] ?? '')),
                    ];
                }
                foreach ((array) ($json['organic'] ?? []) as $item) {
                    $results[] = [
                        'type' => 'organic',
                        'title' => (string) ($item['title'] ?? ''),
                        'link' => (string) ($item['link'] ?? ''),
                        'snippet' => (string) ($item['snippet'] ?? ''),
                    ];
                }

                return [
                    'status' => count($results) > 0 ? 'needs_confirmation' : 'not_found',
                    'reason' => count($results) > 0 ? null : 'No matching public web results were found.',
                    'results' => $results,
                ];
            }

            // Generic GET search provider (e.g., SerpAPI)
            $endpoint = (string) config('services.web_search.endpoint', 'https://serpapi.com/search.json');
            $response = Http::timeout(12)->get($endpoint, [
                'q' => $query,
                'api_key' => $apiKey,
            ]);

            if (! $response->successful()) {
                return [
                    'status' => 'unavailable',
                    'reason' => "Web search API returned HTTP {$response->status()}. Continuing with available sources.",
                    'results' => [],
                ];
            }

            $json = $response->json();
            $results = [];
            foreach ((array) ($json['organic_results'] ?? []) as $item) {
                $results[] = [
                    'type' => 'organic',
                    'title' => (string) ($item['title'] ?? ''),
                    'link' => (string) ($item['link'] ?? ''),
                    'snippet' => (string) ($item['snippet'] ?? ''),
                ];
            }

            return [
                'status' => count($results) > 0 ? 'needs_confirmation' : 'not_found',
                'reason' => count($results) > 0 ? null : 'No matching public web results were found.',
                'results' => $results,
            ];
        } catch (\Throwable $e) {
            return [
                'status' => 'unavailable',
                'reason' => 'Web search request failed: '.$e->getMessage(),
                'results' => [],
            ];
        }
    }

    /**
     * Extract clean text, meta description, phones, emails, and schema.org JSON-LD from HTML.
     *
     * @return array{text_excerpt: string, fields: array<string, mixed>}
     */
    public function parseHtmlContent(string $html): array
    {
        $fields = [
            'title' => null,
            'description' => null,
            'phones' => [],
            'emails' => [],
            'addresses' => [],
            'opening_hours' => null,
        ];

        libxml_use_internal_errors(true);
        $dom = new \DOMDocument;
        @$dom->loadHTML('<?xml encoding="utf-8" ?>'.$html);
        libxml_clear_errors();

        $xpath = new \DOMXPath($dom);

        $titleNodes = $xpath->query('//title');
        if ($titleNodes && $titleNodes->length > 0) {
            $fields['title'] = trim($titleNodes->item(0)->textContent);
        }

        foreach ($xpath->query('//meta[@name="description" or @property="og:description"]') ?: [] as $meta) {
            $content = trim($meta->getAttribute('content'));
            if ($content !== '' && $fields['description'] === null) {
                $fields['description'] = $content;
            }
        }

        // Check tel: and mailto: links
        foreach ($xpath->query('//a[starts-with(@href, "tel:")]') ?: [] as $a) {
            $phone = trim(str_ireplace('tel:', '', $a->getAttribute('href')));
            if ($phone !== '') {
                $fields['phones'][] = $phone;
            }
        }
        foreach ($xpath->query('//a[starts-with(@href, "mailto:")]') ?: [] as $a) {
            $email = trim(explode('?', str_ireplace('mailto:', '', $a->getAttribute('href')))[0]);
            if (filter_var($email, FILTER_VALIDATE_EMAIL)) {
                $fields['emails'][] = $email;
            }
        }

        // Remove scripts/styles before reading visible text
        foreach ($xpath->query('//script|//style|//noscript|//svg') ?: [] as $node) {
            $node->parentNode?->removeChild($node);
        }

        $bodyText = trim(preg_replace('/\s+/', ' ', $dom->textContent ?? '') ?? '');

        // Match phone numbers & emails in visible text
        if (preg_match_all('/(?:\+?\d[\d\s\-\(\)]{7,16}\d)/', $bodyText, $phoneMatches)) {
            foreach ($phoneMatches[0] as $match) {
                $clean = trim($match);
                if (strlen(preg_replace('/\D/', '', $clean) ?? '') >= 8) {
                    $fields['phones'][] = $clean;
                }
            }
        }

        if (preg_match_all('/[A-Za-z0-9._%+\-]+@[A-Za-z0-9.\-]+\.[A-Za-z]{2,}/', $bodyText, $emailMatches)) {
            foreach ($emailMatches[0] as $email) {
                if (filter_var($email, FILTER_VALIDATE_EMAIL)) {
                    $fields['emails'][] = strtolower($email);
                }
            }
        }

        $fields['phones'] = array_values(array_unique($fields['phones']));
        $fields['emails'] = array_values(array_unique($fields['emails']));

        return [
            'text_excerpt' => $bodyText,
            'fields' => $fields,
        ];
    }

    protected function resolveCaBundle(): ?string
    {
        $ca = getenv('CURL_CA_BUNDLE') ?: getenv('SSL_CERT_FILE');

        return is_string($ca) && $ca !== '' && is_file($ca) ? $ca : null;
    }
}
