@extends('layouts.studio')

@section('title', "Let's Get to Know Your Business — AI Builds My Website")

@section('content')
<div class="studio-cream-aurora py-12 px-4 sm:px-6 lg:px-8">
    <div class="max-w-4xl mx-auto">
        <div class="mb-8 text-center sm:text-left">
            <p class="text-xs font-bold uppercase tracking-widest text-violet-700 mb-2">Step 1 of 3 · Business Onboarding</p>
            <h1 class="font-display text-3xl sm:text-4xl font-bold text-[#141029]">Let's Get to Know Your Business.</h1>
            <p class="text-base text-[#5a5275] mt-2">Tell us a little about your business. Share whatever information you already have—partial details are completely welcome.</p>
        </div>

        {{-- Accessible Wizard Progress Navigation --}}
        <nav aria-label="Onboarding steps" class="mb-8">
            <ol class="grid grid-cols-3 gap-3">
                <li>
                    <button type="button" data-step-indicator="0" aria-current="step" class="w-full text-left p-3.5 rounded-2xl border border-purple-200 bg-white shadow-sm transition cursor-pointer data-[state=active]:border-violet-600 data-[state=active]:ring-2 data-[state=active]:ring-violet-200 data-[state=done]:bg-emerald-50">
                        <span class="block text-[11px] font-bold uppercase tracking-wider text-violet-700">Step 1</span>
                        <span class="block text-sm font-semibold text-[#141029]">Essentials</span>
                    </button>
                </li>
                <li>
                    <button type="button" data-step-indicator="1" class="w-full text-left p-3.5 rounded-2xl border border-purple-200 bg-white shadow-sm transition cursor-pointer data-[state=active]:border-violet-600 data-[state=active]:ring-2 data-[state=active]:ring-violet-200 data-[state=done]:bg-emerald-50">
                        <span class="block text-[11px] font-bold uppercase tracking-wider text-fuchsia-700">Step 2</span>
                        <span class="block text-sm font-semibold text-[#141029]">Online Links</span>
                    </button>
                </li>
                <li>
                    <button type="button" data-step-indicator="2" class="w-full text-left p-3.5 rounded-2xl border border-purple-200 bg-white shadow-sm transition cursor-pointer data-[state=active]:border-violet-600 data-[state=active]:ring-2 data-[state=active]:ring-violet-200 data-[state=done]:bg-emerald-50">
                        <span class="block text-[11px] font-bold uppercase tracking-wider text-indigo-700">Step 3</span>
                        <span class="block text-sm font-semibold text-[#141029]">Docs &amp; Photos</span>
                    </button>
                </li>
            </ol>
        </nav>

        @php
            $initialStep = 0;
            if ($errors->hasAny(['existing_website_url', 'google_business_url', 'instagram_url', 'facebook_url'])) {
                $initialStep = 1;
            } elseif ($errors->hasAny(['documents', 'documents.*', 'price_lists', 'price_lists.*', 'photos', 'photos.*', 'logo'])) {
                $initialStep = 2;
            }
        @endphp

        <form action="{{ route('businesses.store') }}" method="POST" enctype="multipart/form-data" data-wizard-form data-initial-step="{{ $initialStep }}" data-loading-text="Saving & Preparing Research..." class="bg-white rounded-3xl border border-purple-200/80 shadow-xl p-6 sm:p-10 space-y-8">
            @csrf

            {{-- STEP 1: Essentials --}}
            <div data-wizard-step="0" class="space-y-6">
                <div>
                    <h2 class="font-display text-2xl font-bold text-[#141029]">Core Business Identity</h2>
                    <p class="text-sm text-[#5a5275]">Only Business Name and City are required to begin.</p>
                </div>

                <div class="grid grid-cols-1 sm:grid-cols-2 gap-5">
                    <div>
                        <label for="name" class="block text-sm font-semibold text-[#141029] mb-1.5">Business name <span class="text-rose-600" aria-hidden="true">*</span></label>
                        <input type="text" id="name" name="name" value="{{ old('name') }}" required maxlength="191" enterkeyhint="next" class="studio-input" data-error="name-error">
                        <p id="name-error" class="field-error-msg">Please enter your business name.</p>
                    </div>

                    <div>
                        <label for="city" class="block text-sm font-semibold text-[#141029] mb-1.5">City <span class="text-rose-600" aria-hidden="true">*</span></label>
                        <input type="text" id="city" name="city" value="{{ old('city') }}" required maxlength="150" enterkeyhint="next" class="studio-input" data-error="city-error">
                        <p id="city-error" class="field-error-msg">Please enter your city.</p>
                    </div>
                </div>

                <div class="grid grid-cols-1 sm:grid-cols-2 gap-5">
                    <div>
                        <label for="category" class="block text-sm font-semibold text-[#141029] mb-1.5">Business category (optional)</label>
                        <input type="text" id="category" name="category" list="category-suggestions" value="{{ old('category') }}" maxlength="120" class="studio-input">
                        <datalist id="category-suggestions">
                            <option value="Restaurant">
                            <option value="Beauty Salon & Spa">
                            <option value="Café & Bakery">
                            <option value="Clothing Boutique">
                            <option value="Consultancy & Studio">
                            <option value="Dental & Wellness Clinic">
                            <option value="Fitness Studio">
                        </datalist>
                    </div>

                    <div>
                        <label for="full_address" class="block text-sm font-semibold text-[#141029] mb-1.5">Full business address (optional)</label>
                        <input type="text" id="full_address" name="full_address" value="{{ old('full_address') }}" autocomplete="street-address" maxlength="500" class="studio-input">
                    </div>
                </div>

                <div>
                    <label for="description" class="block text-sm font-semibold text-[#141029] mb-1.5">Business description (optional)</label>
                    <textarea id="description" name="description" rows="4" maxlength="4000" class="studio-textarea" aria-describedby="desc-hint">{{ old('description') }}</textarea>
                    <p id="desc-hint" class="text-xs text-[#5a5275] mt-1">Share what makes your business special in your own words. Leave blank if you want us to check your docs/website first.</p>
                </div>

                <div class="flex justify-end pt-2">
                    <button type="button" data-wizard-next class="min-h-[48px] px-7 py-3 rounded-full bg-[#211942] text-white font-semibold hover:bg-violet-700 transition cursor-pointer">
                        Continue to Online Links →
                    </button>
                </div>
            </div>

            {{-- STEP 2: Online Links --}}
            <div data-wizard-step="1" hidden class="space-y-6">
                <div>
                    <h2 class="font-display text-2xl font-bold text-[#141029]">Existing Online Links (Optional)</h2>
                    <p class="text-sm text-[#5a5275]">We will inspect any accessible URLs and transparently report if a platform restricts automated reading.</p>
                </div>

                <div class="grid grid-cols-1 sm:grid-cols-2 gap-5">
                    <div>
                        <label for="existing_website_url" class="block text-sm font-semibold text-[#141029] mb-1.5">Existing website URL (optional)</label>
                        <input type="url" id="existing_website_url" name="existing_website_url" value="{{ old('existing_website_url') }}" data-url-normalize autocorrect="off" autocapitalize="none" spellcheck="false" class="studio-input" placeholder="https://www.example.com (leave blank if none)" data-error="web-url-error">
                        <p id="web-url-error" class="field-error-msg">Enter a valid URL starting with https:// or leave this field blank.</p>
                    </div>

                    <div>
                        <label for="google_business_url" class="block text-sm font-semibold text-[#141029] mb-1.5">Google Business Profile URL (optional)</label>
                        <input type="url" id="google_business_url" name="google_business_url" value="{{ old('google_business_url') }}" data-url-normalize autocorrect="off" autocapitalize="none" spellcheck="false" class="studio-input" placeholder="Google Maps link (leave blank if none)" data-error="gbp-url-error">
                        <p id="gbp-url-error" class="field-error-msg">Enter a valid Google Maps URL starting with https:// or leave this field blank.</p>
                    </div>

                    <div>
                        <label for="instagram_url" class="block text-sm font-semibold text-[#141029] mb-1.5">Instagram profile URL (optional)</label>
                        <input type="url" id="instagram_url" name="instagram_url" value="{{ old('instagram_url') }}" data-url-normalize autocorrect="off" autocapitalize="none" spellcheck="false" class="studio-input" placeholder="https://instagram.com/... (leave blank if none)" data-error="ig-url-error">
                        <p id="ig-url-error" class="field-error-msg">Enter a valid Instagram URL starting with https:// or leave blank.</p>
                    </div>

                    <div>
                        <label for="facebook_url" class="block text-sm font-semibold text-[#141029] mb-1.5">Facebook page URL (optional)</label>
                        <input type="url" id="facebook_url" name="facebook_url" value="{{ old('facebook_url') }}" data-url-normalize autocorrect="off" autocapitalize="none" spellcheck="false" class="studio-input" placeholder="https://facebook.com/... (leave blank if none)" data-error="fb-url-error">
                        <p id="fb-url-error" class="field-error-msg">Enter a valid Facebook URL starting with https:// or leave blank.</p>
                    </div>
                </div>

                <div class="flex items-center justify-between pt-2">
                    <button type="button" data-wizard-prev class="min-h-[48px] px-6 py-3 rounded-full border border-purple-200 text-[#141029] font-semibold hover:bg-purple-50 transition cursor-pointer">
                        ← Back
                    </button>
                    <button type="button" data-wizard-next class="min-h-[48px] px-7 py-3 rounded-full bg-[#211942] text-white font-semibold hover:bg-violet-700 transition cursor-pointer">
                        Continue to Documents &amp; Photos →
                    </button>
                </div>
            </div>

            {{-- STEP 3: File Uploads --}}
            <div data-wizard-step="2" hidden class="space-y-6">
                <div>
                    <h2 class="font-display text-2xl font-bold text-[#141029]">Documents, Price Lists &amp; Photos (Optional)</h2>
                    <p class="text-sm text-[#5a5275]">Uploaded documents remain stored privately. Only photos and logos you include on your website become visible when published.</p>
                </div>

                <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                    <div class="p-5 rounded-2xl border-2 border-dashed border-purple-200 bg-[#fcf9f3]">
                        <label for="documents" class="block text-sm font-bold text-[#141029] mb-1">PDF Documents &amp; Brochures</label>
                        <p class="text-xs text-[#5a5275] mb-3">PDF, TXT, or CSV up to 10MB each.</p>
                        <input type="file" id="documents" name="documents[]" multiple accept=".pdf,.txt,.csv" data-file-preview-input="preview-docs" class="block w-full text-sm text-slate-700 file:mr-3 file:py-2 file:px-4 file:rounded-full file:border-0 file:text-xs file:font-semibold file:bg-violet-100 file:text-violet-800 hover:file:bg-violet-200 cursor-pointer">
                        <div id="preview-docs" class="mt-3 space-y-2"></div>
                    </div>

                    <div class="p-5 rounded-2xl border-2 border-dashed border-pink-200 bg-[#fcf9f3]">
                        <label for="price_lists" class="block text-sm font-bold text-[#141029] mb-1">Price Lists / Menus / Catalogues</label>
                        <p class="text-xs text-[#5a5275] mb-3">PDF, CSV, TXT, JPG, PNG, or WEBP up to 10MB.</p>
                        <input type="file" id="price_lists" name="price_lists[]" multiple accept=".pdf,.txt,.csv,.jpg,.jpeg,.png,.webp" data-file-preview-input="preview-prices" class="block w-full text-sm text-slate-700 file:mr-3 file:py-2 file:px-4 file:rounded-full file:border-0 file:text-xs file:font-semibold file:bg-pink-100 file:text-pink-800 hover:file:bg-pink-200 cursor-pointer">
                        <div id="preview-prices" class="mt-3 space-y-2"></div>
                    </div>

                    <div class="p-5 rounded-2xl border-2 border-dashed border-purple-200 bg-[#fcf9f3]">
                        <label for="photos" class="block text-sm font-bold text-[#141029] mb-1">Business &amp; Product Photos</label>
                        <p class="text-xs text-[#5a5275] mb-3">JPG, PNG, or WEBP images up to 10MB each.</p>
                        <input type="file" id="photos" name="photos[]" multiple accept=".jpg,.jpeg,.png,.webp" data-file-preview-input="preview-photos" class="block w-full text-sm text-slate-700 file:mr-3 file:py-2 file:px-4 file:rounded-full file:border-0 file:text-xs file:font-semibold file:bg-indigo-100 file:text-indigo-800 hover:file:bg-indigo-200 cursor-pointer">
                        <div id="preview-photos" class="mt-3 space-y-2"></div>
                    </div>

                    <div class="p-5 rounded-2xl border-2 border-dashed border-purple-200 bg-[#fcf9f3]">
                        <label for="logo" class="block text-sm font-bold text-[#141029] mb-1">Business Logo</label>
                        <p class="text-xs text-[#5a5275] mb-3">Single JPG, PNG, or WEBP up to 5MB.</p>
                        <input type="file" id="logo" name="logo" accept=".jpg,.jpeg,.png,.webp" data-file-preview-input="preview-logo" class="block w-full text-sm text-slate-700 file:mr-3 file:py-2 file:px-4 file:rounded-full file:border-0 file:text-xs file:font-semibold file:bg-violet-100 file:text-violet-800 hover:file:bg-violet-200 cursor-pointer">
                        <div id="preview-logo" class="mt-3 space-y-2"></div>
                    </div>
                </div>

                <div class="flex flex-wrap items-center justify-between gap-4 pt-4 border-t border-purple-100">
                    <button type="button" data-wizard-prev class="min-h-[48px] px-6 py-3 rounded-full border border-purple-200 text-[#141029] font-semibold hover:bg-purple-50 transition cursor-pointer">
                        ← Back
                    </button>

                    <button type="submit" class="min-h-[48px] px-8 py-3.5 rounded-full bg-gradient-to-r from-violet-700 via-fuchsia-600 to-pink-600 text-white font-semibold shadow-lg hover:opacity-95 transition cursor-pointer">
                        Generate My Website
                    </button>
                </div>
            </div>
        </form>
    </div>
</div>
@endsection
