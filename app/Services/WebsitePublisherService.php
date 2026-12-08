<?php

namespace App\Services;

use App\Models\Business;
use App\Models\GeneratedWebsite;
use App\Models\User;
use App\Models\WebsitePublication;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class WebsitePublisherService
{
    public function __construct(
        protected FactVerificationService $factVerification
    ) {}

    /**
     * Validate and publish a generated website to a unique public URL.
     *
     * @return array{ok: bool, publication?: WebsitePublication, message?: string}
     */
    public function publish(GeneratedWebsite $website, User $user): array
    {
        $business = $website->business;
        $verified = $this->factVerification->buildConfirmedSnapshot($business);

        if (blank($verified['business_name']) || blank($verified['city'])) {
            return [
                'ok' => false,
                'message' => 'Business name and city must be confirmed before publishing.',
            ];
        }

        // Check for unresolved critical conflicts
        $openConflicts = $business->clarificationRequests()
            ->where('status', 'open')
            ->whereIn('issue_type', ['conflicting', 'ambiguous_business'])
            ->count();

        if ($openConflicts > 0) {
            return [
                'ok' => false,
                'message' => 'Please resolve all conflicting or ambiguous business details before publishing.',
            ];
        }

        $sections = $website->sections()->orderBy('sort_order')->get();
        if ($sections->isEmpty()) {
            return [
                'ok' => false,
                'message' => 'Website has no sections to publish.',
            ];
        }

        $rawPayload = [
            'site_title' => $website->site_title,
            'tagline' => $website->tagline,
            'theme_config' => $website->theme_config,
            'sections' => $sections->mapWithKeys(fn ($s): array => [$s->section_key => $s->content])->all(),
        ];

        $validated = $this->factVerification->validateAndSanitizeWebsiteData($rawPayload, $verified);
        $clean = $validated['sanitized'];

        $snapshot = [
            'business_id' => $business->id,
            'business_name' => $verified['business_name'],
            'city' => $verified['city'],
            'category' => $verified['category'],
            'site_title' => $clean['site_title'] ?? $website->site_title,
            'tagline' => $clean['tagline'] ?? $website->tagline,
            'business_category_style' => $website->business_category_style,
            'theme_config' => $website->theme_config,
            'sections' => $sections->map(fn ($s): array => [
                'section_key' => $s->section_key,
                'title' => $s->title,
                'is_enabled' => $s->is_enabled,
                'sort_order' => $s->sort_order,
                'content' => $clean['sections'][$s->section_key] ?? $s->content,
            ])->values()->all(),
            'logo_url' => $this->resolveLogoUrl($verified['photos'] ?? []),
        ];

        $publication = DB::transaction(function () use ($business, $website, $user, $snapshot): WebsitePublication {
            // Mark image assets used on the site as public-accessible (PDFs remain strictly private)
            $business->uploadedFiles()
                ->whereIn('file_category', ['photo', 'logo'])
                ->update(['is_public_asset' => true]);

            $slug = $business->slug ?: $this->generateUniqueSlug($business);
            $business->update([
                'slug' => $slug,
                'status' => 'published',
            ]);

            $website->update(['status' => 'published']);

            $existing = WebsitePublication::where('business_id', $business->id)
                ->where('generated_website_id', $website->id)
                ->first();

            if ($existing) {
                $existing->update([
                    'public_slug' => $slug,
                    'status' => 'published',
                    'published_snapshot' => $snapshot,
                    'published_by' => $user->id,
                    'published_at' => now(),
                    'unpublished_at' => null,
                ]);

                return $existing->fresh();
            }

            return WebsitePublication::create([
                'generated_website_id' => $website->id,
                'business_id' => $business->id,
                'public_slug' => $slug,
                'status' => 'published',
                'published_snapshot' => $snapshot,
                'published_by' => $user->id,
                'published_at' => now(),
            ]);
        });

        return [
            'ok' => true,
            'publication' => $publication,
        ];
    }

    public function unpublish(GeneratedWebsite $website): void
    {
        DB::transaction(function () use ($website): void {
            $website->publications()
                ->where('status', 'published')
                ->update([
                    'status' => 'unpublished',
                    'unpublished_at' => now(),
                ]);

            $website->update(['status' => 'unpublished']);
            $website->business->update(['status' => 'generated']);
        });
    }

    public function generateUniqueSlug(Business $business): string
    {
        $base = Str::slug($business->name) ?: 'business-site';
        $base = Str::limit($base, 110, '');

        for ($attempt = 0; $attempt < 10; $attempt++) {
            $suffix = strtolower(Str::random(6));
            $candidate = "{$base}-{$suffix}";
            $exists = Business::withTrashed()->where('slug', $candidate)->exists()
                || WebsitePublication::where('public_slug', $candidate)->exists();
            if (! $exists) {
                return $candidate;
            }
        }

        return "{$base}-".time();
    }

    /**
     * @param  array<int, array<string, mixed>>  $photos
     */
    protected function resolveLogoUrl(array $photos): ?string
    {
        foreach ($photos as $photo) {
            if (($photo['category'] ?? '') === 'logo' && ! empty($photo['url'])) {
                return $photo['url'];
            }
        }

        return null;
    }
}
