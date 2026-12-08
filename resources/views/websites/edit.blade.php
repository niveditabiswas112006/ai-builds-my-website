@extends('layouts.studio')

@section('title', "Edit Website — {$website->site_title}")

@section('content')
@php
    $activeKey = request()->query('section', 'home');
    $activeSection = $website->sections->firstWhere('section_key', $activeKey) ?? $website->sections->first();
    $pub = $website->latestPublication;
    $isPublished = $pub && $pub->status === 'published';
    $theme = $website->theme_config ?? [];
@endphp

<div class="studio-cream-aurora py-8 px-4 sm:px-6 lg:px-8">
    <div class="max-w-7xl mx-auto space-y-6">
        {{-- Top Studio Action Bar --}}
        <div class="rounded-3xl bg-[#211942] text-white p-5 sm:p-6 shadow-xl flex flex-col lg:flex-row lg:items-center justify-between gap-4">
            <div>
                <div class="flex flex-wrap items-center gap-2 mb-1">
                    <span class="text-xs font-mono uppercase tracking-wider text-pink-300">Website Editor · v{{ $website->current_version_number }}</span>
                    <span class="badge-status {{ $isPublished ? 'bg-emerald-500/20 text-emerald-200 border border-emerald-400/30' : 'bg-white/10 text-purple-200' }}">
                        {{ $isPublished ? 'Published Live' : 'Draft Mode' }}
                    </span>
                </div>
                <h1 class="font-display text-2xl sm:text-3xl font-bold">{{ $website->site_title }}</h1>
            </div>

            <div class="flex flex-wrap items-center gap-3">
                <a href="{{ route('websites.preview', $website) }}" class="min-h-[44px] inline-flex items-center px-5 py-2 rounded-full bg-white/15 text-white text-sm font-semibold hover:bg-white/25 transition">
                    Full Preview
                </a>

                @if ($isPublished)
                    <a href="{{ route('sites.public', $pub->public_slug) }}" target="_blank" rel="noopener" class="min-h-[44px] inline-flex items-center px-5 py-2 rounded-full bg-emerald-500 text-white text-sm font-semibold hover:bg-emerald-600 transition">
                        View Live Website ↗
                    </a>
                    <button type="button" data-copy-text="{{ route('sites.public', $pub->public_slug) }}" class="min-h-[44px] px-4 py-2 rounded-full bg-white text-[#141029] text-sm font-semibold hover:bg-purple-100 transition cursor-pointer">
                        Copy Public URL
                    </button>
                    <form action="{{ route('websites.publish', $website) }}" method="POST" class="inline">
                        @csrf
                        <button type="submit" class="min-h-[44px] px-5 py-2 rounded-full bg-violet-500 text-white text-sm font-semibold hover:bg-violet-600 transition cursor-pointer">
                            Republish Updates
                        </button>
                    </form>
                    <form action="{{ route('websites.unpublish', $website) }}" method="POST" class="inline">
                        @csrf
                        <button type="submit" class="min-h-[44px] px-4 py-2 rounded-full border border-rose-300/40 text-rose-200 text-xs font-semibold hover:bg-rose-500/20 transition cursor-pointer">
                            Unpublish
                        </button>
                    </form>
                @else
                    <form action="{{ route('websites.publish', $website) }}" method="POST">
                        @csrf
                        <button type="submit" class="min-h-[44px] px-6 py-2.5 rounded-full bg-gradient-to-r from-violet-500 via-fuchsia-500 to-pink-500 text-white text-sm font-bold shadow-lg hover:opacity-95 transition cursor-pointer">
                            Publish My Website
                        </button>
                    </form>
                @endif
            </div>
        </div>

        @if ($isPublished)
            <div class="rounded-2xl bg-emerald-50 border border-emerald-200 p-4 flex flex-col sm:flex-row sm:items-center justify-between gap-2 text-sm text-emerald-950">
                <div>
                    <strong>Public URL:</strong>
                    <a href="{{ route('sites.public', $pub->public_slug) }}" target="_blank" rel="noopener" class="font-mono underline">{{ route('sites.public', $pub->public_slug) }}</a>
                </div>
                <span class="text-xs text-emerald-800">Note: Localhost URLs run on your machine; deploy to a production domain for public internet access.</span>
            </div>
        @endif

        <div class="grid grid-cols-1 lg:grid-cols-12 gap-6">
            {{-- LEFT SIDEBAR: Sections + Theme + Version History --}}
            <aside class="lg:col-span-4 space-y-6">
                <div class="rounded-3xl bg-white border border-purple-200/80 p-5 shadow-sm">
                    <h2 class="font-display text-lg font-bold text-[#141029] mb-3">Website Sections</h2>
                    <nav aria-label="Website sections" class="space-y-1.5">
                        @foreach ($website->sections as $sec)
                            @php $isActive = $activeSection && $activeSection->id === $sec->id; @endphp
                            <a href="{{ route('websites.edit', ['website' => $website, 'section' => $sec->section_key]) }}"
                               class="flex items-center justify-between px-3.5 py-2.5 rounded-xl text-sm font-semibold transition {{ $isActive ? 'bg-[#211942] text-white' : 'text-slate-700 hover:bg-purple-50' }}">
                                <span>{{ $sec->title }}</span>
                                <span class="text-[11px] px-2 py-0.5 rounded-full {{ $sec->is_enabled ? ($isActive ? 'bg-emerald-400/20 text-emerald-200' : 'bg-emerald-100 text-emerald-800') : 'bg-slate-200 text-slate-600' }}">
                                    {{ $sec->is_enabled ? 'On' : 'Hidden' }}
                                </span>
                            </a>
                        @endforeach
                    </nav>
                </div>

                {{-- Theme & Brand Editor --}}
                <div class="rounded-3xl bg-white border border-purple-200/80 p-5 shadow-sm">
                    <h2 class="font-display text-lg font-bold text-[#141029] mb-3">Branding &amp; Colours</h2>
                    <form action="{{ route('websites.theme.update', $website) }}" method="POST" class="space-y-3">
                        @csrf
                        @method('PATCH')
                        <div>
                            <label for="site_title" class="block text-xs font-semibold text-slate-700 mb-1">Site Title</label>
                            <input type="text" id="site_title" name="site_title" value="{{ $website->site_title }}" required class="studio-input">
                        </div>
                        <div>
                            <label for="tagline" class="block text-xs font-semibold text-slate-700 mb-1">Tagline</label>
                            <input type="text" id="tagline" name="tagline" value="{{ $website->tagline }}" class="studio-input">
                        </div>
                        <div class="grid grid-cols-5 gap-2">
                            <div>
                                <label for="primary_color" class="block text-[10px] font-semibold text-slate-600">Primary</label>
                                <input type="color" id="primary_color" name="primary_color" value="{{ $theme['primary_color'] ?? '#2d1b4e' }}" class="w-full h-10 rounded-lg border cursor-pointer">
                            </div>
                            <div>
                                <label for="secondary_color" class="block text-[10px] font-semibold text-slate-600">Band</label>
                                <input type="color" id="secondary_color" name="secondary_color" value="{{ $theme['secondary_color'] ?? '#f6efe7' }}" class="w-full h-10 rounded-lg border cursor-pointer">
                            </div>
                            <div>
                                <label for="accent_color" class="block text-[10px] font-semibold text-slate-600">Accent</label>
                                <input type="color" id="accent_color" name="accent_color" value="{{ $theme['accent_color'] ?? '#c86d51' }}" class="w-full h-10 rounded-lg border cursor-pointer">
                            </div>
                            <div>
                                <label for="surface_color" class="block text-[10px] font-semibold text-slate-600">Surface</label>
                                <input type="color" id="surface_color" name="surface_color" value="{{ $theme['surface_color'] ?? '#fffdf9' }}" class="w-full h-10 rounded-lg border cursor-pointer">
                            </div>
                            <div>
                                <label for="text_color" class="block text-[10px] font-semibold text-slate-600">Text</label>
                                <input type="color" id="text_color" name="text_color" value="{{ $theme['text_color'] ?? '#1f1b24' }}" class="w-full h-10 rounded-lg border cursor-pointer">
                            </div>
                        </div>
                        <div class="grid grid-cols-2 gap-2">
                            <div>
                                <label for="heading_font" class="block text-[11px] font-semibold text-slate-700 mb-1">Heading Font</label>
                                <select id="heading_font" name="heading_font" class="studio-select text-xs">
                                    @foreach (['Playfair Display', 'Cormorant Garamond', 'Sora', 'Plus Jakarta Sans'] as $hf)
                                        <option value="{{ $hf }}" @selected(($theme['heading_font'] ?? '') === $hf)>{{ $hf }}</option>
                                    @endforeach
                                </select>
                            </div>
                            <div>
                                <label for="body_font" class="block text-[11px] font-semibold text-slate-700 mb-1">Body Font</label>
                                <select id="body_font" name="body_font" class="studio-select text-xs">
                                    @foreach (['Plus Jakarta Sans', 'DM Sans', 'Inter'] as $bf)
                                        <option value="{{ $bf }}" @selected(($theme['body_font'] ?? '') === $bf)>{{ $bf }}</option>
                                    @endforeach
                                </select>
                            </div>
                        </div>
                        <button type="submit" class="w-full min-h-[42px] rounded-full bg-purple-100 text-purple-950 text-xs font-bold hover:bg-purple-200 transition cursor-pointer">
                            Save Theme &amp; Branding
                        </button>
                    </form>
                </div>

                {{-- Version History --}}
                <div class="rounded-3xl bg-white border border-purple-200/80 p-5 shadow-sm">
                    <h2 class="font-display text-lg font-bold text-[#141029] mb-3">Saved Version History</h2>
                    <div class="space-y-2 max-h-60 overflow-y-auto pr-1">
                        @foreach ($website->versions as $version)
                            <div class="p-3 rounded-xl bg-[#fcf9f3] border border-purple-100 flex items-center justify-between gap-2 text-xs">
                                <div class="min-w-0">
                                    <p class="font-bold text-[#141029]">v{{ $version->version_number }} · {{ $version->change_summary }}</p>
                                    <p class="text-[11px] text-slate-500">{{ $version->created_at->diffForHumans() }}</p>
                                </div>
                                <form action="{{ route('websites.versions.restore', ['website' => $website, 'version' => $version]) }}" method="POST">
                                    @csrf
                                    <button type="submit" class="px-2.5 py-1 rounded-lg bg-white border border-purple-200 font-semibold text-violet-800 hover:bg-violet-50 cursor-pointer">
                                        Restore
                                    </button>
                                </form>
                            </div>
                        @endforeach
                    </div>
                </div>
            </aside>

            {{-- RIGHT 8 COLUMNS: Section Editor + Regenerate + Live Embedded Preview --}}
            <div class="lg:col-span-8 space-y-6">
                @if ($activeSection)
                    @php $content = $activeSection->content ?? []; @endphp
                    <section class="rounded-3xl bg-white border border-purple-200/80 p-6 sm:p-7 shadow-sm space-y-6">
                        <div class="flex flex-wrap items-center justify-between gap-4 pb-4 border-b border-purple-100">
                            <div>
                                <p class="text-xs font-mono uppercase text-violet-700 font-semibold">Editing Section</p>
                                <h2 class="font-display text-2xl font-bold text-[#141029]">{{ $activeSection->title }}</h2>
                            </div>

                            <form action="{{ route('websites.sections.regenerate', ['website' => $website, 'section' => $activeSection]) }}" method="POST" class="flex flex-wrap items-center gap-2" data-loading-text="Regenerating...">
                                @csrf
                                <label for="regen-note" class="visually-hidden">Optional revision note</label>
                                <input type="text" id="regen-note" name="instruction" placeholder="Optional tone note (e.g. warmer)" class="px-3.5 py-2 rounded-full border border-purple-200 text-xs w-48">
                                <button type="submit" class="min-h-[40px] px-4 py-2 rounded-full bg-gradient-to-r from-violet-700 to-fuchsia-600 text-white text-xs font-bold hover:opacity-95 transition cursor-pointer">
                                    Regenerate This Section
                                </button>
                            </form>
                        </div>

                        {{-- Pending Regenerated Draft Comparison --}}
                        @if (is_array($activeSection->draft_regeneration))
                            <div class="rounded-2xl border-2 border-violet-300 bg-violet-50/70 p-5 space-y-3">
                                <div class="flex flex-wrap items-center justify-between gap-2">
                                    <h3 class="font-display text-lg font-bold text-violet-950">New Regenerated Draft Ready for Review</h3>
                                    <div class="flex gap-2">
                                        <form action="{{ route('websites.sections.accept-draft', ['website' => $website, 'section' => $activeSection]) }}" method="POST">
                                            @csrf
                                            <button type="submit" class="px-4 py-2 rounded-full bg-emerald-600 text-white text-xs font-bold hover:bg-emerald-700 cursor-pointer">
                                                Accept Revision
                                            </button>
                                        </form>
                                        <form action="{{ route('websites.sections.reject-draft', ['website' => $website, 'section' => $activeSection]) }}" method="POST">
                                            @csrf
                                            <button type="submit" class="px-4 py-2 rounded-full bg-white border border-rose-300 text-rose-800 text-xs font-bold hover:bg-rose-50 cursor-pointer">
                                                Reject &amp; Keep Current
                                            </button>
                                        </form>
                                    </div>
                                </div>
                                <pre class="text-xs bg-white p-3 rounded-xl border border-violet-200 overflow-x-auto text-slate-700">{{ json_encode($activeSection->draft_regeneration, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES) }}</pre>
                            </div>
                        @endif

                        {{-- Section Edit Form --}}
                        <form action="{{ route('websites.sections.update', ['website' => $website, 'section' => $activeSection]) }}" method="POST" class="space-y-4">
                            @csrf
                            @method('PATCH')

                            <label class="inline-flex items-center gap-2 text-sm font-semibold text-[#141029]">
                                <input type="hidden" name="is_enabled" value="0">
                                <input type="checkbox" name="is_enabled" value="1" @checked($activeSection->is_enabled) class="w-4 h-4 accent-violet-600">
                                Show this section on website
                            </label>

                            @if ($activeSection->section_key === 'home')
                                <div>
                                    <label for="headline" class="block text-xs font-semibold text-slate-700 mb-1">Main Heading</label>
                                    <input type="text" id="headline" name="headline" value="{{ $content['headline'] ?? '' }}" required class="studio-input">
                                </div>
                                <div>
                                    <label for="subheadline" class="block text-xs font-semibold text-slate-700 mb-1">Subheading</label>
                                    <textarea id="subheadline" name="subheadline" rows="2" class="studio-textarea">{{ $content['subheadline'] ?? '' }}</textarea>
                                </div>
                                <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                                    <div>
                                        <label for="cta_text" class="block text-xs font-semibold text-slate-700 mb-1">Primary CTA Button Text</label>
                                        <input type="text" id="cta_text" name="cta_text" value="{{ $content['cta_text'] ?? '' }}" class="studio-input">
                                    </div>
                                    <div>
                                        <label for="hero_image_url" class="block text-xs font-semibold text-slate-700 mb-1">Hero Image (Uploaded Assets Only)</label>
                                        <select id="hero_image_url" name="hero_image_url" class="studio-select">
                                            <option value="">No Hero Photo</option>
                                            @foreach ($photos as $p)
                                                @php $assetUrl = route('business.assets.show', ['business' => $website->business_id, 'file' => $p->id]); @endphp
                                                <option value="{{ $assetUrl }}" @selected(($content['hero_image_url'] ?? '') === $assetUrl)>{{ $p->original_name }}</option>
                                            @endforeach
                                        </select>
                                    </div>
                                </div>
                            @elseif ($activeSection->section_key === 'about')
                                <div>
                                    <label for="about-heading" class="block text-xs font-semibold text-slate-700 mb-1">Section Heading</label>
                                    <input type="text" id="about-heading" name="heading" value="{{ $content['heading'] ?? 'About Us' }}" required class="studio-input">
                                </div>
                                <div>
                                    <label for="about-desc" class="block text-xs font-semibold text-slate-700 mb-1">Business Description</label>
                                    <textarea id="about-desc" name="description" rows="4" required class="studio-textarea">{{ $content['description'] ?? '' }}</textarea>
                                </div>
                                <div>
                                    <label for="about-mission" class="block text-xs font-semibold text-slate-700 mb-1">Mission / Story</label>
                                    <textarea id="about-mission" name="mission" rows="2" class="studio-textarea">{{ $content['mission'] ?? '' }}</textarea>
                                </div>
                                <div>
                                    <label for="about-highlights" class="block text-xs font-semibold text-slate-700 mb-1">Highlights (one per line)</label>
                                    <textarea id="about-highlights" name="highlights_text" rows="3" class="studio-textarea">{{ implode("\n", (array) ($content['highlights'] ?? [])) }}</textarea>
                                </div>
                            @elseif (in_array($activeSection->section_key, ['services', 'products'], true))
                                <div>
                                    <label for="list-heading" class="block text-xs font-semibold text-slate-700 mb-1">Heading</label>
                                    <input type="text" id="list-heading" name="heading" value="{{ $content['heading'] ?? $activeSection->title }}" required class="studio-input">
                                </div>
                                <div>
                                    <label for="list-intro" class="block text-xs font-semibold text-slate-700 mb-1">Intro Text</label>
                                    <input type="text" id="list-intro" name="intro" value="{{ $content['intro'] ?? '' }}" class="studio-input">
                                </div>

                                <div id="items-repeater" class="space-y-3">
                                    @foreach ((array) ($content['items'] ?? []) as $idx => $item)
                                        <div data-repeater-row class="p-4 rounded-2xl bg-[#fcf9f3] border border-purple-200 grid grid-cols-1 sm:grid-cols-12 gap-3 items-start">
                                            <div class="sm:col-span-4">
                                                <input type="text" name="items[{{ $idx }}][name]" value="{{ $item['name'] ?? '' }}" placeholder="Item name" required class="studio-input">
                                            </div>
                                            <div class="sm:col-span-3">
                                                <input type="text" name="items[{{ $idx }}][price]" value="{{ $item['price'] ?? '' }}" placeholder="Verified price (optional)" class="studio-input">
                                            </div>
                                            <div class="sm:col-span-4">
                                                <input type="text" name="items[{{ $idx }}][description]" value="{{ $item['description'] ?? '' }}" placeholder="Description" class="studio-input">
                                            </div>
                                            <button type="button" data-remove-repeater-row class="sm:col-span-1 min-h-[48px] rounded-xl bg-rose-50 text-rose-700 text-xs font-bold hover:bg-rose-100 cursor-pointer">✕</button>
                                        </div>
                                    @endforeach
                                </div>

                                <template id="item-row-template">
                                    <div data-repeater-row class="p-4 rounded-2xl bg-[#fcf9f3] border border-purple-200 grid grid-cols-1 sm:grid-cols-12 gap-3 items-start">
                                        <div class="sm:col-span-4"><input type="text" name="items[__INDEX__][name]" placeholder="Item name" required class="studio-input"></div>
                                        <div class="sm:col-span-3"><input type="text" name="items[__INDEX__][price]" placeholder="Verified price" class="studio-input"></div>
                                        <div class="sm:col-span-4"><input type="text" name="items[__INDEX__][description]" placeholder="Description" class="studio-input"></div>
                                        <button type="button" data-remove-repeater-row class="sm:col-span-1 min-h-[48px] rounded-xl bg-rose-50 text-rose-700 text-xs font-bold hover:bg-rose-100 cursor-pointer">✕</button>
                                    </div>
                                </template>

                                <button type="button" data-add-repeater-row="items-repeater" data-repeater-template="item-row-template" class="px-4 py-2 rounded-full bg-purple-100 text-purple-900 text-xs font-bold hover:bg-purple-200 cursor-pointer">
                                    + Add Item
                                </button>
                            @elseif ($activeSection->section_key === 'gallery')
                                <div>
                                    <label for="gal-heading" class="block text-xs font-semibold text-slate-700 mb-1">Gallery Heading</label>
                                    <input type="text" id="gal-heading" name="heading" value="{{ $content['heading'] ?? 'Gallery' }}" required class="studio-input">
                                </div>
                                <div>
                                    <label for="gal-intro" class="block text-xs font-semibold text-slate-700 mb-1">Intro</label>
                                    <input type="text" id="gal-intro" name="intro" value="{{ $content['intro'] ?? '' }}" class="studio-input">
                                </div>

                                <div id="gallery-repeater" class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                                    @foreach ((array) ($content['images'] ?? []) as $idx => $img)
                                        <div data-repeater-row class="p-3 rounded-2xl border border-purple-200 bg-[#fcf9f3] space-y-2">
                                            <img src="{{ $img['url'] ?? '' }}" alt="Gallery asset" class="w-full h-32 object-cover rounded-xl">
                                            <input type="hidden" name="images[{{ $idx }}][url]" value="{{ $img['url'] ?? '' }}">
                                            <input type="text" name="images[{{ $idx }}][caption]" value="{{ $img['caption'] ?? '' }}" placeholder="Caption" class="studio-input">
                                            <button type="button" data-remove-repeater-row class="w-full py-1.5 rounded-xl bg-rose-50 text-rose-700 text-xs font-bold hover:bg-rose-100 cursor-pointer">Remove from Gallery</button>
                                        </div>
                                    @endforeach
                                </div>
                            @elseif ($activeSection->section_key === 'why_choose_us')
                                <div>
                                    <label for="why-heading" class="block text-xs font-semibold text-slate-700 mb-1">Heading</label>
                                    <input type="text" id="why-heading" name="heading" value="{{ $content['heading'] ?? 'Why Choose Us' }}" required class="studio-input">
                                </div>
                                <div id="reasons-repeater" class="space-y-3">
                                    @foreach ((array) ($content['reasons'] ?? []) as $idx => $r)
                                        <div data-repeater-row class="p-4 rounded-2xl bg-[#fcf9f3] border border-purple-200 grid grid-cols-1 sm:grid-cols-12 gap-3 items-start">
                                            <div class="sm:col-span-5"><input type="text" name="reasons[{{ $idx }}][title]" value="{{ $r['title'] ?? '' }}" required class="studio-input"></div>
                                            <div class="sm:col-span-6"><input type="text" name="reasons[{{ $idx }}][detail]" value="{{ $r['detail'] ?? '' }}" class="studio-input"></div>
                                            <button type="button" data-remove-repeater-row class="sm:col-span-1 min-h-[48px] rounded-xl bg-rose-50 text-rose-700 text-xs font-bold cursor-pointer">✕</button>
                                        </div>
                                    @endforeach
                                </div>
                            @elseif ($activeSection->section_key === 'contact')
                                @php $links = $content['social_links'] ?? []; @endphp
                                <div>
                                    <label for="c-heading" class="block text-xs font-semibold text-slate-700 mb-1">Heading</label>
                                    <input type="text" id="c-heading" name="heading" value="{{ $content['heading'] ?? 'Visit & Contact' }}" required class="studio-input">
                                </div>
                                <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                                    <div>
                                        <label for="c-phone" class="block text-xs font-semibold text-slate-700 mb-1">Phone Number</label>
                                        <input type="tel" id="c-phone" name="phone" value="{{ $content['phone'] ?? '' }}" class="studio-input">
                                    </div>
                                    <div>
                                        <label for="c-email" class="block text-xs font-semibold text-slate-700 mb-1">Email</label>
                                        <input type="email" id="c-email" name="email" value="{{ $content['email'] ?? '' }}" class="studio-input">
                                    </div>
                                    <div>
                                        <label for="c-address" class="block text-xs font-semibold text-slate-700 mb-1">Address</label>
                                        <input type="text" id="c-address" name="address" value="{{ $content['address'] ?? '' }}" class="studio-input">
                                    </div>
                                    <div>
                                        <label for="c-hours" class="block text-xs font-semibold text-slate-700 mb-1">Opening Hours</label>
                                        <input type="text" id="c-hours" name="opening_hours" value="{{ $content['opening_hours'] ?? '' }}" class="studio-input">
                                    </div>
                                    <div>
                                        <label for="c-ig" class="block text-xs font-semibold text-slate-700 mb-1">Instagram URL</label>
                                        <input type="url" id="c-ig" name="instagram" value="{{ $links['instagram'] ?? '' }}" class="studio-input">
                                    </div>
                                    <div>
                                        <label for="c-fb" class="block text-xs font-semibold text-slate-700 mb-1">Facebook URL</label>
                                        <input type="url" id="c-fb" name="facebook" value="{{ $links['facebook'] ?? '' }}" class="studio-input">
                                    </div>
                                </div>
                            @elseif ($activeSection->section_key === 'footer')
                                <div>
                                    <label for="f-summary" class="block text-xs font-semibold text-slate-700 mb-1">Footer Summary</label>
                                    <input type="text" id="f-summary" name="summary" value="{{ $content['summary'] ?? '' }}" class="studio-input">
                                </div>
                                <div>
                                    <label for="f-copy" class="block text-xs font-semibold text-slate-700 mb-1">Copyright Line</label>
                                    <input type="text" id="f-copy" name="copyright" value="{{ $content['copyright'] ?? '' }}" class="studio-input">
                                </div>
                            @endif

                            <div class="pt-3 border-t border-purple-100 flex justify-end">
                                <button type="submit" class="min-h-[48px] px-7 py-3 rounded-full bg-[#211942] text-white text-sm font-semibold hover:bg-violet-700 transition shadow-sm cursor-pointer">
                                    Save {{ $activeSection->title }} Changes
                                </button>
                            </div>
                        </form>

                        @if ($activeSection->section_key === 'gallery')
                            {{-- Upload new gallery photos directly inside Gallery Editor --}}
                            <div class="pt-4 border-t border-purple-100">
                                <h3 class="font-bold text-sm text-[#141029] mb-2">Upload Additional Gallery Photos</h3>
                                <form action="{{ route('businesses.files.upload', $website->business) }}" method="POST" enctype="multipart/form-data" class="flex flex-wrap items-center gap-3">
                                    @csrf
                                    <input type="hidden" name="file_category" value="photo">
                                    <input type="file" name="files[]" multiple required accept=".jpg,.jpeg,.png,.webp" class="text-xs">
                                    <button type="submit" class="px-4 py-2 rounded-full bg-purple-100 text-purple-900 text-xs font-bold hover:bg-purple-200 cursor-pointer">
                                        Upload Photo(s)
                                    </button>
                                </form>
                            </div>
                        @endif
                    </section>
                @endif

                {{-- Live Embedded Website Preview --}}
                <section class="rounded-3xl bg-white border border-purple-200/80 p-4 shadow-sm">
                    <div class="flex items-center justify-between px-2 pb-3">
                        <h2 class="font-display text-lg font-bold text-[#141029]">Live Website Preview</h2>
                        <a href="{{ route('websites.preview', $website) }}" class="text-xs font-semibold text-violet-700 hover:underline">Open Fullscreen Responsive Preview →</a>
                    </div>
                    <iframe
                        src="{{ route('websites.preview', ['website' => $website, 'embed' => 1]) }}"
                        title="Live preview of {{ $website->site_title }}"
                        class="w-full h-[540px] rounded-2xl border border-purple-200 bg-white"
                    ></iframe>
                </section>
            </div>
        </div>
    </div>
</div>
@endsection
