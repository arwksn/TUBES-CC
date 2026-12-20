<!DOCTYPE html>
<html lang="id" class="dark">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>@yield('title', config('app.name', 'CloudStream')) — Stateless Cloud Video Streaming</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <script>
        tailwind.config = {
            darkMode: 'class',
            theme: {
                extend: {
                    fontFamily: {
                        sans: ['Inter', 'ui-sans-serif', 'system-ui', '-apple-system', 'sans-serif'],
                    },
                },
            },
        };
    </script>
</head>
<body class="min-h-screen flex flex-col bg-zinc-950 text-zinc-100 antialiased selection:bg-sky-500/30 selection:text-sky-200">
    @php
        $serverName = \App\Support\ServerIdentity::name();
        $mediaDisk = \App\Support\ServerIdentity::mediaDisk();
        $cdnActive = \App\Support\ServerIdentity::isCdnActive();
        $cdnUrl = \App\Support\ServerIdentity::cdnUrl();
    @endphp

    <!-- Top Navigation -->
    <header class="sticky top-0 z-40 border-b border-zinc-800/80 bg-zinc-950/90 backdrop-blur-md">
        <div class="mx-auto max-w-7xl px-4 sm:px-6 lg:px-8">
            <div class="flex flex-wrap items-center justify-between gap-3 py-3.5">
                <!-- Brand -->
                <a href="{{ route('videos.index') }}" class="flex items-center gap-2.5 group shrink-0">
                    <span class="flex h-9 w-9 items-center justify-center rounded-xl bg-gradient-to-br from-sky-500 to-indigo-600 text-white shadow-lg shadow-sky-500/20 group-hover:scale-105 transition-transform">
                        <svg class="h-5 w-5" viewBox="0 0 24 24" fill="currentColor" aria-hidden="true">
                            <path d="M8 5.14v14l11-7-11-7z"/>
                        </svg>
                    </span>
                    <div class="leading-tight">
                        <span class="block text-lg font-bold tracking-tight text-white">Cloud<span class="text-sky-400">Stream</span></span>
                        <span class="hidden sm:block text-[11px] font-medium text-zinc-400">Stateless Video Platform</span>
                    </div>
                </a>

                <!-- Search Bar -->
                <form action="{{ route('videos.index') }}" method="GET" class="order-3 w-full sm:order-2 sm:w-auto sm:flex-1 sm:max-w-md">
                    <div class="relative flex items-center">
                        <span class="pointer-events-none absolute left-3.5 text-zinc-400">
                            <svg class="h-4 w-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true">
                                <path stroke-linecap="round" stroke-linejoin="round" d="m21 21-4.35-4.35m0 0A7.5 7.5 0 1 0 6.05 6.05a7.5 7.5 0 0 0 10.6 10.6Z"/>
                            </svg>
                        </span>
                        <input
                            type="search"
                            name="q"
                            value="{{ request('q') }}"
                            placeholder="Cari judul video..."
                            aria-label="Cari judul video"
                            class="w-full rounded-xl border border-zinc-800 bg-zinc-900/90 py-2 pl-10 pr-20 text-sm text-zinc-100 placeholder-zinc-500 focus:border-sky-500 focus:outline-none focus:ring-2 focus:ring-sky-500/25"
                        >
                        <button
                            type="submit"
                            class="absolute right-1.5 rounded-lg bg-zinc-800 px-3 py-1 text-xs font-medium text-zinc-200 hover:bg-zinc-700 transition-colors"
                        >
                            Cari
                        </button>
                    </div>
                </form>

                <!-- Upload Action -->
                <div class="order-2 sm:order-3 flex items-center gap-2 shrink-0">
                    <a
                        href="{{ route('videos.create') }}"
                        class="inline-flex items-center gap-2 rounded-xl bg-sky-500 px-4 py-2 text-sm font-semibold text-zinc-950 shadow-lg shadow-sky-500/20 hover:bg-sky-400 focus:outline-none focus:ring-2 focus:ring-sky-400 focus:ring-offset-2 focus:ring-offset-zinc-950 transition-colors"
                    >
                        <svg class="h-4 w-4" fill="none" stroke="currentColor" stroke-width="2.2" viewBox="0 0 24 24" aria-hidden="true">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M12 16V4m0 0-4 4m4-4 4 4M4 16v2a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2v-2"/>
                        </svg>
                        <span>Upload Video</span>
                    </a>
                </div>
            </div>
        </div>
    </header>

    <!-- Main Content -->
    <main class="flex-1 mx-auto w-full max-w-7xl px-4 py-8 sm:px-6 lg:px-8">
        @if (session('success'))
            <div class="mb-6 flex items-start gap-3 rounded-xl border border-emerald-500/30 bg-emerald-500/10 px-4 py-3 text-sm text-emerald-200" role="alert">
                <svg class="h-5 w-5 shrink-0 text-emerald-400 mt-0.5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M9 12.75 11.25 15 15 9.75M21 12a9 9 0 1 1-18 0 9 9 0 0 1 18 0Z"/>
                </svg>
                <span>{{ session('success') }}</span>
            </div>
        @endif

        @if (session('error'))
            <div class="mb-6 flex items-start gap-3 rounded-xl border border-rose-500/30 bg-rose-500/10 px-4 py-3 text-sm text-rose-200" role="alert">
                <svg class="h-5 w-5 shrink-0 text-rose-400 mt-0.5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M12 9v3.75m9-.75a9 9 0 1 1-18 0 9 9 0 0 1 18 0Zm-9 3.75h.008v.008H12v-.008Z"/>
                </svg>
                <span>{{ session('error') }}</span>
            </div>
        @endif

        @yield('content')
    </main>

    <!-- Footer with Load Balancer & CDN Observability Badge -->
    <footer class="border-t border-zinc-800/80 bg-zinc-950/95">
        <div class="mx-auto max-w-7xl px-4 py-5 sm:px-6 lg:px-8">
            <div class="flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
                <div class="text-xs text-zinc-500">
                    <span class="font-semibold text-zinc-300">{{ config('app.name', 'CloudStream') }}</span>
                    — Implementasi Load Balancer &amp; CDN pada Aplikasi Web Streaming Video Stateless
                </div>

                <div class="flex flex-wrap items-center gap-2 text-xs">
                    <span class="inline-flex items-center gap-1.5 rounded-lg border border-zinc-800 bg-zinc-900 px-2.5 py-1.5 text-zinc-300">
                        <span class="h-2 w-2 rounded-full bg-emerald-400 animate-pulse"></span>
                        <span class="text-zinc-400">Served by:</span>
                        <strong class="font-mono font-semibold text-white">{{ $serverName }}</strong>
                    </span>

                    <span class="inline-flex items-center gap-1.5 rounded-lg border border-zinc-800 bg-zinc-900 px-2.5 py-1.5 text-zinc-300">
                        <span class="text-zinc-400">Storage Mode:</span>
                        <strong class="font-mono font-semibold {{ $mediaDisk === 's3' ? 'text-amber-300' : 'text-sky-300' }}">{{ $mediaDisk }}</strong>
                        @if ($mediaDisk === 's3')
                            <span class="rounded px-1.5 py-0.5 text-[10px] font-semibold {{ $cdnActive ? 'bg-emerald-500/20 text-emerald-300' : 'bg-zinc-800 text-zinc-400' }}" title="{{ $cdnUrl ?? 'Direct S3 Bucket URL' }}">
                                {{ $cdnActive ? 'CloudFront CDN ON' : 'CDN OFF (Direct S3)' }}
                            </span>
                        @else
                            <span class="rounded bg-zinc-800 px-1.5 py-0.5 text-[10px] font-medium text-zinc-400">
                                Local Disk
                            </span>
                        @endif
                    </span>

                    <a
                        href="{{ route('health') }}"
                        target="_blank"
                        rel="noopener"
                        class="inline-flex items-center gap-1 rounded-lg border border-zinc-800 bg-zinc-900 px-2.5 py-1.5 font-mono text-zinc-300 hover:border-sky-500/50 hover:text-sky-300 transition-colors"
                    >
                        <span>/health</span>
                        <svg class="h-3 w-3" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M13.5 6H5.25A2.25 2.25 0 0 0 3 8.25v10.5A2.25 2.25 0 0 0 5.25 21h10.5A2.25 2.25 0 0 0 18 18.75V10.5m-10.5 6L21 3m0 0h-5.25M21 3v5.25"/>
                        </svg>
                    </a>
                </div>
            </div>
        </div>
    </footer>

    @stack('scripts')
</body>
</html>
