<?php

namespace App\Http\Controllers;

use App\Models\GeneratedWebsite;
use App\Models\WebsiteSection;
use App\Models\WebsiteVersion;
use App\Services\FactVerificationService;
use App\Services\WebsiteGeneratorService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class WebsiteEditorController extends Controller
{
    public function edit(GeneratedWebsite $website): View
    {
        $this->authorize('update', $website->business);

        $website->load([
            'business.uploadedFiles',
            'sections' => fn ($q) => $q->orderBy('sort_order'),
            'versions' => fn ($q) => $q->orderByDesc('version_number'),
            'latestPublication',
        ]);

        $photos = $website->business->uploadedFiles
            ->whereIn('file_category', ['photo', 'logo'])
            ->values();

        return view('websites.edit', compact('website', 'photos'));
    }

    public function updateSection(
        Request $request,
        GeneratedWebsite $website,
        WebsiteSection $section,
        FactVerificationService $factVerification,
        WebsiteGeneratorService $generator
    ): RedirectResponse {
        $this->authorize('update', $website->business);
        abort_unless($section->generated_website_id === $website->id, 404);

        $content = $section->content ?? [];
        $key = $section->section_key;

        if ($request->has('is_enabled')) {
            $section->is_enabled = $request->boolean('is_enabled');
        }

        if ($key === 'home') {
            $data = $request->validate([
                'headline' => ['required', 'string', 'max:200'],
                'subheadline' => ['nullable', 'string', 'max:500'],
                'cta_text' => ['nullable', 'string', 'max:80'],
                'secondary_cta_text' => ['nullable', 'string', 'max:80'],
                'hero_image_url' => ['nullable', 'string', 'max:500'],
            ]);
            $content = array_merge($content, $data);
        } elseif ($key === 'about') {
            $data = $request->validate([
                'heading' => ['required', 'string', 'max:150'],
                'description' => ['required', 'string', 'max:4000'],
                'mission' => ['nullable', 'string', 'max:1000'],
                'highlights_text' => ['nullable', 'string', 'max:2000'],
            ]);
            $highlights = array_values(array_filter(array_map('trim', preg_split('/\r\n|\r|\n/', (string) ($data['highlights_text'] ?? '')) ?: [])));
            $content = array_merge($content, [
                'heading' => $data['heading'],
                'description' => $data['description'],
                'mission' => $data['mission'] ?? null,
                'highlights' => $highlights,
            ]);
        } elseif (in_array($key, ['services', 'products'], true)) {
            $data = $request->validate([
                'heading' => ['required', 'string', 'max:150'],
                'intro' => ['nullable', 'string', 'max:1000'],
                'items' => ['nullable', 'array'],
                'items.*.name' => ['required_with:items', 'string', 'max:150'],
                'items.*.description' => ['nullable', 'string', 'max:1000'],
                'items.*.price' => ['nullable', 'string', 'max:50'],
            ]);
            $items = array_values(array_filter((array) ($data['items'] ?? []), fn ($i): bool => ! empty(trim((string) ($i['name'] ?? '')))));
            $content = array_merge($content, [
                'heading' => $data['heading'],
                'intro' => $data['intro'] ?? null,
                'items' => $items,
            ]);
        } elseif ($key === 'gallery') {
            $data = $request->validate([
                'heading' => ['required', 'string', 'max:150'],
                'intro' => ['nullable', 'string', 'max:1000'],
                'images' => ['nullable', 'array'],
                'images.*.url' => ['required', 'string', 'max:500'],
                'images.*.caption' => ['nullable', 'string', 'max:180'],
            ]);
            $content = array_merge($content, [
                'heading' => $data['heading'],
                'intro' => $data['intro'] ?? null,
                'images' => array_values((array) ($data['images'] ?? [])),
            ]);
        } elseif ($key === 'why_choose_us') {
            $data = $request->validate([
                'heading' => ['required', 'string', 'max:150'],
                'reasons' => ['nullable', 'array'],
                'reasons.*.title' => ['required_with:reasons', 'string', 'max:150'],
                'reasons.*.detail' => ['nullable', 'string', 'max:600'],
            ]);
            $reasons = array_values(array_filter((array) ($data['reasons'] ?? []), fn ($r): bool => ! empty(trim((string) ($r['title'] ?? '')))));
            $content = array_merge($content, [
                'heading' => $data['heading'],
                'reasons' => $reasons,
            ]);
        } elseif ($key === 'contact') {
            $data = $request->validate([
                'heading' => ['required', 'string', 'max:150'],
                'phone' => ['nullable', 'string', 'max:60'],
                'email' => ['nullable', 'email', 'max:191'],
                'address' => ['nullable', 'string', 'max:500'],
                'opening_hours' => ['nullable', 'string', 'max:500'],
                'instagram' => ['nullable', 'url:http,https', 'max:500'],
                'facebook' => ['nullable', 'url:http,https', 'max:500'],
                'website' => ['nullable', 'url:http,https', 'max:500'],
            ]);
            $content = array_merge($content, [
                'heading' => $data['heading'],
                'phone' => $data['phone'] ?? null,
                'email' => $data['email'] ?? null,
                'address' => $data['address'] ?? null,
                'opening_hours' => $data['opening_hours'] ?? null,
                'social_links' => array_filter([
                    'instagram' => $data['instagram'] ?? null,
                    'facebook' => $data['facebook'] ?? null,
                    'website' => $data['website'] ?? null,
                ]),
            ]);

            // Sync owner-edited contact info back to VerificationRecord so snapshot remains truthful
            foreach (['phone' => 'Phone Number', 'email' => 'Email Address', 'address' => 'Business Address', 'opening_hours' => 'Opening Hours'] as $fk => $lbl) {
                if (array_key_exists($fk, $data)) {
                    $website->business->verificationRecords()->updateOrCreate(
                        ['business_id' => $website->business_id, 'field_key' => $fk],
                        [
                            'field_label' => $lbl,
                            'confirmed_value' => $data[$fk] ?: null,
                            'verification_status' => $data[$fk] ? 'user_provided' : 'not_found',
                            'chosen_source_name' => 'Owner Website Editor',
                            'verified_by_user_id' => $request->user()->id,
                            'verified_at' => now(),
                        ]
                    );
                }
            }
            $factVerification->buildConfirmedSnapshot($website->business);
        } elseif ($key === 'footer') {
            $data = $request->validate([
                'summary' => ['nullable', 'string', 'max:400'],
                'copyright' => ['nullable', 'string', 'max:180'],
            ]);
            $content = array_merge($content, $data);
        }

        // Sanitize XSS / forbidden phrases
        array_walk_recursive($content, function (&$item): void {
            if (is_string($item)) {
                $item = trim(strip_tags($item));
            }
        });

        $section->update([
            'content' => $content,
            'last_edited_by' => $request->user()->id,
        ]);

        $generator->recordVersionSnapshot($website, $request->user(), "Edited {$section->title} section");

        return redirect()
            ->route('websites.edit', ['website' => $website, 'section' => $section->section_key])
            ->with('status', "{$section->title} saved (v{$website->fresh()->current_version_number}).");
    }

    public function regenerateSection(
        Request $request,
        GeneratedWebsite $website,
        WebsiteSection $section,
        WebsiteGeneratorService $generator
    ): RedirectResponse {
        $this->authorize('update', $website->business);
        abort_unless($section->generated_website_id === $website->id, 404);

        $data = $request->validate([
            'instruction' => ['nullable', 'string', 'max:400'],
        ]);

        $res = $generator->regenerateSection($section, $data['instruction'] ?? null);

        if (! ($res['ok'] ?? false)) {
            return redirect()
                ->route('websites.edit', ['website' => $website, 'section' => $section->section_key])
                ->withErrors(['regenerate' => $res['message'] ?? 'Section regeneration failed.']);
        }

        return redirect()
            ->route('websites.edit', ['website' => $website, 'section' => $section->section_key])
            ->with('status', "Generated a revised draft for {$section->title}. Review and Accept or Reject below.");
    }

    public function acceptDraft(
        Request $request,
        GeneratedWebsite $website,
        WebsiteSection $section,
        WebsiteGeneratorService $generator
    ): RedirectResponse {
        $this->authorize('update', $website->business);
        abort_unless($section->generated_website_id === $website->id, 404);

        if (is_array($section->draft_regeneration)) {
            $section->update([
                'content' => $section->draft_regeneration,
                'draft_regeneration' => null,
                'last_edited_by' => $request->user()->id,
            ]);
            $generator->recordVersionSnapshot($website, $request->user(), "Accepted regenerated {$section->title} section");
        }

        return redirect()
            ->route('websites.edit', ['website' => $website, 'section' => $section->section_key])
            ->with('status', "Accepted revised {$section->title} section.");
    }

    public function rejectDraft(GeneratedWebsite $website, WebsiteSection $section): RedirectResponse
    {
        $this->authorize('update', $website->business);
        abort_unless($section->generated_website_id === $website->id, 404);

        $section->update(['draft_regeneration' => null]);

        return redirect()
            ->route('websites.edit', ['website' => $website, 'section' => $section->section_key])
            ->with('status', "Discarded draft revision for {$section->title}; kept existing content.");
    }

    public function updateTheme(
        Request $request,
        GeneratedWebsite $website,
        WebsiteGeneratorService $generator
    ): RedirectResponse {
        $this->authorize('update', $website->business);

        $data = $request->validate([
            'site_title' => ['required', 'string', 'max:191'],
            'tagline' => ['nullable', 'string', 'max:300'],
            'primary_color' => ['required', 'regex:/^#[0-9A-Fa-f]{6}$/'],
            'secondary_color' => ['required', 'regex:/^#[0-9A-Fa-f]{6}$/'],
            'accent_color' => ['required', 'regex:/^#[0-9A-Fa-f]{6}$/'],
            'surface_color' => ['required', 'regex:/^#[0-9A-Fa-f]{6}$/'],
            'text_color' => ['required', 'regex:/^#[0-9A-Fa-f]{6}$/'],
            'heading_font' => ['required', 'string', 'max:80'],
            'body_font' => ['required', 'string', 'max:80'],
        ]);

        $website->update([
            'site_title' => strip_tags($data['site_title']),
            'tagline' => isset($data['tagline']) ? strip_tags($data['tagline']) : null,
            'theme_config' => [
                'palette_name' => 'Custom Owner Palette',
                'primary_color' => $data['primary_color'],
                'secondary_color' => $data['secondary_color'],
                'accent_color' => $data['accent_color'],
                'surface_color' => $data['surface_color'],
                'text_color' => $data['text_color'],
                'heading_font' => $data['heading_font'],
                'body_font' => $data['body_font'],
            ],
        ]);

        $generator->recordVersionSnapshot($website, $request->user(), 'Updated site title & theme styling');

        return redirect()
            ->route('websites.edit', $website)
            ->with('status', 'Theme and site branding updated.');
    }

    public function restoreVersion(
        Request $request,
        GeneratedWebsite $website,
        WebsiteVersion $version,
        WebsiteGeneratorService $generator
    ): RedirectResponse {
        $this->authorize('update', $website->business);
        abort_unless($version->generated_website_id === $website->id, 404);

        $snapshot = $version->snapshot;
        DB::transaction(function () use ($website, $snapshot, $request): void {
            $website->update([
                'site_title' => $snapshot['site_title'] ?? $website->site_title,
                'tagline' => $snapshot['tagline'] ?? $website->tagline,
                'theme_config' => $snapshot['theme_config'] ?? $website->theme_config,
            ]);

            foreach ((array) ($snapshot['sections'] ?? []) as $secSnapshot) {
                $website->sections()
                    ->where('section_key', $secSnapshot['section_key'] ?? '')
                    ->update([
                        'is_enabled' => $secSnapshot['is_enabled'] ?? true,
                        'sort_order' => $secSnapshot['sort_order'] ?? 0,
                        'content' => $secSnapshot['content'] ?? [],
                        'draft_regeneration' => null,
                        'last_edited_by' => $request->user()->id,
                    ]);
            }
        });

        $generator->recordVersionSnapshot($website, $request->user(), "Restored version v{$version->version_number}");

        return redirect()
            ->route('websites.edit', $website)
            ->with('status', "Restored website to Version {$version->version_number}.");
    }
}
