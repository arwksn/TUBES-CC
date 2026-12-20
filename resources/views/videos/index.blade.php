@extends('layouts.app')

@section('title', $search !== '' ? "Pencarian: {$search}" : 'Katalog Video')

@section('content')
    <div class="mb-7 flex flex-col gap-3 sm:flex-row sm:items-end sm:justify-between">
        <div>
            @if ($search !== '')
                <div class="flex items-center gap-2 text-xs font-medium uppercase tracking-wider text-sky-400">
                    <span>Hasil Pencarian</span>
                </div>
                <h1 class="mt-1 text-2xl font-bold tracking-tight text-white">
                    Video dengan kata kunci &ldquo;{{ $search }}&rdquo;
                </h1>
            @else
                <p class="text-xs font-medium uppercase tracking-wider text-sky-400">Katalog Streaming</p>
                <h1 class="mt-1 text-2xl font-bold tracking-tight text-white">Jelajahi Video</h1>
            @endif
        </div>

        <div class="flex items-center gap-3 text-xs text-zinc-400">
            @if ($search !== '')
                <a href="{{ route('videos.index') }}" class="inline-flex items-center gap-1.5 rounded-lg border border-zinc-700 bg-zinc-900 px-3 py-1.5 text-zinc-200 hover:bg-zinc-800 transition-colors">
                    Reset pencarian
                </a>
            @endif
            <span>{{ $videos->total() }} video tersedia</span>
        </div>
    </div>

    @if ($videos->isEmpty())
        <div class="rounded-2xl border border-dashed border-zinc-800 bg-zinc-900/40 px-6 py-16 text-center">
            <div class="mx-auto flex h-14 w-14 items-center justify-center rounded-2xl bg-zinc-800/80 text-sky-400">
                <svg class="h-7 w-7" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24" aria-hidden="true">
                    <path stroke-linecap="round" stroke-linejoin="round" d="m15.75 10.5 4.72-4.72a.75.75 0 0 1 1.28.53v11.38a.75.75 0 0 1-1.28.53l-4.72-4.72M4.5 18.75h9a2.25 2.25 0 0 0 2.25-2.25v-9a2.25 2.25 0 0 0-2.25-2.25h-9A2.25 2.25 0 0 0 2.25 7.5v9a2.25 2.25 0 0 0 2.25 2.25Z"/>
                </svg>
            </div>

            @if ($search !== '')
                <h2 class="mt-4 text-lg font-semibold text-white">Video tidak ditemukan</h2>
                <p class="mt-1.5 max-w-md mx-auto text-sm text-zinc-400">
                    Tidak ada video yang cocok dengan kata kunci &ldquo;{{ $search }}&rdquo;. Coba kata kunci lain atau unggah video baru.
                </p>
                <div class="mt-6 flex flex-wrap items-center justify-center gap-3">
                    <a href="{{ route('videos.index') }}" class="rounded-xl border border-zinc-700 bg-zinc-900 px-4 py-2 text-sm font-medium text-zinc-200 hover:bg-zinc-800 transition-colors">
                        Lihat Semua Video
                    </a>
                    <a href="{{ route('videos.create') }}" class="rounded-xl bg-sky-500 px-4 py-2 text-sm font-semibold text-zinc-950 hover:bg-sky-400 transition-colors">
                        Upload Video
                    </a>
                </div>
            @else
                <h2 class="mt-4 text-lg font-semibold text-white">Belum ada video di katalog</h2>
                <p class="mt-1.5 max-w-md mx-auto text-sm text-zinc-400">
                    Unggah video MP4 pertama Anda untuk menguji streaming melalui Load Balancer dan Storage aktif (<span class="font-mono text-zinc-200">{{ \App\Support\ServerIdentity::mediaDisk() }}</span>).
                </p>
                <div class="mt-6">
                    <a href="{{ route('videos.create') }}" class="inline-flex items-center gap-2 rounded-xl bg-sky-500 px-5 py-2.5 text-sm font-semibold text-zinc-950 shadow-lg shadow-sky-500/20 hover:bg-sky-400 transition-colors">
                        <svg class="h-4 w-4" fill="none" stroke="currentColor" stroke-width="2.2" viewBox="0 0 24 24" aria-hidden="true">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M12 16V4m0 0-4 4m4-4 4 4M4 16v2a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2v-2"/>
                        </svg>
                        <span>Upload Video Pertama</span>
                    </a>
                </div>
            @endif
        </div>
    @else
        <div class="grid grid-cols-1 gap-6 sm:grid-cols-2 lg:grid-cols-3 xl:grid-cols-4">
            @foreach ($videos as $video)
                <article class="group flex flex-col overflow-hidden rounded-2xl border border-zinc-800/90 bg-zinc-900/70 hover:border-sky-500/50 hover:bg-zinc-900 transition-all duration-200">
                    <a href="{{ route('videos.show', $video) }}" class="relative aspect-video w-full overflow-hidden bg-zinc-950">
                        @if ($video->thumbnail_url)
                            <img
                                src="{{ $video->thumbnail_url }}"
                                alt="{{ $video->title }}"
                                loading="lazy"
                                class="h-full w-full object-cover transition-transform duration-300 group-hover:scale-105"
                            >
                        @else
                            <div class="flex h-full w-full flex-col items-center justify-center bg-gradient-to-br from-zinc-900 via-slate-900 to-zinc-950 text-zinc-500">
                                <div class="flex h-12 w-12 items-center justify-center rounded-full border border-zinc-700/80 bg-zinc-900/90 text-sky-400 group-hover:scale-110 group-hover:border-sky-500/60 transition-all">
                                    <svg class="h-5 w-5 translate-x-0.5" fill="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                                        <path d="M8 5.14v14l11-7-11-7z"/>
                                    </svg>
                                </div>
                                <span class="mt-2 text-[11px] font-medium tracking-wide text-zinc-500">MP4 VIDEO</span>
                            </div>
                        @endif

                        <!-- Hover play overlay -->
                        <div class="pointer-events-none absolute inset-0 flex items-center justify-center bg-zinc-950/35 opacity-0 group-hover:opacity-100 transition-opacity">
                            <span class="flex h-11 w-11 items-center justify-center rounded-full bg-sky-500 text-zinc-950 shadow-lg">
                                <svg class="h-5 w-5 translate-x-0.5" fill="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                                    <path d="M8 5.14v14l11-7-11-7z"/>
                                </svg>
                            </span>
                        </div>

                        <!-- File size badge -->
                        <span class="absolute bottom-2 right-2 rounded-md bg-zinc-950/80 px-2 py-0.5 font-mono text-[11px] font-medium text-zinc-200 backdrop-blur-sm">
                            {{ $video->formatted_file_size }}
                        </span>
                    </a>

                    <div class="flex flex-1 flex-col justify-between p-4">
                        <a href="{{ route('videos.show', $video) }}" class="block">
                            <h2 class="line-clamp-2 text-sm font-semibold leading-snug text-zinc-100 group-hover:text-sky-400 transition-colors">
                                {{ $video->title }}
                            </h2>
                        </a>

                        <div class="mt-3 flex items-center justify-between gap-2 text-xs text-zinc-400">
                            <span class="inline-flex items-center gap-1">
                                <svg class="h-3.5 w-3.5 text-zinc-500" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M2.036 12.322a1.012 1.012 0 0 1 0-.639C3.423 7.51 7.36 4.5 12 4.5c4.638 0 8.573 3.007 9.963 7.178.07.207.07.431 0 .639C20.577 16.49 16.64 19.5 12 19.5c-4.638 0-8.573-3.007-9.963-7.178Z"/>
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M15 12a3 3 0 1 1-6 0 3 3 0 0 1 6 0Z"/>
                                </svg>
                                {{ number_format($video->views_count) }} views
                            </span>
                            <time datetime="{{ $video->created_at->toIso8601String() }}" title="{{ $video->created_at->format('d M Y H:i') }}">
                                {{ $video->created_at->diffForHumans() }}
                            </time>
                        </div>
                    </div>
                </article>
            @endforeach
        </div>

        <div class="mt-8">
            {{ $videos->links('vendor.pagination.dark') }}
        </div>
    @endif
@endsection
