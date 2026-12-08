<?php

namespace App\Http\Controllers;

use App\Models\GeneratedWebsite;
use App\Models\WebsitePublication;
use App\Services\WebsitePublisherService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class PublicationController extends Controller
{
    public function preview(Request $request, GeneratedWebsite $website): View
    {
        $this->authorize('view', $website->business);

        $website->load([
            'business.uploadedFiles',
            'sections' => fn ($q) => $q->orderBy('sort_order'),
            'latestPublication',
        ]);

        $siteData = [
            'business_id' => $website->business_id,
            'business_name' => $website->business->name,
            'city' => $website->business->city,
            'category' => $website->business->category,
            'site_title' => $website->site_title,
            'tagline' => $website->tagline,
            'business_category_style' => $website->business_category_style,
            'theme_config' => $website->theme_config,
            'sections' => $website->sections->map(fn ($s): array => [
                'section_key' => $s->section_key,
                'title' => $s->title,
                'is_enabled' => $s->is_enabled,
                'sort_order' => $s->sort_order,
                'content' => $s->content,
            ])->values()->all(),
            'logo_url' => $this->resolveLogoUrl($website),
        ];

        $isEmbed = $request->boolean('embed');

        return view('websites.preview', compact('website', 'siteData', 'isEmbed'));
    }

    public function publish(Request $request, GeneratedWebsite $website, WebsitePublisherService $publisher): RedirectResponse
    {
        $this->authorize('update', $website->business);

        $result = $publisher->publish($website, $request->user());

        if (! ($result['ok'] ?? false)) {
            return back()->withErrors(['publish' => $result['message'] ?? 'Unable to publish website.']);
        }

        return redirect()
            ->route('websites.edit', $website)
            ->with('status', 'Website published! Your public link is now live.');
    }

    public function unpublish(GeneratedWebsite $website, WebsitePublisherService $publisher): RedirectResponse
    {
        $this->authorize('update', $website->business);

        $publisher->unpublish($website);

        return redirect()
            ->route('websites.edit', $website)
            ->with('status', 'Website unpublished. Visitors can no longer access the public URL until republished.');
    }

    public function showPublic(string $slug): View
    {
        $publication = WebsitePublication::where('public_slug', $slug)
            ->where('status', 'published')
            ->firstOrFail();

        $siteData = $publication->published_snapshot;

        return view('sites.public', compact('publication', 'siteData'));
    }

    protected function resolveLogoUrl(GeneratedWebsite $website): ?string
    {
        $logo = $website->business->uploadedFiles
            ->firstWhere('file_category', 'logo');

        if (! $logo) {
            return null;
        }

        return route('business.assets.show', ['business' => $website->business_id, 'file' => $logo->id]);
    }
}
