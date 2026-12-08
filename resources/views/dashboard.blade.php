@extends('layouts.studio')

@section('title', 'My Businesses — AI Builds My Website')

@section('content')
<div class="studio-cream-aurora py-12 px-4 sm:px-6 lg:px-8">
    <div class="max-w-7xl mx-auto space-y-8">
        <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4">
            <div>
                <p class="text-xs font-bold uppercase tracking-widest text-violet-700 mb-1">Owner Workspace</p>
                <h1 class="font-display text-3xl sm:text-4xl font-bold text-[#141029]">Your Business Studios</h1>
                <p class="text-sm text-[#5a5275] mt-1">Switch cleanly between businesses—each business keeps isolated sources, documents, versions, and public URLs.</p>
            </div>
            <a href="{{ route('businesses.create') }}" class="inline-flex items-center justify-center min-h-[48px] px-6 py-3 rounded-full bg-gradient-to-r from-[#211942] via-violet-700 to-fuchsia-600 text-white font-semibold shadow-md hover:opacity-95 transition">
                + Add New Business
            </a>
        </div>

        @if ($businesses->isEmpty())
            <div class="rounded-3xl bg-white border border-purple-200/80 p-12 text-center max-w-2xl mx-auto shadow-sm">
                <span class="inline-flex w-14 h-14 rounded-2xl bg-purple-100 text-violet-700 items-center justify-center mb-4 font-display text-2xl font-bold">✦</span>
                <h2 class="font-display text-2xl font-bold text-[#141029] mb-2">No businesses created yet</h2>
                <p class="text-sm text-[#5a5275] mb-6">Share your business name, city, links, or PDFs to generate your first verified website.</p>
                <a href="{{ route('businesses.create') }}" class="inline-flex items-center justify-center min-h-[48px] px-7 py-3 rounded-full bg-violet-700 text-white font-semibold hover:bg-violet-800 transition">
                    Build My Website
                </a>
            </div>
        @else
            <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                @foreach ($businesses as $business)
                    @php
                        $openClarifications = $business->clarificationRequests->where('status', 'open')->count();
                        $website = $business->latestWebsite;
                        $pub = $business->activePublication;
                        $badgeColors = match ($business->status) {
                            'published' => 'bg-emerald-100 text-emerald-800 border-emerald-200',
                            'generated' => 'bg-violet-100 text-violet-800 border-violet-200',
                            'ready_to_generate' => 'bg-sky-100 text-sky-800 border-sky-200',
                            'needs_clarification' => 'bg-amber-100 text-amber-800 border-amber-200',
                            default => 'bg-slate-100 text-slate-700 border-slate-200',
                        };
                    @endphp
                    <article class="rounded-3xl bg-white border border-purple-200/80 p-6 shadow-sm flex flex-col justify-between gap-5">
                        <div>
                            <div class="flex items-start justify-between gap-3">
                                <div>
                                    <h2 class="font-display text-2xl font-bold text-[#141029]">{{ $business->name }}</h2>
                                    <p class="text-sm text-[#5a5275]">{{ $business->city }} @if($business->category) · {{ $business->category }} @endif</p>
                                </div>
                                <span class="badge-status border {{ $badgeColors }}">
                                    {{ str_replace('_', ' ', ucfirst($business->status)) }}
                                </span>
                            </div>

                            @if ($business->description)
                                <p class="mt-3 text-sm text-slate-600 line-clamp-2">{{ $business->description }}</p>
                            @endif

                            <div class="mt-4 flex flex-wrap gap-2 text-xs text-slate-600">
                                <span class="px-2.5 py-1 rounded-lg bg-purple-50 border border-purple-100">
                                    Open clarifications: <strong>{{ $openClarifications }}</strong>
                                </span>
                                @if ($website)
                                    <span class="px-2.5 py-1 rounded-lg bg-pink-50 border border-pink-100">
                                        Website v{{ $website->current_version_number }}
                                    </span>
                                @endif
                            </div>

                            @if ($pub)
                                <div class="mt-4 p-3 rounded-2xl bg-emerald-50 border border-emerald-200 flex items-center justify-between gap-2">
                                    <div class="min-w-0">
                                        <p class="text-[11px] font-bold uppercase tracking-wider text-emerald-800">Live Public URL</p>
                                        <a href="{{ route('sites.public', $pub->public_slug) }}" target="_blank" rel="noopener" class="text-xs font-mono text-emerald-900 underline truncate block">
                                            {{ route('sites.public', $pub->public_slug) }}
                                        </a>
                                    </div>
                                    <button type="button" data-copy-text="{{ route('sites.public', $pub->public_slug) }}" class="px-3 py-1.5 rounded-xl bg-white border border-emerald-300 text-xs font-semibold text-emerald-900 hover:bg-emerald-100 shrink-0 cursor-pointer">
                                        Copy
                                    </button>
                                </div>
                            @endif
                        </div>

                        <div class="flex flex-wrap gap-2 pt-3 border-t border-purple-100">
                            <a href="{{ route('businesses.research', $business) }}" class="px-3.5 py-2 rounded-xl text-xs font-semibold bg-purple-50 text-purple-900 hover:bg-purple-100 transition">
                                1. Research
                            </a>
                            <a href="{{ route('businesses.clarify', $business) }}" class="px-3.5 py-2 rounded-xl text-xs font-semibold bg-amber-50 text-amber-900 hover:bg-amber-100 transition">
                                2. Clarify &amp; Verify
                            </a>
                            @if ($website)
                                <a href="{{ route('websites.edit', $website) }}" class="px-3.5 py-2 rounded-xl text-xs font-semibold bg-[#211942] text-white hover:bg-violet-700 transition">
                                    3. Edit Website
                                </a>
                                <a href="{{ route('websites.preview', $website) }}" class="px-3.5 py-2 rounded-xl text-xs font-semibold bg-pink-50 text-pink-900 hover:bg-pink-100 transition">
                                    Preview
                                </a>
                            @endif
                        </div>
                    </article>
                @endforeach
            </div>
        @endif
    </div>
</div>
@endsection
