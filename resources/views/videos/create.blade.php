@extends('layouts.app')

@section('title', 'Upload Video')

@section('content')
    <div class="mx-auto max-w-2xl">
        <div class="mb-6 flex items-center justify-between gap-4">
            <div>
                <a href="{{ route('videos.index') }}" class="inline-flex items-center gap-1.5 text-xs font-medium text-zinc-400 hover:text-sky-400 transition-colors">
                    <svg class="h-3.5 w-3.5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M10.5 19.5 3 12m0 0 7.5-7.5M3 12h18"/>
                    </svg>
                    <span>Kembali ke Katalog</span>
                </a>
                <h1 class="mt-2 text-2xl font-bold tracking-tight text-white">Upload Video Baru</h1>
                <p class="mt-1 text-sm text-zinc-400">
                    Video akan disimpan ke storage aktif (<span class="font-mono text-sky-400">{{ \App\Support\ServerIdentity::mediaDisk() }}</span>) tanpa transcoding agar ringan di server EC2.
                </p>
            </div>
        </div>

        @if ($errors->any())
            <div class="mb-6 rounded-xl border border-rose-500/30 bg-rose-500/10 p-4 text-sm text-rose-200" role="alert">
                <p class="font-semibold text-rose-300">Terdapat kesalahan pada input Anda:</p>
                <ul class="mt-2 list-disc list-inside space-y-1 text-xs">
                    @foreach ($errors->all() as $error)
                        <li>{{ $error }}</li>
                    @endforeach
                </ul>
            </div>
        @endif

        <form
            id="upload-video-form"
            action="{{ route('videos.store') }}"
            method="POST"
            enctype="multipart/form-data"
            class="space-y-6 rounded-2xl border border-zinc-800 bg-zinc-900/70 p-6 sm:p-8 shadow-xl"
        >
            @csrf

            <!-- Title -->
            <div>
                <label for="title" class="block text-sm font-medium text-zinc-200">
                    Judul Video <span class="text-rose-400">*</span>
                </label>
                <input
                    id="title"
                    name="title"
                    type="text"
                    required
                    maxlength="255"
                    value="{{ old('title') }}"
                    placeholder="Contoh: Demo Load Balancer AWS ALB + CloudFront"
                    class="mt-2 w-full rounded-xl border {{ $errors->has('title') ? 'border-rose-500' : 'border-zinc-700' }} bg-zinc-950/90 px-4 py-2.5 text-sm text-zinc-100 placeholder-zinc-500 focus:border-sky-500 focus:outline-none focus:ring-2 focus:ring-sky-500/25"
                >
                @error('title')
                    <p class="mt-1.5 text-xs text-rose-400">{{ $message }}</p>
                @enderror
            </div>

            <!-- Description -->
            <div>
                <label for="description" class="block text-sm font-medium text-zinc-200">
                    Deskripsi <span class="text-xs font-normal text-zinc-500">(Opsional)</span>
                </label>
                <textarea
                    id="description"
                    name="description"
                    rows="4"
                    maxlength="5000"
                    placeholder="Catatan singkat mengenai video atau skenario pengujian..."
                    class="mt-2 w-full rounded-xl border {{ $errors->has('description') ? 'border-rose-500' : 'border-zinc-700' }} bg-zinc-950/90 px-4 py-2.5 text-sm text-zinc-100 placeholder-zinc-500 focus:border-sky-500 focus:outline-none focus:ring-2 focus:ring-sky-500/25"
                >{{ old('description') }}</textarea>
                @error('description')
                    <p class="mt-1.5 text-xs text-rose-400">{{ $message }}</p>
                @enderror
            </div>

            <!-- Video File -->
            <div>
                <label for="video" class="block text-sm font-medium text-zinc-200">
                    File Video (MP4) <span class="text-rose-400">*</span>
                </label>
                <div class="mt-2 rounded-xl border border-dashed {{ $errors->has('video') ? 'border-rose-500' : 'border-zinc-700' }} bg-zinc-950/70 p-4">
                    <input
                        id="video"
                        name="video"
                        type="file"
                        required
                        accept="video/mp4,.mp4"
                        class="block w-full text-sm text-zinc-300 file:mr-4 file:rounded-lg file:border-0 file:bg-sky-500/15 file:px-4 file:py-2 file:text-xs file:font-semibold file:text-sky-300 hover:file:bg-sky-500/25 cursor-pointer"
                    >
                    <div class="mt-2 flex flex-wrap items-center justify-between gap-2 text-xs text-zinc-500">
                        <span>Format: <strong class="text-zinc-300">.mp4</strong></span>
                        <span>Batas maksimal: <strong class="text-zinc-300">{{ $maxUploadMb }} MB</strong></span>
                    </div>
                    <p id="video-file-meta" class="mt-2 hidden text-xs font-mono text-sky-300"></p>
                </div>
                @error('video')
                    <p class="mt-1.5 text-xs text-rose-400">{{ $message }}</p>
                @enderror
            </div>

            <!-- Thumbnail File -->
            <div>
                <label for="thumbnail" class="block text-sm font-medium text-zinc-200">
                    Thumbnail <span class="text-xs font-normal text-zinc-500">(Opsional)</span>
                </label>
                <div class="mt-2 rounded-xl border border-dashed {{ $errors->has('thumbnail') ? 'border-rose-500' : 'border-zinc-700' }} bg-zinc-950/70 p-4">
                    <input
                        id="thumbnail"
                        name="thumbnail"
                        type="file"
                        accept="image/jpeg,image/png,image/webp,.jpg,.jpeg,.png,.webp"
                        class="block w-full text-sm text-zinc-300 file:mr-4 file:rounded-lg file:border-0 file:bg-zinc-800 file:px-4 file:py-2 file:text-xs file:font-semibold file:text-zinc-200 hover:file:bg-zinc-700 cursor-pointer"
                    >
                    <div class="mt-2 flex flex-wrap items-center justify-between gap-2 text-xs text-zinc-500">
                        <span>Format: JPG, JPEG, PNG, WebP</span>
                        <span>Maksimal: 5 MB</span>
                    </div>
                    <p id="thumbnail-file-meta" class="mt-2 hidden text-xs font-mono text-zinc-300"></p>
                </div>
                @error('thumbnail')
                    <p class="mt-1.5 text-xs text-rose-400">{{ $message }}</p>
                @enderror
            </div>

            <!-- Upload Progress / Loading Indicator -->
            <div id="upload-progress-panel" class="hidden rounded-xl border border-sky-500/30 bg-sky-500/10 p-4" aria-live="polite">
                <div class="flex items-center gap-3">
                    <svg class="h-5 w-5 animate-spin text-sky-400 shrink-0" fill="none" viewBox="0 0 24 24" aria-hidden="true">
                        <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle>
                        <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 0 1 8-8v4a4 4 0 0 0-4 4H4Z"></path>
                    </svg>
                    <div class="flex-1">
                        <p class="text-sm font-semibold text-sky-200">Sedang mengunggah video ke server &amp; storage...</p>
                        <p id="upload-progress-detail" class="mt-0.5 text-xs text-sky-300/80">Jangan tutup atau refresh halaman sampai proses selesai.</p>
                    </div>
                </div>
                <div class="mt-3 h-2 w-full overflow-hidden rounded-full bg-zinc-800">
                    <div id="upload-progress-bar" class="h-full w-1/3 rounded-full bg-gradient-to-r from-sky-500 to-indigo-500 animate-pulse"></div>
                </div>
            </div>

            <!-- Submit -->
            <div class="flex items-center justify-end gap-3 pt-2">
                <a href="{{ route('videos.index') }}" class="rounded-xl border border-zinc-700 px-4 py-2.5 text-sm font-medium text-zinc-300 hover:bg-zinc-800 transition-colors">
                    Batal
                </a>
                <button
                    id="upload-submit-btn"
                    type="submit"
                    class="inline-flex items-center gap-2 rounded-xl bg-sky-500 px-5 py-2.5 text-sm font-semibold text-zinc-950 shadow-lg shadow-sky-500/20 hover:bg-sky-400 disabled:opacity-60 disabled:cursor-not-allowed transition-colors"
                >
                    <svg class="h-4 w-4" fill="none" stroke="currentColor" stroke-width="2.2" viewBox="0 0 24 24" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M12 16V4m0 0-4 4m4-4 4 4M4 16v2a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2v-2"/>
                    </svg>
                    <span id="upload-submit-text">Unggah Video</span>
                </button>
            </div>
        </form>
    </div>
