<?php

namespace App\Services;

use App\Models\AuthActivityLog;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

class AuthActivityLogger
{
    public function __construct(
        protected SafeUrlValidator $urlValidator
    ) {}

    public function log(string $eventType, ?User $user, string $email, ?string $name, Request $request): AuthActivityLog
    {
        $record = AuthActivityLog::create([
            'user_id' => $user?->id,
            'name' => $name ?? $user?->name,
            'email' => strtolower(trim($email)),
            'event_type' => $eventType,
            'ip_address' => $request->ip(),
            'user_agent' => mb_substr((string) $request->userAgent(), 0, 500),
            'occurred_at' => now(),
        ]);

        $this->sendOptionalPhoneWebhook($record);

        return $record;
    }

    protected function sendOptionalPhoneWebhook(AuthActivityLog $record): void
    {
        $webhookUrl = trim((string) config('services.admin_report.webhook_url'));
        if ($webhookUrl === '' || ! $this->urlValidator->isSafePublicUrl($webhookUrl)) {
            return;
        }

        $label = match ($record->event_type) {
            'registered' => 'New Sign Up',
            'logged_in' => 'User Signed In',
            'logged_out' => 'User Signed Out',
            'login_failed' => 'Failed Sign In',
            default => ucfirst($record->event_type),
        };

        $summary = "{$label}: ".($record->name ? "{$record->name} ({$record->email})" : $record->email)
            .' at '.$record->occurred_at->toDateTimeString().' UTC';

        try {
            $http = Http::timeout(3);
            $ca = getenv('CURL_CA_BUNDLE') ?: getenv('SSL_CERT_FILE');
            if (is_string($ca) && $ca !== '' && is_file($ca)) {
                $http = $http->withOptions(['verify' => $ca]);
            }

            // Support ntfy.sh plain text push notifications or Discord/Slack/JSON webhooks
            if (str_contains($webhookUrl, 'ntfy.sh')) {
                $http->withHeaders([
                    'Title' => "AI Builds My Website - {$label}",
                    'Tags' => $record->event_type === 'registered' ? 'tada' : 'key',
                ])->withBody($summary, 'text/plain')->post($webhookUrl);
            } else {
                $http->post($webhookUrl, [
                    'content' => $summary,
                    'text' => $summary,
                    'event' => $record->event_type,
                    'email' => $record->email,
                    'name' => $record->name,
                    'occurred_at' => $record->occurred_at->toIso8601String(),
                ]);
            }
        } catch (\Throwable $e) {
            Log::warning('Admin phone webhook notification failed', ['message' => $e->getMessage()]);
        }
    }
}
