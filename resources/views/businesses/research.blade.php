@extends('layouts.studio')

@section('title', "Research & Extraction — {$business->name}")

@section('content')
<div class="studio-cream-aurora py-12 px-4 sm:px-6 lg:px-8">
    <div class="max-w-6xl mx-auto space-y-8">
        <div class="flex flex-col md:flex-row md:items-center justify-between gap-4">
            <div>
                <p class="text-xs font-bold uppercase tracking-widest text-violet-700 mb-1">Step 2 · Data Extraction &amp; Source Audit</p>
                <h1 class="font-display text-3xl sm:text-4xl font-bold text-[#141029]">{{ $business->name }}</h1>
                <p class="text-sm text-[#5a5275] mt-1">{{ $business->city }} @if($business->category) · {{ $business->category }} @endif</p>
            </div>

            <div class="flex flex-wrap gap-3">
                <form action="{{ route('businesses.research.run', $business) }}" method="POST" data-loading-text="Running Real Backend Research...">
                    @csrf
                    <button type="submit" class="min-h-[48px] px-6 py-3 rounded-full bg-[#211942] text-white font-semibold hover:bg-violet-700 transition shadow-sm cursor-pointer">
                        {{ $business->pipeline_log ? 'Re-run Research Pipeline' : 'Run Research & Extraction' }}
                    </button>
                </form>

                @if ($business->pipeline_log)
                    <a href="{{ route('businesses.clarify', $business) }}" class="inline-flex items-center justify-center min-h-[48px] px-6 py-3 rounded-full bg-gradient-to-r from-violet-700 to-fuchsia-600 text-white font-semibold shadow-md hover:opacity-95 transition">
                        Review &amp; Clarify Details →
                    </a>
                @endif
            </div>
        </div>

        @if (! $business->pipeline_log)
            <div class="rounded-3xl bg-white border border-purple-200 p-8 shadow-sm">
                <h2 class="font-display text-2xl font-bold text-[#141029] mb-2">Ready to inspect your submitted sources</h2>
                <p class="text-sm text-[#5a5275] mb-5">
                    Click <strong>Run Research &amp; Extraction</strong> above to execute the 8-stage backend pipeline: reading your input, parsing uploaded PDFs/price lists, inspecting your website and social links, running public web search (if configured), and detecting missing or conflicting facts.
                </p>
                <form action="{{ route('businesses.research.run', $business) }}" method="POST" data-loading-text="Extracting & Verifying...">
                    @csrf
                    <button type="submit" class="min-h-[48px] px-7 py-3 rounded-full bg-gradient-to-r from-violet-700 to-fuchsia-600 text-white font-semibold shadow-md cursor-pointer">
                        Start Research Pipeline Now
                    </button>
                </form>
            </div>
        @else
            {{-- 8 Real Processing Stages --}}
            <section class="rounded-3xl bg-white border border-purple-200/80 p-6 sm:p-8 shadow-sm">
                <h2 class="font-display text-2xl font-bold text-[#141029] mb-5">Backend Processing Stages</h2>
                <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                    @foreach ($business->pipeline_log as $stage)
                        @php
                            $st = $stage['status'] ?? 'completed';
                            $pill = match ($st) {
                                'completed' => 'bg-emerald-100 text-emerald-800',
                                'partial' => 'bg-amber-100 text-amber-800',
                                'unavailable' => 'bg-rose-100 text-rose-800',
                                default => 'bg-slate-100 text-slate-700',
                            };
                        @endphp
                        <div class="p-4 rounded-2xl border border-purple-100 bg-[#fcf9f3] flex items-start justify-between gap-3">
                            <div>
                                <p class="text-xs font-mono text-violet-700 font-semibold">STAGE {{ $stage['step'] }}</p>
                                <h3 class="font-semibold text-sm text-[#141029]">{{ $stage['label'] }}</h3>
                                <p class="text-xs text-[#5a5275] mt-1">{{ $stage['detail'] }}</p>
                            </div>
                            <span class="badge-status shrink-0 {{ $pill }}">{{ ucfirst($st) }}</span>
                        </div>
                    @endforeach
                </div>
            </section>

            {{-- Source Verification Registry --}}
            <section class="rounded-3xl bg-white border border-purple-200/80 p-6 sm:p-8 shadow-sm">
                <h2 class="font-display text-2xl font-bold text-[#141029] mb-5">Source Verification Status</h2>
                <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-4">
                    @foreach ($business->sources as $source)
                        @php
                            $sBadge = match ($source->status) {
                                'verified' => 'bg-emerald-100 text-emerald-800',
                                'user_provided' => 'bg-sky-100 text-sky-800',
                                'needs_confirmation' => 'bg-amber-100 text-amber-800',
                                'conflicting' => 'bg-orange-100 text-orange-800',
                                'unavailable', 'not_found' => 'bg-rose-100 text-rose-800',
                                default => 'bg-slate-100 text-slate-700',
                            };
                        @endphp
                        <div class="p-4 rounded-2xl border border-purple-100 bg-[#fcf9f3] space-y-2">
                            <div class="flex items-center justify-between gap-2">
                                <span class="text-xs font-bold uppercase tracking-wider text-violet-700">{{ str_replace('_', ' ', $source->source_type) }}</span>
                                <span class="badge-status {{ $sBadge }}">{{ str_replace('_', ' ', ucfirst($source->status)) }}</span>
                            </div>
                            <p class="font-semibold text-sm text-[#141029]">{{ $source->source_name }}</p>
                            @if ($source->source_url)
                                <p class="text-xs font-mono text-slate-500 break-all">{{ $source->source_url }}</p>
                            @endif
                            @if ($source->status_reason)
                                <p class="text-xs text-rose-800 bg-rose-50 p-2 rounded-xl border border-rose-100">{{ $source->status_reason }}</p>
                            @endif
                        </div>
                    @endforeach
                </div>
            </section>

            {{-- Uploaded Files Audit --}}
            @if ($business->uploadedFiles->isNotEmpty())
                <section class="rounded-3xl bg-white border border-purple-200/80 p-6 sm:p-8 shadow-sm">
                    <h2 class="font-display text-2xl font-bold text-[#141029] mb-4">Uploaded Documents &amp; Media</h2>
                    <div class="overflow-x-auto">
                        <table class="w-full text-left text-sm border-collapse">
                            <thead>
                                <tr class="border-b border-purple-100 text-xs uppercase text-[#5a5275]">
                                    <th class="py-3 pr-4">File</th>
                                    <th class="py-3 pr-4">Category</th>
                                    <th class="py-3 pr-4">Status</th>
                                    <th class="py-3">Details / Notes</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-purple-50">
                                @foreach ($business->uploadedFiles as $file)
                                    <tr>
                                        <td class="py-3 pr-4 font-medium text-[#141029]">{{ $file->original_name }}</td>
                                        <td class="py-3 pr-4 text-xs uppercase font-mono text-violet-700">{{ $file->file_category }}</td>
                                        <td class="py-3 pr-4">
                                            <span class="badge-status {{ $file->extraction_status === 'processed' ? 'bg-emerald-100 text-emerald-800' : 'bg-rose-100 text-rose-800' }}">
                                                {{ ucfirst($file->extraction_status) }}
                                            </span>
                                        </td>
                                        <td class="py-3 text-xs text-slate-600">
                                            @if ($file->extraction_error)
                                                <span class="text-rose-700">{{ $file->extraction_error }}</span>
                                            @elseif ($file->extracted_text)
                                                {{ Str::limit($file->extracted_text, 140) }}
                                            @else
                                                Visual asset stored privately
                                            @endif
                                        </td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                </section>
            @endif

            {{-- Extracted Details Table --}}
            <section class="rounded-3xl bg-white border border-purple-200/80 p-6 sm:p-8 shadow-sm">
                <div class="flex flex-wrap items-center justify-between gap-4 mb-4">
                    <h2 class="font-display text-2xl font-bold text-[#141029]">Extracted Details &amp; Source Traceability</h2>
                    <a href="{{ route('businesses.clarify', $business) }}" class="min-h-[44px] inline-flex items-center px-6 py-2.5 rounded-full bg-gradient-to-r from-violet-700 to-fuchsia-600 text-white text-sm font-semibold shadow-sm hover:opacity-95 transition">
                        Proceed to Verification &amp; Clarification →
                    </a>
                </div>
                <div class="overflow-x-auto">
                    <table class="w-full text-left text-sm border-collapse">
                        <thead>
                            <tr class="border-b border-purple-100 text-xs uppercase text-[#5a5275]">
                                <th class="py-3 pr-4">Information Field</th>
                                <th class="py-3 pr-4">Extracted Value</th>
                                <th class="py-3 pr-4">Source</th>
                                <th class="py-3">Status</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-purple-50">
                            @foreach ($business->extractedDetails as $detail)
                                @php
                                    $dBadge = match ($detail->verification_status) {
                                        'verified' => 'bg-emerald-100 text-emerald-800',
                                        'user_provided' => 'bg-sky-100 text-sky-800',
                                        'conflicting' => 'bg-orange-100 text-orange-800',
                                        default => 'bg-amber-100 text-amber-800',
                                    };
                                @endphp
                                <tr>
                                    <td class="py-3 pr-4 font-semibold text-[#141029]">{{ $detail->field_label }}</td>
                                    <td class="py-3 pr-4 text-slate-700 max-w-md">{{ Str::limit($detail->extracted_value, 180) }}</td>
                                    <td class="py-3 pr-4 text-xs text-slate-500">
                                        {{ $detail->source_name }}
                                        @if ($detail->source_reference)
                                            <span class="block font-mono text-[11px] truncate max-w-[220px]">{{ $detail->source_reference }}</span>
                                        @endif
                                    </td>
                                    <td class="py-3">
                                        <span class="badge-status {{ $dBadge }}">{{ str_replace('_', ' ', ucfirst($detail->verification_status)) }}</span>
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            </section>
        @endif
    </div>
</div>
@endsection