@endsection

@push('scripts')
<script>
    (function () {
        const form = document.getElementById('upload-video-form');
        const videoInput = document.getElementById('video');
        const thumbnailInput = document.getElementById('thumbnail');
        const videoMeta = document.getElementById('video-file-meta');
        const thumbMeta = document.getElementById('thumbnail-file-meta');
        const progressPanel = document.getElementById('upload-progress-panel');
        const progressDetail = document.getElementById('upload-progress-detail');
        const progressBar = document.getElementById('upload-progress-bar');
        const submitBtn = document.getElementById('upload-submit-btn');
        const submitText = document.getElementById('upload-submit-text');

        const formatBytes = (bytes) => {
            if (!bytes) return '0 B';
            const units = ['B', 'KB', 'MB', 'GB'];
            let i = 0;
            let size = bytes;
            while (size >= 1024 && i < units.length - 1) {
                size /= 1024;
                i++;
            }
            return `${size.toFixed(i >= 2 ? 1 : 0)} ${units[i]}`;
        };

        videoInput?.addEventListener('change', () => {
            const file = videoInput.files?.[0];
            if (file && videoMeta) {
                videoMeta.textContent = `Terpilih: ${file.name} (${formatBytes(file.size)})`;
                videoMeta.classList.remove('hidden');
            }
        });

        thumbnailInput?.addEventListener('change', () => {
            const file = thumbnailInput.files?.[0];
            if (file && thumbMeta) {
                thumbMeta.textContent = `Terpilih: ${file.name} (${formatBytes(file.size)})`;
                thumbMeta.classList.remove('hidden');
            }
        });

        form?.addEventListener('submit', () => {
            const file = videoInput?.files?.[0];
            if (progressPanel) {
                progressPanel.classList.remove('hidden');
            }
            if (progressDetail && file) {
                progressDetail.textContent = `Mengunggah "${file.name}" (${formatBytes(file.size)})... Jangan tutup halaman ini.`;
            }
            if (progressBar) {
                progressBar.style.width = '75%';
            }
            if (submitBtn) {
                submitBtn.disabled = true;
            }
            if (submitText) {
                submitText.textContent = 'Mengunggah...';
            }
        });
    })();
</script>
@endpush
