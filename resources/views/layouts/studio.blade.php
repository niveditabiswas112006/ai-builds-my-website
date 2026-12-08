<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title', 'AI Builds My Website — Studio')</title>

    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Fraunces:opsz,wght@9..144,500;9..144,700&family=JetBrains+Mono:wght@400;600&family=Plus+Jakarta+Sans:wght@400;500;600;700&display=swap" rel="stylesheet">

    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="min-h-screen flex flex-col antialiased selection:bg-violet-200 selection:text-violet-950">
    <header class="sticky top-0 z-40 border-b border-purple-200/70 bg-[#fcf9f3]/90 backdrop-blur-md">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 h-16 flex items-center justify-between gap-4">
            <a href="{{ route('landing') }}" class="flex items-center text-slate-900 no-underline">
                <span class="font-display font-bold text-xl tracking-tight text-[#141029]">AI Builds My Website</span>
            </a>

            <nav aria-label="Primary navigation" class="flex items-center gap-2 sm:gap-4">
                @auth
                    @php $navBusinesses = Auth::user()->businesses()->latest()->get(['id', 'name', 'city']); @endphp
                    @if ($navBusinesses->isNotEmpty())
                        <details class="relative">
                            <summary class="list-none px-3 py-2 rounded-xl text-sm font-semibold text-slate-700 hover:text-violet-700 hover:bg-purple-100/60 transition cursor-pointer flex items-center gap-1.5">
                                <span>Switch Business ({{ $navBusinesses->count() }})</span>
                                <span aria-hidden="true" class="text-xs">▾</span>
                            </summary>
                            <div class="absolute right-0 mt-2 w-64 rounded-2xl bg-white border border-purple-200 shadow-xl p-2 z-50 space-y-1">
                                @foreach ($navBusinesses as $nb)
                                    <a href="{{ route('businesses.research', $nb) }}" class="block px-3 py-2 rounded-xl text-xs hover:bg-purple-50 text-[#141029] no-underline">
                                        <span class="font-bold block truncate">{{ $nb->name }}</span>
                                        <span class="text-slate-500">{{ $nb->city }}</span>
                                    </a>
                                @endforeach
                            </div>
                        </details>
                    @endif
                    <a href="{{ route('dashboard') }}" class="px-3 py-2 rounded-xl text-sm font-semibold text-slate-700 hover:text-violet-700 hover:bg-purple-100/60 transition">
                        My Businesses
                    </a>
                    @if (config('services.admin_report.admin_email') && strcasecmp((string) Auth::user()->email, (string) config('services.admin_report.admin_email')) === 0)
                        <a href="{{ route('admin.activity-report') }}" class="px-3 py-2 rounded-xl text-sm font-semibold text-fuchsia-700 hover:bg-pink-50 transition">
                            Activity Report
                        </a>
                    @endif
                    <a href="{{ route('businesses.create') }}" class="px-4 py-2 rounded-full text-sm font-semibold bg-[#211942] text-white hover:bg-violet-700 transition shadow-sm">
                        + New Business
                    </a>
                    <form action="{{ route('logout') }}" method="POST" class="inline">
                        @csrf
                        <button type="submit" class="px-3 py-2 rounded-xl text-sm font-medium text-slate-600 hover:text-rose-700 hover:bg-rose-50 transition cursor-pointer">
                            Sign out
                        </button>
                    </form>
                @else
                    <a href="{{ route('landing') }}#how-it-works" class="hidden sm:inline-block px-3 py-2 rounded-xl text-sm font-medium text-slate-700 hover:text-violet-700 transition">
                        See How It Works
                    </a>
                    <a href="{{ route('login') }}" class="px-3.5 py-2 rounded-xl text-sm font-semibold text-slate-700 hover:text-violet-700 hover:bg-purple-100/60 transition">
                        Sign in
                    </a>
                    <a href="{{ route('register') }}" class="px-4 py-2 rounded-full text-sm font-semibold bg-gradient-to-r from-violet-700 to-fuchsia-600 text-white hover:opacity-95 transition shadow-sm">
                        Build My Website
                    </a>
                @endauth
            </nav>
        </div>
    </header>

    @if (session('status') || session('warning') || $errors->any())
        <div class="max-w-7xl mx-auto w-full px-4 sm:px-6 lg:px-8 pt-4">
            @if (session('status'))
                <div role="status" class="rounded-2xl border border-emerald-200 bg-emerald-50 px-4 py-3 text-sm font-medium text-emerald-900 flex items-center gap-2.5">
                    <span aria-hidden="true" class="w-2.5 h-2.5 rounded-full bg-emerald-500"></span>
                    <span>{{ session('status') }}</span>
                </div>
            @endif
            @if (session('warning'))
                <div role="alert" class="mt-2 rounded-2xl border border-amber-200 bg-amber-50 px-4 py-3 text-sm font-medium text-amber-900">
                    {{ session('warning') }}
                </div>
            @endif
            @if ($errors->any())
                <div role="alert" class="mt-2 rounded-2xl border border-rose-200 bg-rose-50 px-4 py-3 text-sm text-rose-900">
                    <p class="font-semibold mb-1">Please check the following:</p>
                    <ul class="list-disc pl-5 space-y-0.5">
                        @foreach ($errors->all() as $error)
                            <li>{{ $error }}</li>
                        @endforeach
                    </ul>
                </div>
            @endif
        </div>
    @endif

    <main class="flex-1">
        @yield('content')
    </main>

    <footer class="border-t border-purple-200/70 bg-[#141029] text-purple-100 mt-16">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-10 flex flex-col sm:flex-row items-start sm:items-center justify-between gap-6">
            <div>
                <p class="font-display text-lg font-bold text-white">AI Builds My Website</p>
                <p class="text-sm text-purple-200/80 max-w-md mt-1">
                    Fact-verified website creation for business owners—grounded strictly in your documents, photos, and confirmed details.
                </p>
            </div>
            <div class="flex flex-wrap gap-5 text-sm text-purple-200/90">
                <a href="{{ route('landing') }}#how-it-works" class="hover:text-white transition">How It Works</a>
                <a href="{{ route('landing') }}#supported-businesses" class="hover:text-white transition">Business Types</a>
                <a href="{{ route('landing') }}#faq" class="hover:text-white transition">FAQ</a>
                @auth
                    <a href="{{ route('dashboard') }}" class="hover:text-white transition">Workspace</a>
                @endauth
            </div>
        </div>
    </footer>
</body>
</html>
