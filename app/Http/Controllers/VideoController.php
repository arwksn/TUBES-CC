<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreVideoRequest;
use App\Models\Video;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Throwable;

class VideoController extends Controller
{
    /**
     * Display the paginated video catalog with optional title search.
     */
    public function index(Request $request): View
    {
        $search = trim((string) $request->query('q', ''));

        $videos = Video::query()
            ->when($search !== '', function ($query) use ($search): void {
                $query->where('title', 'like', '%'.$search.'%');
            })
            ->latest()
            ->paginate(12)
            ->withQueryString();

        return view('videos.index', [
            'videos' => $videos,
            'search' => $search,
        ]);
    }

    /**
     * Show the video upload form.
     */
    public function create(): View
    {
        return view('videos.create', [
            'maxUploadMb' => max(1, (int) config('cloudstream.max_upload_mb', 200)),
        ]);
    }

    /**
     * Store a newly uploaded video and optional thumbnail onto the active media disk.
     */
    public function store(StoreVideoRequest $request): RedirectResponse
    {
        $diskName = (string) config('filesystems.media_disk', 'public');
        $disk = Storage::disk($diskName);

        $videoFile = $request->file('video');
        $fileSize = $videoFile->getSize() ?: null;

        $videoPath = $disk->putFile('videos', $videoFile);

        if ($videoPath === false) {
            return back()
                ->withInput()
                ->with('error', 'Gagal menyimpan file video ke storage aktif.');
        }

        $thumbnailPath = null;

        if ($request->hasFile('thumbnail')) {
            $storedThumbnail = $disk->putFile('thumbnails', $request->file('thumbnail'));

            if ($storedThumbnail === false) {
                $disk->delete($videoPath);

                return back()
                    ->withInput()
                    ->with('error', 'Gagal menyimpan file thumbnail ke storage aktif.');
            }

            $thumbnailPath = $storedThumbnail;
        }

        try {
            $video = Video::query()->create([
                'title' => $request->string('title')->trim()->toString(),
                'description' => $request->filled('description')
                    ? $request->string('description')->trim()->toString()
                    : null,
                'video_path' => $videoPath,
                'thumbnail_path' => $thumbnailPath,
                'file_size' => $fileSize,
            ]);
        } catch (Throwable $exception) {
            report($exception);
            $disk->delete(array_filter([$videoPath, $thumbnailPath]));

            return back()
                ->withInput()
                ->with('error', 'Terjadi kesalahan saat menyimpan metadata video ke database.');
        }

        return redirect()
            ->route('videos.show', $video)
            ->with('success', 'Video berhasil diunggah dan siap diputar.');
    }

    /**
     * Display the video player page and increment the view counter.
     */
    public function show(Video $video): View
    {
        $video->increment('views_count');

        $relatedVideos = Video::query()
            ->whereKeyNot($video->getKey())
            ->latest()
            ->limit(8)
            ->get();

        return view('videos.show', [
            'video' => $video,
            'relatedVideos' => $relatedVideos,
        ]);
    }

    /**
     * Delete the video record and its associated media files from the active disk.
     */
    public function destroy(Video $video): RedirectResponse
    {
        $disk = Storage::disk((string) config('filesystems.media_disk', 'public'));

        $pathsToDelete = array_filter([
            $video->video_path,
            $video->thumbnail_path,
        ]);

        if ($pathsToDelete !== []) {
            $disk->delete($pathsToDelete);
        }

        $video->delete();

        return redirect()
            ->route('videos.index')
            ->with('success', 'Video dan file media berhasil dihapus.');
    }
}
