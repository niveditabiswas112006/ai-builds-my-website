<?php

namespace App\Services;

use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

class GeminiClientService
{
    public function isConfigured(): bool
    {
        return trim((string) config('services.gemini.api_key')) !== '';
    }

    public function getModel(): string
    {
        return (string) config('services.gemini.model', 'gemini-3.5-flash-lite');
    }

    /**
     * Call Google Gemini generateContent endpoint and decode a strict JSON payload.
     *
     * @param  array<int, array{mime_type: string, data: string}>  $inlineParts
     * @return array{ok: bool, data?: array<string, mixed>, model?: string, reason?: string, message?: string}
     */
    public function generateJson(
        string $systemInstruction,
        string $userPrompt,
        array $inlineParts = [],
        float $temperature = 0.25
    ): array {
        $apiKey = trim((string) config('services.gemini.api_key'));
        if ($apiKey === '') {
            return [
                'ok' => false,
                'reason' => 'missing_api_key',
                'message' => 'GEMINI_API_KEY is not configured in .env. Please add your Gemini API key to enable AI extraction and website generation.',
            ];
        }

        $model = $this->getModel();
        $baseUrl = rtrim((string) config('services.gemini.base_url', 'https://generativelanguage.googleapis.com/v1beta'), '/');
        $endpoint = "{$baseUrl}/models/{$model}:generateContent";

        $parts = [['text' => $userPrompt]];
        foreach ($inlineParts as $part) {
            if (! empty($part['mime_type']) && ! empty($part['data'])) {
                $parts[] = [
                    'inlineData' => [
                        'mimeType' => $part['mime_type'],
                        'data' => $part['data'],
                    ],
                ];
            }
        }

        $payload = [
            'systemInstruction' => [
                'parts' => [['text' => $systemInstruction]],
            ],
            'contents' => [
                [
                    'role' => 'user',
                    'parts' => $parts,
                ],
            ],
            'generationConfig' => [
                'temperature' => $temperature,
                'responseMimeType' => 'application/json',
            ],
        ];

        try {
            $http = Http::timeout(60)
                ->withHeaders([
                    'Content-Type' => 'application/json',
                    'x-goog-api-key' => $apiKey,
                ]);

            $caBundle = getenv('CURL_CA_BUNDLE') ?: getenv('SSL_CERT_FILE');
            if (is_string($caBundle) && $caBundle !== '' && is_file($caBundle)) {
                $http = $http->withOptions(['verify' => $caBundle]);
            }

            $response = $http->post($endpoint, $payload);

            // Automatic fallback only on transient 503 capacity spikes
            if ($response->status() === 503 && $model !== 'gemini-3.1-flash-lite') {
                $fallbackEndpoint = "{$baseUrl}/models/gemini-3.1-flash-lite:generateContent";
                $fallbackResponse = $http->post($fallbackEndpoint, $payload);
                if ($fallbackResponse->successful()) {
                    $response = $fallbackResponse;
                    $model = 'gemini-3.1-flash-lite';
                }
            }

            if (! $response->successful()) {
                $status = $response->status();
                $errorDetail = $response->json('error.message') ?? 'Unexpected HTTP error from Gemini API.';
                Log::warning('Gemini API request failed', ['status' => $status, 'model' => $model]);

                return [
                    'ok' => false,
                    'reason' => 'api_error',
                    'message' => "Gemini API returned HTTP {$status}: {$errorDetail}",
                ];
            }

            $rawText = (string) data_get($response->json(), 'candidates.0.content.parts.0.text', '');
            if (trim($rawText) === '') {
                return [
                    'ok' => false,
                    'reason' => 'invalid_response',
                    'message' => 'Gemini returned an empty response payload.',
                ];
            }

            $decoded = $this->decodeJsonText($rawText);
            if (! is_array($decoded)) {
                return [
                    'ok' => false,
                    'reason' => 'invalid_response',
                    'message' => 'Gemini response could not be parsed as valid structured JSON.',
                ];
            }

            return [
                'ok' => true,
                'data' => $decoded,
                'model' => $model,
            ];
        } catch (\Throwable $e) {
            Log::warning('Gemini API exception', ['message' => $e->getMessage()]);

            return [
                'ok' => false,
                'reason' => 'api_error',
                'message' => 'Unable to reach Gemini API: '.$e->getMessage(),
            ];
        }
    }

    /**
     * @return array<string, mixed>|null
     */
    protected function decodeJsonText(string $rawText): ?array
    {
        $trimmed = trim($rawText);

        // Strip markdown code fences if present
        if (preg_match('/^```(?:json)?\s*(.*?)\s*```$/is', $trimmed, $matches)) {
            $trimmed = trim($matches[1]);
        }

        $decoded = json_decode($trimmed, true);
        if (json_last_error() === JSON_ERROR_NONE && is_array($decoded)) {
            return $decoded;
        }

        // Attempt to extract outermost JSON object
        $firstBrace = strpos($trimmed, '{');
        $lastBrace = strrpos($trimmed, '}');
        if ($firstBrace !== false && $lastBrace !== false && $lastBrace > $firstBrace) {
            $slice = substr($trimmed, $firstBrace, $lastBrace - $firstBrace + 1);
            $decoded = json_decode($slice, true);
            if (json_last_error() === JSON_ERROR_NONE && is_array($decoded)) {
                return $decoded;
            }
        }

        return null;
    }
}
