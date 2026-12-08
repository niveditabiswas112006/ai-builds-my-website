@extends('layouts.studio')

@section('title', 'AI Builds My Website — Your Business Deserves a Website That Feels Like You')

@section('content')
    @include('components.scroll-bird')

    {{-- HERO SECTION --}}
    <section data-bird-section="hero" class="studio-hero-bg text-white overflow-hidden relative">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-16 sm:py-24 relative z-10">
            <div class="grid grid-cols-1 lg:grid-cols-12 gap-12 items-center">
                <div class="lg:col-span-6 space-y-6">
                    <div class="inline-flex items-center px-3.5 py-1.5 rounded-full bg-white/10 border border-white/15 backdrop-blur-sm text-xs font-semibold tracking-wide text-pink-200">
                        <span data-bird-perch="hero">Fact-Verified Business Website Studio</span>
                    </div>

                    <h1 class="font-display font-bold tracking-tight text-white leading-[1.08]" style="font-size: clamp(2.2rem, 1.3rem + 3vw, 3.75rem);">
                        Your Business Deserves a Website That Feels Like You.
                    </h1>

                    <p class="text-base sm:text-lg text-purple-100/90 max-w-xl leading-relaxed">
                        Share your business details, documents, photos, and existing links. We'll help you turn your business information into a beautiful website you can edit and publish.
                    </p>

                    <div class="flex flex-wrap items-center gap-4 pt-2">
                        @auth
                            <a href="{{ route('businesses.create') }}" class="inline-flex items-center justify-center min-h-[48px] px-7 py-3.5 rounded-full bg-gradient-to-r from-violet-500 via-fuchsia-500 to-pink-500 text-white font-semibold shadow-lg shadow-violet-950/50 hover:scale-[1.02] transition">
                                Build My Website
                            </a>
                        @else
                            <a href="{{ route('register') }}" class="inline-flex items-center justify-center min-h-[48px] px-7 py-3.5 rounded-full bg-gradient-to-r from-violet-500 via-fuchsia-500 to-pink-500 text-white font-semibold shadow-lg shadow-violet-950/50 hover:scale-[1.02] transition">
                                Build My Website
                            </a>
                        @endauth

                        <a href="#how-it-works" class="inline-flex items-center justify-center min-h-[48px] px-6 py-3.5 rounded-full border border-purple-300/40 text-purple-100 font-semibold hover:bg-white/10 transition">
                            See How It Works
                        </a>
                    </div>

                    <div class="pt-4 flex flex-wrap gap-3 text-xs text-purple-200/90">
                        <span class="px-3 py-1.5 rounded-xl bg-white/5 border border-white/10">No coding required</span>
                        <span class="px-3 py-1.5 rounded-xl bg-white/5 border border-white/10">Never invents phone numbers or prices</span>
                        <span class="px-3 py-1.5 rounded-xl bg-white/5 border border-white/10">Clean, unbranded public URL</span>
                    </div>
                </div>

                <div class="lg:col-span-6">
                    @include('components.hero-atelier-svg')
                </div>
            </div>
        </div>
    </section>

    {{-- THREE-STEP VISUAL WORKFLOW --}}
    <section id="how-it-works" data-bird-section="how-it-works" class="studio-cream-aurora py-20">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
            <div class="max-w-2xl mb-14">
                <p class="text-xs font-bold uppercase tracking-widest text-violet-700 mb-2 inline-flex items-center gap-2">
                    <span data-bird-perch="how-it-works">How It Works</span>
                </p>
                <h2 class="font-display font-bold text-[#141029]" style="font-size: clamp(1.75rem, 1.2rem + 1.8vw, 2.75rem);">
                    Three thoughtful steps from raw documents to a live site.
                </h2>
            </div>

            <div class="grid grid-cols-1 md:grid-cols-3 gap-7">
                <article class="rounded-3xl bg-white p-8 border border-purple-200/70 shadow-sm hover:shadow-md transition relative overflow-hidden">
                    <span class="inline-flex items-center justify-center w-11 h-11 rounded-2xl bg-violet-100 text-violet-800 font-display font-bold text-lg mb-5">01</span>
                    <h3 class="font-display text-xl font-bold text-[#141029] mb-2">Share your business information</h3>
                    <p class="text-sm text-[#5a5275] leading-relaxed">
                        Enter your business name, city, links, PDF menus, price lists, product catalogues, photos, and logo—even partial information works.
                    </p>
                </article>

                <article class="rounded-3xl bg-white p-8 border border-pink-200/80 shadow-sm hover:shadow-md transition relative overflow-hidden">
                    <span class="inline-flex items-center justify-center w-11 h-11 rounded-2xl bg-pink-100 text-pink-800 font-display font-bold text-lg mb-5">02</span>
                    <h3 class="font-display text-xl font-bold text-[#141029] mb-2">Review your business details</h3>
                    <p class="text-sm text-[#5a5275] leading-relaxed">
                        See every extracted detail alongside its exact source. Resolve conflicting phone numbers or missing addresses before anything is written.
                    </p>
                </article>

                <article class="rounded-3xl bg-white p-8 border border-purple-200/70 shadow-sm hover:shadow-md transition relative overflow-hidden">
                    <span class="inline-flex items-center justify-center w-11 h-11 rounded-2xl bg-indigo-100 text-indigo-800 font-display font-bold text-lg mb-5">03</span>
                    <h3 class="font-display text-xl font-bold text-[#141029] mb-2">Create, edit and publish your website</h3>
                    <p class="text-sm text-[#5a5275] leading-relaxed">
                        Edit any section, regenerate individual blocks with Gemini, preview on mobile and desktop, and publish to your clean public URL.
                    </p>
                </article>
            </div>
        </div>
    </section>

    {{-- CREATIVE WEBSITE PREVIEW MOCKUPS --}}
    <section id="aesthetics" data-bird-section="aesthetics" class="py-20 bg-white border-y border-purple-100">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
            <div class="flex flex-col md:flex-row md:items-end justify-between gap-6 mb-12">
                <div class="max-w-2xl">
                    <p class="text-xs font-bold uppercase tracking-widest text-fuchsia-700 mb-2 inline-flex items-center">
                        <span data-bird-perch="aesthetics">Tailored Website Aesthetics</span>
                    </p>
                    <h2 class="font-display font-bold text-[#141029]" style="font-size: clamp(1.75rem, 1.2rem + 1.8vw, 2.65rem);">
                        Every business gets its own visual identity.
                    </h2>
                </div>
                <p class="text-sm text-[#5a5275] max-w-md">
                    Illustrative layout style previews—your live website is generated strictly from your own verified facts and photos.
                </p>
            </div>

            <div class="grid grid-cols-1 lg:grid-cols-2 gap-8">
                {{-- Culinary Editorial Preview Card --}}
                <div class="rounded-3xl p-6 bg-[#f7f1e8] border border-amber-200/70 shadow-sm">
                    <div class="rounded-2xl bg-[#fffdf9] border border-amber-900/10 p-6">
                        <div class="flex items-center justify-between text-xs font-semibold text-[#b85d3b] mb-4">
                            <span>CULINARY &amp; HOSPITALITY STYLE</span>
                            <span class="font-mono text-[11px] text-slate-500">Playfair + Jakarta</span>
                        </div>
                        <div class="grid grid-cols-1 sm:grid-cols-12 gap-5 items-center">
                            <div class="sm:col-span-7 space-y-2.5">
                                <span class="inline-block px-2.5 py-0.5 rounded-full bg-amber-100 text-amber-900 text-[11px] font-bold">MENU &amp; RESERVATIONS</span>
                                <h3 class="font-display text-2xl font-bold text-[#2a1d1b]">Warm Espresso &amp; Saffron</h3>
                                <p class="text-xs text-slate-600">Conditional Menu section, verified pricing from your uploaded PDF, and food photography gallery.</p>
                                <span class="inline-block px-4 py-2 rounded-full bg-[#2a1d1b] text-white text-xs font-semibold">Explore Menu</span>
                            </div>
                            <div class="sm:col-span-5 h-32 rounded-2xl bg-gradient-to-br from-amber-200/70 via-orange-100 to-rose-100 flex items-center justify-center border border-amber-300/40">
                                <svg class="w-14 h-14 text-[#b85d3b]" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M3 10h18M5 10v7a4 4 0 004 4h6a4 4 0 004-4v-7M8 6V4m4 2V3m4 3V4"/>
                                </svg>
                            </div>
                        </div>
                    </div>
                </div>

                {{-- Luxe Beauty Atelier Preview Card --}}
                <div class="rounded-3xl p-6 bg-[#f9f0f4] border border-pink-200/70 shadow-sm">
                    <div class="rounded-2xl bg-[#fffafc] border border-purple-900/10 p-6">
                        <div class="flex items-center justify-between text-xs font-semibold text-[#b9648b] mb-4">
                            <span>SALON &amp; WELLNESS STYLE</span>
                            <span class="font-mono text-[11px] text-slate-500">Cormorant + Jakarta</span>
                        </div>
                        <div class="grid grid-cols-1 sm:grid-cols-12 gap-5 items-center">
                            <div class="sm:col-span-7 space-y-2.5">
                                <span class="inline-block px-2.5 py-0.5 rounded-full bg-pink-100 text-pink-900 text-[11px] font-bold">SERVICES &amp; GALLERY</span>
                                <h3 class="font-display text-2xl font-bold text-[#331e3e]">Velvet Plum &amp; Rose Cream</h3>
                                <p class="text-xs text-slate-600">Service menu cards with confirmed treatment pricing, studio hours, and direct booking contact details.</p>
                                <span class="inline-block px-4 py-2 rounded-full bg-[#331e3e] text-white text-xs font-semibold">View Services</span>
                            </div>
                            <div class="sm:col-span-5 h-32 rounded-2xl bg-gradient-to-br from-pink-200/70 via-fuchsia-100 to-purple-100 flex items-center justify-center border border-pink-300/40">
                                <svg class="w-14 h-14 text-[#b9648b]" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M12 3l2.4 5.2L20 9.3l-4 4 .9 5.7-4.9-2.7L7.1 19l.9-5.7-4-4 5.6-1.1L12 3z"/>
                                </svg>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </section>

    {{-- FEATURES & SUPPORTED BUSINESS TYPES --}}
    <section id="supported-businesses" class="studio-cream-aurora py-20">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 space-y-16">
            <div data-bird-section="trust">
                <p class="text-xs font-bold uppercase tracking-widest text-violet-700 mb-2 inline-flex items-center">
                    <span data-bird-perch="trust">Built for Real Owners</span>
                </p>
                <h2 class="font-display font-bold text-[#141029] mb-8" style="font-size: clamp(1.75rem, 1.2rem + 1.8vw, 2.65rem);">
                    Designed to earn trust, never guess facts.
                </h2>

                <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-4 gap-6">
                    <div class="p-6 rounded-3xl bg-white border border-purple-200/60">
                        <h3 class="font-display font-bold text-lg text-[#141029] mb-2">PDF &amp; Price List Extraction</h3>
                        <p class="text-sm text-[#5a5275]">Parses uploaded menus, brochures, and price sheets and traces every item back to its file.</p>
                    </div>
                    <div class="p-6 rounded-3xl bg-white border border-purple-200/60">
                        <h3 class="font-display font-bold text-lg text-[#141029] mb-2">Conflict &amp; Gap Resolution</h3>
                        <p class="text-sm text-[#5a5275]">Flags conflicting phone numbers, missing addresses, or blocked social pages for you to confirm.</p>
                    </div>
                    <div class="p-6 rounded-3xl bg-white border border-purple-200/60">
                        <h3 class="font-display font-bold text-lg text-[#141029] mb-2">Section-Level Editor</h3>
                        <p class="text-sm text-[#5a5275]">Edit copy, upload gallery photos, regenerate a single section with Gemini, or restore earlier versions.</p>
                    </div>
                    <div class="p-6 rounded-3xl bg-white border border-purple-200/60">
                        <h3 class="font-display font-bold text-lg text-[#141029] mb-2">Zero-Watermark Publishing</h3>
                        <p class="text-sm text-[#5a5275]">Your public URL displays a clean, responsive website with zero "AI Generated" watermarks.</p>
                    </div>
                </div>
            </div>

            <div class="rounded-3xl bg-[#211942] text-white p-8 sm:p-12">
                <div class="max-w-2xl mb-8">
                    <p class="text-xs font-bold uppercase tracking-widest text-pink-300 mb-2">Supported Business Types</p>
                    <h2 class="font-display font-bold text-2xl sm:text-3xl text-white">Conditional sections tailored to what you actually offer</h2>
                </div>
                <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-5">
                    <div class="p-5 rounded-2xl bg-white/10 border border-white/10">
                        <h3 class="font-display font-bold text-lg mb-1">Restaurants &amp; Cafés</h3>
                        <p class="text-xs text-purple-200">Food gallery, verified menu &amp; prices, dining hours, and location.</p>
                    </div>
                    <div class="p-5 rounded-2xl bg-white/10 border border-white/10">
                        <h3 class="font-display font-bold text-lg mb-1">Salons &amp; Spas</h3>
                        <p class="text-xs text-purple-200">Treatment services, portfolio gallery, and appointment contact info.</p>
                    </div>
                    <div class="p-5 rounded-2xl bg-white/10 border border-white/10">
                        <h3 class="font-display font-bold text-lg mb-1">Clothing &amp; Retail</h3>
                        <p class="text-xs text-purple-200">Product categories, lookbook photos, and storefront details.</p>
                    </div>
                    <div class="p-5 rounded-2xl bg-white/10 border border-white/10">
                        <h3 class="font-display font-bold text-lg mb-1">Consultancies &amp; Studios</h3>
                        <p class="text-xs text-purple-200">Service descriptions, mission narrative, and client inquiry details.</p>
                    </div>
                </div>
            </div>
        </div>
    </section>

    {{-- FAQ SECTION --}}
    <section id="faq" data-bird-section="faq" class="py-20 bg-white">
        <div class="max-w-4xl mx-auto px-4 sm:px-6 lg:px-8">
            <div class="text-center mb-10">
                <h2 class="font-display font-bold text-[#141029] inline-block" style="font-size: clamp(1.75rem, 1.2rem + 1.5vw, 2.5rem);">
                    <span data-bird-perch="faq">Frequently Asked Questions</span>
                </h2>
            </div>

            <div class="space-y-4">
                <details class="group rounded-2xl border border-purple-200/80 bg-[#fcf9f3] p-6" open>
                    <summary class="font-display font-bold text-lg text-[#141029] cursor-pointer list-none flex items-center justify-between gap-4">
                        <span>What if I only have my business name and city right now?</span>
                        <span class="text-violet-700 font-sans text-xl group-open:rotate-45 transition-transform">+</span>
                    </summary>
                    <p class="mt-3 text-sm text-[#5a5275]">
                        That is completely fine. You can start with just your business name and city. The clarification step will ask you for any missing contact details or photos rather than guessing them.
                    </p>
                </details>

                <details class="group rounded-2xl border border-purple-200/80 bg-[#fcf9f3] p-6">
                    <summary class="font-display font-bold text-lg text-[#141029] cursor-pointer list-none flex items-center justify-between gap-4">
                        <span>What happens if Instagram or Facebook blocks automated reading?</span>
                        <span class="text-violet-700 font-sans text-xl group-open:rotate-45 transition-transform">+</span>
                    </summary>
                    <p class="mt-3 text-sm text-[#5a5275]">
                        We honestly mark the social link as restricted/unavailable and invite you to upload screenshots, price lists, or enter details manually—never fabricating social media content.
                    </p>
                </details>

                <details class="group rounded-2xl border border-purple-200/80 bg-[#fcf9f3] p-6">
                    <summary class="font-display font-bold text-lg text-[#141029] cursor-pointer list-none flex items-center justify-between gap-4">
                        <span>Will my published website show "AI Generated" badges?</span>
                        <span class="text-violet-700 font-sans text-xl group-open:rotate-45 transition-transform">+</span>
                    </summary>
                    <p class="mt-3 text-sm text-[#5a5275]">
                        Never. Every generated website is scrubbed of AI branding and published under your business name as a clean, professional website.
                    </p>
                </details>
            </div>
        </div>
    </section>
@endsection
