@if ($isEmbed)
    @include('components.public-site-renderer', ['siteData' => $siteData])
@else
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Preview — {{ $website->site_title }}</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Fraunces:opsz,wght@9..144,700&family=Plus+Jakarta+Sans:wght@500;600;700&display=swap" rel="stylesheet">
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="bg-[#141029] min-h-screen flex flex-col">
    <header class="bg-[#211942] border-b border-white/10 text-white px-4 sm:px-6 py-3.5 flex flex-wrap items-center justify-between gap-4">
        <div class="flex items-center gap-3">
            <a href="{{ route('websites.edit', $website) }}" class="px-4 py-2 rounded-full bg-white/10 text-sm font-semibold hover:bg-white/20 transition">
                ← Back to Editor
            </a>
            <span class="font-display font-bold text-lg">{{ $website->site_title }}</span>
        </div>

        <div class="flex items-center gap-2 bg-white/10 p-1 rounded-full" role="group" aria-label="Device viewport preview">
            <button type="button" data-viewport-width="100%" data-active="true" class="px-4 py-1.5 rounded-full text-xs font-bold bg-violet-600 text-white cursor-pointer">
                Desktop
            </button>
            <button type="button" data-viewport-width="768px" data-active="false" class="px-4 py-1.5 rounded-full text-xs font-bold bg-white text-slate-700 cursor-pointer">
                Tablet
            </button>
            <button type="button" data-viewport-width="390px" data-active="false" class="px-4 py-1.5 rounded-full text-xs font-bold bg-white text-slate-700 cursor-pointer">
                Mobile
            </button>
        </div>

        <form action="{{ route('websites.publish', $website) }}" method="POST">
            @csrf
            <button type="submit" class="min-h-[42px] px-6 py-2 rounded-full bg-gradient-to-r from-violet-500 via-fuchsia-500 to-pink-500 text-white text-sm font-bold shadow-lg hover:opacity-95 transition cursor-pointer">
                Publish My Website
            </button>
        </form>
    </header>

    <main class="flex-1 p-4 sm:p-6 flex justify-center">
        <iframe
            id="preview-iframe"
            src="{{ route('websites.preview', ['website' => $website, 'embed' => 1]) }}"
            title="Responsive preview of {{ $website->site_title }}"
            class="w-full h-[calc(100vh-120px)] rounded-3xl shadow-2xl border-4 border-white/15 bg-white transition-all duration-300"
            style="max-width: 100%;"
        ></iframe>
    </main>
</body>
</html>
@endif
