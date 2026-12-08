@php
    $theme = $siteData['theme_config'] ?? [];
    $primary = $theme['primary_color'] ?? '#2d1b4e';
    $secondary = $theme['secondary_color'] ?? '#f6efe7';
    $accent = $theme['accent_color'] ?? '#c86d51';
    $surface = $theme['surface_color'] ?? '#fffdf9';
    $text = $theme['text_color'] ?? '#1f1b24';
    $headingFont = $theme['heading_font'] ?? 'Playfair Display';
    $bodyFont = $theme['body_font'] ?? 'Plus Jakarta Sans';

    $sections = collect($siteData['sections'] ?? [])->keyBy('section_key');
    $home = $sections->get('home')['content'] ?? [];
    $about = $sections->get('about')['content'] ?? [];
    $servicesSec = $sections->get('services');
    $productsSec = $sections->get('products');
    $gallerySec = $sections->get('gallery');
    $whySec = $sections->get('why_choose_us');
    $contactSec = $sections->get('contact');
    $footerSec = $sections->get('footer');
@endphp

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>{{ $siteData['site_title'] ?? $siteData['business_name'] }}</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Cormorant+Garamond:wght@600;700&family=DM+Sans:wght@400;500;700&family=Playfair+Display:wght@600;700&family=Plus+Jakarta+Sans:wght@400;500;600;700&family=Sora:wght@600;700&display=swap" rel="stylesheet">
    @vite(['resources/css/site-renderer.css', 'resources/js/app.js'])
    <style>
        :root {
            --site-primary: {{ $primary }};
            --site-secondary: {{ $secondary }};
            --site-accent: {{ $accent }};
            --site-surface: {{ $surface }};
            --site-text: {{ $text }};
            --site-heading-font: '{{ $headingFont }}', Georgia, serif;
            --site-body-font: '{{ $bodyFont }}', system-ui, sans-serif;
        }
    </style>
