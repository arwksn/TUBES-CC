@extends('layouts.app')

@section('title', $video->title)

@section('content')
    @php
        $mediaDisk = \App\Support\ServerIdentity::mediaDisk();
        $mediaSourceLabel = \App\Support\ServerIdentity::mediaSourceLabel();
        $isCdnActive = \App\Support\ServerIdentity::isCdnActive();
        $serverName = \App\Support\ServerIdentity::name();
    @endphp

    <div class="mb-5">
        <a href="{{ route('videos.index') }}" class="inline-flex items-center gap-1.5 text-xs font-medium text-zinc-400 hover:text-sky-400 transition-colors">
            <svg class="h-3.5 w-3.5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true">
                <path stroke-linecap="round" stroke-linejoin="round" d="M10.5 19.5 3 12m0 0 7.5-7.5M3 12h18"/>
            </svg>
            <span>Kembali ke Katalog</span>
        </a>
    </div>

    <div class="grid grid-cols-1 gap-8 lg:grid-cols-3">
        <!-- Main Video Player & Details -->
        <div class="lg:col-span-2 space-y-5">
            <div class="overflow-hidden rounded-2xl border border-zinc-800 bg-black shadow-2xl">
                <video
                    controls
                    preload="metadata"
                    playsinline
                    @if ($video->thumbnail_url)
                        poster="{{ $video->thumbnail_url }}"
                    @endif
                    class="aspect-video w-full bg-black"
                >
                    <source src="{{ $video->video_url }}" type="video/mp4">
                    Browser Anda tidak mendukung pemutar video HTML5.
                </video>
            </div>

            <!-- Title & Actions -->
            <div class="rounded-2xl border border-zinc-800 bg-zinc-900/70 p-6 space-y-5">
                <div class="flex flex-col gap-4 sm:flex-row sm:items-start sm:justify-between">
                    <div class="space-y-2">
                        <h1 class="text-xl sm:text-2xl font-bold tracking-tight text-white">
                            {{ $video->title }}
                        </h1>
                        <div class="flex flex-wrap items-center gap-x-4 gap-y-2 text-xs text-zinc-400">
                            <span class="inline-flex items-center gap-1.5 text-zinc-300">
                                <svg class="h-4 w-4 text-sky-400" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M2.036 12.322a1.012 1.012 0 0 1 0-.639C3.423 7.51 7.36 4.5 12 4.5c4.638 0 8.573 3.007 9.963 7.178.07.207.07.431 0 .639C20.577 16.49 16.64 19.5 12 19.5c-4.638 0-8.573-3.007-9.963-7.178Z"/>
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M15 12a3 3 0 1 1-6 0 3 3 0 0 1 6 0Z"/>
                                </svg>
                                <strong>{{ number_format($video->views_count) }}</strong> views
                            </span>

                            <span class="inline-flex items-center gap-1.5">
                                <svg class="h-4 w-4 text-zinc-500" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M6.75 3v2.25M17.25 3v2.25M3 18.75V7.5a2.25 2.25 0 0 1 2.25-2.25h13.5A2.25 2.25 0 0 1 21 7.5v11.25m-18 0A2.25 2.25 0 0 0 5.25 21h13.5A2.25 2.25 0 0 0 21 18.75m-18 0v-7.5A2.25 2.25 0 0 1 5.25 9h13.5A2.25 2.25 0 0 1 21 11.25v7.5"/>
                                </svg>
                                Diunggah {{ $video->created_at->format('d M Y, H:i') }}
                            </span>

                            <span class="inline-flex items-center gap-1.5 font-mono">
                                <svg class="h-4 w-4 text-zinc-500" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M20.25 6.375c0 2.278-3.694 4.125-8.25 4.125S3.75 8.653 3.75 6.375m16.5 0c0-2.278-3.694-4.125-8.25-4.125S3.75 4.097 3.75 6.375m16.5 0v11.25c0 2.278-3.694 4.125-8.25 4.125s-8.25-1.847-8.25-4.125V6.375"/>
                                </svg>
                                {{ $video->formatted_file_size }}
                            </span>
                        </div>
                    </div>

                    <form
                        action="{{ route('videos.destroy', $video) }}"
                        method="POST"
                        onsubmit="return confirm('Hapus video ini beserta file medianya dari storage?');"
                        class="shrink-0"
                    >
                        @csrf
                        @method('DELETE')
                        <button
                            type="submit"
                            class="inline-flex items-center gap-1.5 rounded-xl border border-rose-500/30 bg-rose-500/10 px-3.5 py-2 text-xs font-semibold text-rose-300 hover:bg-rose-500/20 transition-colors"
                        >
                            <svg class="h-4 w-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true">
                                <path stroke-linecap="round" stroke-linejoin="round" d="m14.74 9-.346 9m-4.788 0L9.26 9m9.968-3.21c.342.052.682.107 1.022.166m-1.022-.165L18.16 19.673a2.25 2.25 0 0 1-2.244 2.077H8.084a2.25 2.25 0 0 1-2.244-2.077L4.772 5.79m14.456 0a48.108 48.108 0 0 0-3.478-.397m-12 .562c.34-.059.68-.114 1.022-.165m0 0a48.11 48.11 0 0 1 3.478-.397m7.5 0v-.916c0-1.18-.91-2.164-2.09-2.201a51.964 51.964 0 0 0-3.32 0c-1.18.037-2.09 1.022-2.09 2.201v.916m7.5 0a48.667 48.667 0 0 0-7.5 0"/>
                            </svg>
                            <span>Hapus Video</span>
                        </button>
                    </form>
                </div>

                <!-- Technical Observability Panel for Presentation -->
                <div class="rounded-xl border border-zinc-800 bg-zinc-950/80 p-4">
                    <div class="flex flex-wrap items-center justify-between gap-2 mb-2.5">
                        <span class="text-[11px] font-semibold uppercase tracking-wider text-zinc-400">Informasi Teknis Delivery Media</span>
                        <span class="inline-flex items-center gap-1.5 rounded-full px-2.5 py-0.5 text-[11px] font-semibold {{ $mediaDisk === 's3' ? ($isCdnActive ? 'bg-emerald-500/20 text-emerald-300' : 'bg-amber-500/20 text-amber-300') : 'bg-sky-500/20 text-sky-300' }}">
                            {{ $mediaSourceLabel }}
                        </span>
                    </div>
                    <dl class="grid grid-cols-1 gap-2 text-xs sm:grid-cols-2">
                        <div class="rounded-lg bg-zinc-900/80 px-3 py-2">
                            <dt class="text-zinc-500">App Server Node</dt>
                            <dd class="mt-0.5 font-mono font-medium text-zinc-200">{{ $serverName }}</dd>
                        </div>
                        <div class="rounded-lg bg-zinc-900/80 px-3 py-2">
                            <dt class="text-zinc-500">Active Media Disk</dt>
                            <dd class="mt-0.5 font-mono font-medium text-zinc-200">{{ $mediaDisk }}</dd>
                        </div>
                        <div class="sm:col-span-2 rounded-lg bg-zinc-900/80 px-3 py-2">
                            <dt class="text-zinc-500">Stream URL Endpoint</dt>
                            <dd class="mt-0.5 truncate font-mono text-[11px] text-sky-300" title="{{ $video->video_url }}">{{ $video->video_url }}</dd>
                        </div>
                    </dl>
                </div>

                @if ($video->description)
                    <div class="border-t border-zinc-800 pt-4">
                        <h2 class="text-xs font-semibold uppercase tracking-wider text-zinc-400">Deskripsi</h2>
                        <p class="mt-2 whitespace-pre-line text-sm leading-relaxed text-zinc-300">{{ $video->description }}</p>
                    </div>
                @endif
            </div>
        </div>

        <!-- Sidebar: Other Videos -->
        <aside class="space-y-4">
            <div class="flex items-center justify-between">
                <h2 class="text-sm font-semibold uppercase tracking-wider text-zinc-300">Video Lainnya</h2>
                <span class="text-xs text-zinc-500">{{ $relatedVideos->count() }} video</span>
            </div>

            @if ($relatedVideos->isEmpty())
                <div class="rounded-2xl border border-zinc-800 bg-zinc-900/50 p-5 text-center text-xs text-zinc-400">
                    Belum ada video lain di katalog.
                    <div class="mt-3">
                        <a href="{{ route('videos.create') }}" class="text-sky-400 hover:underline font-medium">Upload video baru &rarr;</a>
                    </div>
                </div>
            @else
                <div class="space-y-3">
                    @foreach ($relatedVideos as $item)
                        <a href="{{ route('videos.show', $item) }}" class="group flex gap-3 rounded-xl border border-zinc-800/80 bg-zinc-900/60 p-2.5 hover:border-sky-500/40 hover:bg-zinc-900 transition-all">
                            <div class="relative aspect-video w-36 shrink-0 overflow-hidden rounded-lg bg-zinc-950">
                                @if ($item->thumbnail_url)
                                    <img
                                        src="{{ $item->thumbnail_url }}"
                                        alt="{{ $item->title }}"
                                        loading="lazy"
                                        class="h-full w-full object-cover group-hover:scale-105 transition-transform duration-200"
                                    >
                                @else
                                    <div class="flex h-full w-full items-center justify-center bg-gradient-to-br from-zinc-900 to-zinc-950 text-sky-400">
                                        <svg class="h-5 w-5" fill="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                                            <path d="M8 5.14v14l11-7-11-7z"/>
                                        </svg>
                                    </div>
                                @endif
                            </div>

                            <div class="flex min-w-0 flex-1 flex-col justify-between py-0.5">
                                <h3 class="line-clamp-2 text-xs font-semibold leading-snug text-zinc-100 group-hover:text-sky-400 transition-colors">
                                    {{ $item->title }}
                                </h3>
                                <div class="mt-1.5 flex items-center gap-2 text-[11px] text-zinc-400">
                                    <span>{{ number_format($item->views_count) }} views</span>
                                    <span>&bull;</span>
                                    <span class="font-mono">{{ $item->formatted_file_size }}</span>
                                </div>
                            </div>
                        </a>
                    @endforeach
                </div>
            @endif
        </aside>
    </div>
@endsection
