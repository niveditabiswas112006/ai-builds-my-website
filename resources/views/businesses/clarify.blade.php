@extends('layouts.studio')

@section('title', "Verify & Clarify — {$business->name}")

@section('content')
<div class="studio-cream-aurora py-12 px-4 sm:px-6 lg:px-8">
    <div class="max-w-6xl mx-auto space-y-8">
        <div class="flex flex-col md:flex-row md:items-center justify-between gap-4">
            <div>
                <p class="text-xs font-bold uppercase tracking-widest text-violet-700 mb-1">Step 3 · Golden Rule: Never Invent Facts</p>
                <h1 class="font-display text-3xl sm:text-4xl font-bold text-[#141029]">Verify &amp; Clarify {{ $business->name }}</h1>
                <p class="text-sm text-[#5a5275] mt-1">Resolve missing or conflicting details below. Only confirmed facts will appear on your website.</p>
            </div>

            <div class="flex flex-wrap gap-3">
                <a href="{{ route('businesses.research', $business) }}" class="inline-flex items-center min-h-[48px] px-5 py-2.5 rounded-full border border-purple-200 bg-white text-sm font-semibold text-[#141029] hover:bg-purple-50">
                    ← Back to Research
                </a>

                @if ($business->latestWebsite)
                    <a href="{{ route('websites.edit', $business->latestWebsite) }}" class="inline-flex items-center min-h-[48px] px-6 py-2.5 rounded-full bg-[#211942] text-white text-sm font-semibold hover:bg-violet-700">
                        Open Website Editor
                    </a>
                @endif
            </div>
        </div>

        @if (! $geminiConfigured)
            <div role="alert" class="rounded-2xl border border-amber-300 bg-amber-50 p-4 text-sm text-amber-950">
                <strong>Gemini API Key Notice:</strong> <code>GEMINI_API_KEY</code> is currently empty in <code>.env</code>. You can still confirm all business details and upload photos now, and add your Gemini API key in <code>.env</code> when ready to generate website copy with Gemini.
            </div>
        @endif

        <div class="grid grid-cols-1 lg:grid-cols-12 gap-8">
            {{-- Left 8 Columns: Clarification Form --}}
            <div class="lg:col-span-8 space-y-6">
                <form action="{{ route('businesses.clarify.resolve', $business) }}" method="POST" class="space-y-6">
                    @csrf

                    {{-- Conflicting & Ambiguous Information --}}
                    @if ($conflictingItems->isNotEmpty())
                        <section class="rounded-3xl bg-white border-2 border-orange-200 p-6 sm:p-7 shadow-sm space-y-5">
                            <div class="flex items-center justify-between gap-2">
                                <h2 class="font-display text-2xl font-bold text-orange-950">Conflicting Information</h2>
                                <span class="badge-status bg-orange-100 text-orange-900">Action Required</span>
                            </div>

                            @foreach ($conflictingItems as $item)
                                <fieldset class="p-5 rounded-2xl bg-orange-50/50 border border-orange-200 space-y-3">
                                    <legend class="font-bold text-base text-[#141029] px-1">{{ $item->title }}</legend>
                                    <p class="text-sm text-slate-700">{{ $item->prompt_message }}</p>

                                    @if (is_array($item->candidate_options))
                                        <div class="space-y-2">
                                            @foreach ($item->candidate_options as $idx => $opt)
                                                @php
                                                    $optVal = $item->issue_type === 'ambiguous_business'
                                                        ? json_encode($opt)
                                                        : (string) ($opt['value'] ?? '');
                                                    $optDisplay = $item->issue_type === 'ambiguous_business'
                                                        ? trim(($opt['title'] ?? '').' — '.($opt['address'] ?? '').' '.($opt['phone'] ?? ''))
                                                        : (string) ($opt['value'] ?? '');
                                                @endphp
                                                <label class="flex items-start gap-3 p-3 rounded-xl bg-white border border-orange-200 cursor-pointer hover:border-violet-400">
                                                    <input type="radio" name="resolutions[{{ $item->id }}]" value="{{ $optVal }}" class="mt-1 accent-violet-600">
                                                    <span class="text-sm">
                                                        <strong class="block text-[#141029]">{{ $optDisplay }}</strong>
                                                        <span class="text-xs text-slate-500">
                                                            Source: {{ $opt['source_name'] ?? ($opt['category'] ?? 'Listing') }}
                                                            @if(!empty($opt['source_reference'])) ({{ $opt['source_reference'] }}) @endif
                                                        </span>
                                                    </span>
                                                </label>
                                            @endforeach
                                        </div>
                                    @endif

                                    <div>
                                        <label for="manual-{{ $item->id }}" class="block text-xs font-semibold text-slate-700 mb-1">Or enter the exact correct value manually:</label>
                                        <input type="text" id="manual-{{ $item->id }}" name="manual_resolutions[{{ $item->id }}]" placeholder="Type confirmed value (overrides selection above if filled)" class="studio-input">
                                    </div>
                                </fieldset>
                            @endforeach
                        </section>
                    @endif

                    {{-- Needs Confirmation & Restricted Sources --}}
                    @if ($needsConfirmationItems->isNotEmpty())
                        <section class="rounded-3xl bg-white border border-amber-200 p-6 sm:p-7 shadow-sm space-y-5">
                            <div class="flex items-center justify-between gap-2">
                                <h2 class="font-display text-2xl font-bold text-[#141029]">Needs Confirmation &amp; Restricted Sources</h2>
                                <span class="badge-status bg-amber-100 text-amber-900">Review</span>
                            </div>

                            @foreach ($needsConfirmationItems as $item)
                                <div class="p-5 rounded-2xl bg-amber-50/40 border border-amber-200 space-y-3">
                                    <h3 class="font-bold text-base text-[#141029]">{{ $item->title }}</h3>
                                    <p class="text-sm text-slate-700">{{ $item->prompt_message }}</p>

                                    @if ($item->issue_type === 'restricted_source')
                                        <p class="text-xs text-amber-900 bg-amber-100/70 p-2.5 rounded-xl">
                                            Tip: Upload menu screenshots, price lists, or photos in the right-hand panel, or enter the details in the fields below.
                                        </p>
                                        <input type="hidden" name="actions[{{ $item->id }}]" value="skip">
                                    @else
                                        @php $suggested = $item->candidate_options[0]['value'] ?? ''; @endphp
                                        <label for="confirm-{{ $item->id }}" class="block text-xs font-semibold text-slate-700">Confirm or edit value:</label>
                                        <input type="text" id="confirm-{{ $item->id }}" name="resolutions[{{ $item->id }}]" value="{{ $suggested }}" class="studio-input">
                                    @endif
                                </div>
                            @endforeach
                        </section>
                    @endif

                    {{-- Missing Information --}}
                    @if ($missingItems->isNotEmpty())
                        <section class="rounded-3xl bg-white border border-rose-200 p-6 sm:p-7 shadow-sm space-y-5">
                            <div class="flex items-center justify-between gap-2">
                                <h2 class="font-display text-2xl font-bold text-[#141029]">Missing Information</h2>
                                <span class="badge-status bg-rose-100 text-rose-800">Not Found</span>
                            </div>

                            @foreach ($missingItems as $item)
                                <div class="p-5 rounded-2xl bg-rose-50/40 border border-rose-200 space-y-3">
                                    <h3 class="font-bold text-base text-[#141029]">{{ $item->title }}</h3>
                                    <p class="text-sm text-slate-700">{{ $item->prompt_message }}</p>

                                    @if ($item->field_key === 'photos')
                                        <p class="text-xs text-slate-600">Use the <strong>Upload Photos / Screenshots</strong> card on the right to add real photos, or skip to continue with decorative graphics only.</p>
                                        <label class="inline-flex items-center gap-2 text-xs font-semibold text-slate-700">
                                            <input type="checkbox" name="actions[{{ $item->id }}]" value="skip" class="accent-violet-600">
                                            Skip for now (use decorative graphics only; never invent photos)
                                        </label>
                                    @else
                                        <div class="flex flex-col sm:flex-row gap-3 items-start sm:items-center">
                                            <div class="flex-1 w-full">
                                                <label for="missing-{{ $item->id }}" class="visually-hidden">{{ $item->title }}</label>
                                                @if ($item->field_key === 'description')
                                                    <textarea id="missing-{{ $item->id }}" name="resolutions[{{ $item->id }}]" rows="3" class="studio-textarea" placeholder="Enter your business description..."></textarea>
                                                @else
                                                    <input type="text" id="missing-{{ $item->id }}" name="resolutions[{{ $item->id }}]" class="studio-input" placeholder="Enter {{ strtolower($item->title) }}...">
                                                @endif
                                            </div>
                                            <label class="inline-flex items-center gap-2 text-xs font-semibold text-slate-600 shrink-0">
                                                <input type="checkbox" name="actions[{{ $item->id }}]" value="skip" class="accent-violet-600">
                                                Skip
                                            </label>
                                        </div>
                                    @endif
                                </div>
                            @endforeach
                        </section>
                    @endif

                    {{-- Direct Owner Verified Edits --}}
                    <section class="rounded-3xl bg-white border border-purple-200/80 p-6 sm:p-7 shadow-sm space-y-4">
                        <h2 class="font-display text-xl font-bold text-[#141029]">Add or Update Verified Contact Details</h2>
                        <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                            <div>
                                <label for="direct-phone" class="block text-xs font-semibold text-slate-700 mb-1">Phone Number</label>
                                <input type="tel" id="direct-phone" name="direct[phone]" value="{{ $verifiedRecords->firstWhere('field_key', 'phone')?->confirmed_value }}" class="studio-input" autocomplete="tel">
                            </div>
                            <div>
                                <label for="direct-email" class="block text-xs font-semibold text-slate-700 mb-1">Email Address</label>
                                <input type="email" id="direct-email" name="direct[email]" value="{{ $verifiedRecords->firstWhere('field_key', 'email')?->confirmed_value }}" class="studio-input" autocomplete="email">
                            </div>
                            <div>
                                <label for="direct-address" class="block text-xs font-semibold text-slate-700 mb-1">Business Address</label>
                                <input type="text" id="direct-address" name="direct[address]" value="{{ $verifiedRecords->firstWhere('field_key', 'address')?->confirmed_value }}" class="studio-input">
                            </div>
                            <div>
                                <label for="direct-hours" class="block text-xs font-semibold text-slate-700 mb-1">Opening Hours</label>
                                <input type="text" id="direct-hours" name="direct[opening_hours]" value="{{ $verifiedRecords->firstWhere('field_key', 'opening_hours')?->confirmed_value }}" class="studio-input" placeholder="e.g. Mon-Sat 9:00 AM - 8:00 PM">
                            </div>
                        </div>
                    </section>

                    <div class="flex flex-wrap items-center justify-between gap-4">
                        <button type="submit" class="min-h-[48px] px-7 py-3 rounded-full bg-[#211942] text-white font-semibold hover:bg-violet-700 transition shadow-sm cursor-pointer">
                            Save Confirmed Details
                        </button>
                    </div>
                </form>
            </div>

            {{-- Right 4 Columns: Verified Summary + Photo Upload + Generate Button --}}
            <aside class="lg:col-span-4 space-y-6">
                <div class="rounded-3xl bg-[#211942] text-white p-6 shadow-xl space-y-4">
                    <h2 class="font-display text-2xl font-bold">Ready to Build?</h2>
                    @if ($conflictingItems->isNotEmpty())
                        <div class="p-3 rounded-2xl bg-amber-400/15 border border-amber-300/40 text-xs text-amber-100 leading-relaxed">
                            <strong>1 step before generating:</strong> Select an option for each <strong>Conflicting Information</strong> item on the left and click <strong>Save Confirmed Details</strong> at the bottom first.
                        </div>
                    @else
                        <div class="p-3 rounded-2xl bg-emerald-400/15 border border-emerald-300/40 text-xs text-emerald-100 leading-relaxed">
                            <strong>Ready:</strong> No conflicts remaining. Click below to generate your custom website.
                        </div>
                    @endif
                    <form action="{{ route('businesses.generate', $business) }}" method="POST" data-loading-text="Generating Website with Gemini...">
                        @csrf
                        <button type="submit" class="w-full min-h-[48px] px-6 py-3.5 rounded-full bg-gradient-to-r from-violet-500 via-fuchsia-500 to-pink-500 text-white font-semibold shadow-lg hover:opacity-95 transition cursor-pointer">
                            Generate My Website
                        </button>
                    </form>
                </div>

                {{-- Upload Photos / Screenshots --}}
                <div class="rounded-3xl bg-white border border-purple-200/80 p-6 shadow-sm space-y-4">
                    <h2 class="font-display text-lg font-bold text-[#141029]">Upload Photos or Screenshots</h2>
                    <form action="{{ route('businesses.files.upload', $business) }}" method="POST" enctype="multipart/form-data" class="space-y-3">
                        @csrf
                        <div>
                            <label for="upload-cat" class="block text-xs font-semibold text-slate-700 mb-1">Asset type</label>
                            <select id="upload-cat" name="file_category" class="studio-select">
                                <option value="photo">Business / Product Photo</option>
                                <option value="logo">Business Logo</option>
                                <option value="price_list">Price List / Menu</option>
                                <option value="screenshot">Social Screenshot</option>
                            </select>
                        </div>
                        <div>
                            <label for="clarify-files" class="block text-xs font-semibold text-slate-700 mb-1">Select file(s)</label>
                            <input type="file" id="clarify-files" name="files[]" multiple required accept=".pdf,.txt,.csv,.jpg,.jpeg,.png,.webp" class="block w-full text-xs text-slate-700">
                        </div>
                        <button type="submit" class="w-full min-h-[44px] rounded-full bg-purple-100 text-purple-900 text-xs font-bold hover:bg-purple-200 transition cursor-pointer">
                            Upload to Business
                        </button>
                    </form>
                </div>

                {{-- Verified Information Ledger --}}
                <div class="rounded-3xl bg-white border border-emerald-200 p-6 shadow-sm space-y-4">
                    <div class="flex items-center justify-between">
                        <h2 class="font-display text-lg font-bold text-[#141029]">Verified Information</h2>
                        <span class="badge-status bg-emerald-100 text-emerald-800">{{ $verifiedRecords->count() }}</span>
                    </div>
                    <dl class="space-y-3 text-xs">
                        @forelse ($verifiedRecords as $rec)
                            <div class="p-3 rounded-xl bg-emerald-50/50 border border-emerald-100">
                                <dt class="font-bold text-emerald-950">{{ $rec->field_label }}</dt>
                                <dd class="text-slate-700 mt-0.5 break-words">{{ Str::limit($rec->confirmed_value, 140) }}</dd>
                                @if ($rec->chosen_source_name)
                                    <dd class="text-[11px] text-emerald-700 mt-1">Source: {{ $rec->chosen_source_name }}</dd>
                                @endif
                            </div>
                        @empty
                            <p class="text-slate-500">No verified details confirmed yet.</p>
                        @endforelse
                    </dl>
                </div>
            </aside>
        </div>
    </div>
</div>
@endsection