</head>
<body class="public-site-body">
    {{-- Navigation --}}
    <nav class="navbar navbar-expand-lg sticky-top site-navbar py-3">
        <div class="container">
            <a class="navbar-brand d-flex align-items-center gap-2 fw-bold site-heading" href="#home" style="color: var(--site-primary);">
                @if (!empty($siteData['logo_url']))
                    <img src="{{ $siteData['logo_url'] }}" alt="{{ $siteData['site_title'] }} logo" style="height: 36px; width: auto; border-radius: 8px; object-fit: contain;">
                @endif
                <span>{{ $siteData['site_title'] ?? $siteData['business_name'] }}</span>
            </a>

            <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#siteNavbar" aria-controls="siteNavbar" aria-expanded="false" aria-label="Toggle navigation">
                <span class="navbar-toggler-icon"></span>
            </button>

            <div class="collapse navbar-collapse" id="siteNavbar">
                <ul class="navbar-nav ms-auto align-items-lg-center gap-lg-3">
                    <li class="nav-item"><a class="nav-link fw-medium" href="#home">Home</a></li>
                    @if ($about !== [])
                        <li class="nav-item"><a class="nav-link fw-medium" href="#about">About</a></li>
                    @endif
                    @if (($servicesSec['is_enabled'] ?? false) && !empty($servicesSec['content']['items']))
                        <li class="nav-item"><a class="nav-link fw-medium" href="#services">{{ $servicesSec['title'] ?? 'Services' }}</a></li>
                    @endif
                    @if (($productsSec['is_enabled'] ?? false) && !empty($productsSec['content']['items']))
                        <li class="nav-item"><a class="nav-link fw-medium" href="#products">{{ $productsSec['title'] ?? 'Menu' }}</a></li>
                    @endif
                    @if (($gallerySec['is_enabled'] ?? false) && !empty($gallerySec['content']['images']))
                        <li class="nav-item"><a class="nav-link fw-medium" href="#gallery">Gallery</a></li>
                    @endif
                    <li class="nav-item"><a class="btn btn-site-primary btn-sm px-4 py-2" href="#contact">Contact</a></li>
                </ul>
            </div>
        </div>
    </nav>

    {{-- Home Hero --}}
    @if (($sections->get('home')['is_enabled'] ?? true))
        <section id="home" class="site-hero py-5 py-lg-6">
            <div class="container py-4 py-lg-5">
                <div class="row align-items-center g-5">
                    <div class="{{ !empty($home['hero_image_url']) ? 'col-lg-6' : 'col-lg-9' }}">
                        @if (!empty($siteData['category']) || !empty($siteData['city']))
                            <span class="site-accent-pill mb-3">
                                {{ trim(($siteData['category'] ?? '').(!empty($siteData['city']) ? ' · '.$siteData['city'] : ''), ' ·') }}
                            </span>
                        @endif
                        <h1 class="display-4 fw-bold site-heading mb-3" style="color: var(--site-primary);">
                            {{ $home['headline'] ?? $siteData['site_title'] }}
                        </h1>
                        @if (!empty($home['subheadline']))
                            <p class="lead mb-4 opacity-75" style="max-width: 58ch;">
                                {{ $home['subheadline'] }}
                            </p>
                        @endif
                        <div class="d-flex flex-wrap gap-3">
                            <a href="#contact" class="btn btn-site-primary">
                                {{ $home['cta_text'] ?? 'Get in Touch' }}
                            </a>
                            @if (!empty($home['secondary_cta_text']))
                                <a href="#about" class="btn btn-site-outline">
                                    {{ $home['secondary_cta_text'] }}
                                </a>
                            @endif
                        </div>
                    </div>

                    @if (!empty($home['hero_image_url']))
                        <div class="col-lg-6">
                            <div class="rounded-4 overflow-hidden shadow-lg border" style="border-color: color-mix(in srgb, var(--site-primary) 15%, transparent);">
                                <img src="{{ $home['hero_image_url'] }}" alt="{{ $siteData['site_title'] }}" class="img-fluid w-100" style="max-height: 440px; object-fit: cover;">
                            </div>
                        </div>
                    @endif
                </div>
            </div>
        </section>
    @endif

    {{-- About Us --}}
    @if (($sections->get('about')['is_enabled'] ?? true) && !empty($about))
        <section id="about" class="py-5">
            <div class="container py-4">
                <div class="row g-5 align-items-start">
                    <div class="col-lg-7">
                        <span class="site-accent-pill mb-2">About Us</span>
                        <h2 class="h1 fw-bold site-heading mb-3" style="color: var(--site-primary);">
                            {{ $about['heading'] ?? 'Our Story' }}
                        </h2>
                        @if (!empty($about['description']))
                            <p class="fs-5 opacity-85 mb-3" style="max-width: 62ch;">{{ $about['description'] }}</p>
                        @endif
                        @if (!empty($about['mission']))
                            <p class="text-muted mb-0" style="max-width: 62ch;">{{ $about['mission'] }}</p>
                        @endif
                    </div>

                    @if (!empty($about['highlights']))
                        <div class="col-lg-5">
                            <div class="site-card p-4">
                                <h3 class="h5 fw-bold site-heading mb-3" style="color: var(--site-primary);">At a Glance</h3>
                                <ul class="list-unstyled mb-0 d-grid gap-2">
                                    @foreach ((array) $about['highlights'] as $highlight)
                                        <li class="d-flex align-items-start gap-2">
                                            <span style="color: var(--site-accent);" aria-hidden="true">✦</span>
                                            <span>{{ $highlight }}</span>
                                        </li>
                                    @endforeach
                                </ul>
                            </div>
                        </div>
                    @endif
                </div>
            </div>
        </section>
    @endif

    {{-- Services --}}
    @if (($servicesSec['is_enabled'] ?? false) && !empty($servicesSec['content']['items']))
        <section id="services" class="site-section-alt py-5">
            <div class="container py-4">
                <div class="mb-4">
                    <span class="site-accent-pill mb-2">Services</span>
                    <h2 class="h1 fw-bold site-heading" style="color: var(--site-primary);">
                        {{ $servicesSec['content']['heading'] ?? 'Our Services' }}
                    </h2>
                    @if (!empty($servicesSec['content']['intro']))
                        <p class="text-muted mb-0" style="max-width: 60ch;">{{ $servicesSec['content']['intro'] }}</p>
                    @endif
                </div>

                <div class="row g-4">
                    @foreach ($servicesSec['content']['items'] as $item)
                        <div class="col-md-6 col-lg-4">
                            <div class="site-card p-4 h-100 d-flex flex-column justify-content-between">
                                <div>
                                    <div class="d-flex justify-content-between align-items-start gap-2 mb-2">
                                        <h3 class="h5 fw-bold site-heading mb-0" style="color: var(--site-primary);">{{ $item['name'] ?? '' }}</h3>
                                        @if (!empty($item['price']))
                                            <span class="badge rounded-pill px-3 py-2" style="background-color: var(--site-secondary); color: var(--site-primary);">{{ $item['price'] }}</span>
                                        @endif
                                    </div>
                                    @if (!empty($item['description']))
                                        <p class="small text-muted mb-0">{{ $item['description'] }}</p>
                                    @endif
                                </div>
                            </div>
                        </div>
                    @endforeach
                </div>
            </div>
        </section>
    @endif

    {{-- Products / Menu --}}
    @if (($productsSec['is_enabled'] ?? false) && !empty($productsSec['content']['items']))
        <section id="products" class="py-5">
            <div class="container py-4">
                <div class="mb-4">
                    <span class="site-accent-pill mb-2">Offerings</span>
                    <h2 class="h1 fw-bold site-heading" style="color: var(--site-primary);">
                        {{ $productsSec['content']['heading'] ?? 'Featured Offerings' }}
                    </h2>
                    @if (!empty($productsSec['content']['intro']))
                        <p class="text-muted mb-0" style="max-width: 60ch;">{{ $productsSec['content']['intro'] }}</p>
                    @endif
                </div>

                <div class="row g-4">
                    @foreach ($productsSec['content']['items'] as $item)
                        <div class="col-md-6 col-lg-4">
                            <div class="site-card p-4 h-100">
                                <div class="d-flex justify-content-between align-items-start gap-2 mb-2">
                                    <h3 class="h5 fw-bold site-heading mb-0" style="color: var(--site-primary);">{{ $item['name'] ?? '' }}</h3>
                                    @if (!empty($item['price']))
                                        <span class="fw-bold" style="color: var(--site-accent);">{{ $item['price'] }}</span>
                                    @endif
                                </div>
                                @if (!empty($item['description']))
                                    <p class="small text-muted mb-0">{{ $item['description'] }}</p>
                                @endif
                            </div>
                        </div>
                    @endforeach
                </div>
            </div>
        </section>
    @endif

    {{-- Gallery (only real uploaded photos) --}}
    @if (($gallerySec['is_enabled'] ?? false) && !empty($gallerySec['content']['images']))
        <section id="gallery" class="site-section-alt py-5">
            <div class="container py-4">
                <div class="mb-4">
                    <span class="site-accent-pill mb-2">Gallery</span>
                    <h2 class="h1 fw-bold site-heading" style="color: var(--site-primary);">
                        {{ $gallerySec['content']['heading'] ?? 'Photo Gallery' }}
                    </h2>
                    @if (!empty($gallerySec['content']['intro']))
                        <p class="text-muted mb-0">{{ $gallerySec['content']['intro'] }}</p>
                    @endif
                </div>

                <div class="row g-4">
                    @foreach ($gallerySec['content']['images'] as $image)
                        @if (!empty($image['url']))
                            <div class="col-sm-6 col-lg-4">
                                <figure class="site-card overflow-hidden m-0 h-100">
                                    <img src="{{ $image['url'] }}" alt="{{ $image['caption'] ?? $siteData['business_name'] }}" class="img-fluid w-100" style="height: 240px; object-fit: cover;">
                                    @if (!empty($image['caption']))
                                        <figcaption class="p-3 small text-muted">{{ $image['caption'] }}</figcaption>
                                    @endif
                                </figure>
                            </div>
                        @endif
                    @endforeach
                </div>
            </div>
        </section>
    @endif

    {{-- Why Choose Us --}}
    @if (($whySec['is_enabled'] ?? false) && !empty($whySec['content']['reasons']))
        <section id="why-choose-us" class="py-5">
            <div class="container py-4">
                <div class="mb-4">
                    <span class="site-accent-pill mb-2">Our Approach</span>
                    <h2 class="h1 fw-bold site-heading" style="color: var(--site-primary);">
                        {{ $whySec['content']['heading'] ?? 'Why Choose Us' }}
                    </h2>
                </div>
                <div class="row g-4">
                    @foreach ($whySec['content']['reasons'] as $reason)
                        <div class="col-md-4">
                            <div class="site-card p-4 h-100">
                                <h3 class="h5 fw-bold site-heading mb-2" style="color: var(--site-primary);">{{ $reason['title'] ?? '' }}</h3>
                                @if (!empty($reason['detail']))
                                    <p class="small text-muted mb-0">{{ $reason['detail'] }}</p>
                                @endif
                            </div>
                        </div>
                    @endforeach
                </div>
            </div>
        </section>
    @endif

    {{-- Contact Us --}}
    @if (($contactSec['is_enabled'] ?? true))
        @php $c = $contactSec['content'] ?? []; @endphp
        <section id="contact" class="site-section-alt py-5">
            <div class="container py-4">
                <div class="site-card p-4 p-lg-5">
                    <div class="row g-4 align-items-center">
                        <div class="col-lg-5">
                            <span class="site-accent-pill mb-2">Contact</span>
                            <h2 class="h1 fw-bold site-heading mb-2" style="color: var(--site-primary);">
                                {{ $c['heading'] ?? 'Visit & Connect' }}
                            </h2>
                            <p class="text-muted mb-0">
                                {{ $siteData['business_name'] }} · {{ $siteData['city'] }}
                            </p>
                        </div>

                        <div class="col-lg-7">
                            <div class="row g-3">
                                @if (!empty($c['phone']))
                                    <div class="col-sm-6">
                                        <div class="p-3 rounded-3 border bg-white">
                                            <div class="small text-uppercase fw-bold text-muted">Phone</div>
                                            <a href="tel:{{ $c['phone'] }}" class="fw-semibold text-decoration-none" style="color: var(--site-primary);">{{ $c['phone'] }}</a>
                                        </div>
                                    </div>
                                @endif

                                @if (!empty($c['email']))
                                    <div class="col-sm-6">
                                        <div class="p-3 rounded-3 border bg-white">
                                            <div class="small text-uppercase fw-bold text-muted">Email</div>
                                            <a href="mailto:{{ $c['email'] }}" class="fw-semibold text-decoration-none" style="color: var(--site-primary);">{{ $c['email'] }}</a>
                                        </div>
                                    </div>
                                @endif

                                @if (!empty($c['address']))
                                    <div class="col-sm-6">
                                        <div class="p-3 rounded-3 border bg-white">
                                            <div class="small text-uppercase fw-bold text-muted">Address</div>
                                            <div class="fw-medium">{{ $c['address'] }}</div>
                                        </div>
                                    </div>
                                @endif

                                @if (!empty($c['opening_hours']))
                                    <div class="col-sm-6">
                                        <div class="p-3 rounded-3 border bg-white">
                                            <div class="small text-uppercase fw-bold text-muted">Opening Hours</div>
                                            <div class="fw-medium">{{ $c['opening_hours'] }}</div>
                                        </div>
                                    </div>
                                @endif
                            </div>

                            @if (!empty($c['social_links']))
                                <div class="d-flex flex-wrap gap-2 mt-3">
                                    @foreach ((array) $c['social_links'] as $label => $url)
                                        @if (!empty($url))
                                            <a href="{{ $url }}" target="_blank" rel="noopener noreferrer" class="btn btn-sm btn-site-outline">
                                                {{ ucfirst(str_replace('_', ' ', $label)) }}
                                            </a>
                                        @endif
                                    @endforeach
                                </div>
                            @endif
                        </div>
                    </div>
                </div>
            </div>
        </section>
    @endif

    {{-- Clean Footer (Zero AI Branding) --}}
    <footer class="site-footer py-4">
        <div class="container d-flex flex-column sm:flex-row flex-wrap justify-content-between align-items-center gap-3">
            <div>
                <strong class="site-heading">{{ $siteData['site_title'] ?? $siteData['business_name'] }}</strong>
                @if (!empty($footerSec['content']['summary']))
                    <p class="small opacity-75 mb-0">{{ $footerSec['content']['summary'] }}</p>
                @endif
            </div>
            <div class="small opacity-75">
                {{ $footerSec['content']['copyright'] ?? ('© '.date('Y').' '.($siteData['business_name'] ?? '')) }}
            </div>
        </div>
    </footer>
</body>
</html>
