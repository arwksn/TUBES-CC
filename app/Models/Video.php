<?php

namespace App\Models;

use Database\Factories\VideoFactory;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

class Video extends Model
{
    /** @use HasFactory<VideoFactory> */
    use HasFactory;

    /**
     * The attributes that are mass assignable.
     *
     * @var list<string>
     */
    protected $fillable = [
        'title',
        'slug',
        'description',
        'video_path',
        'thumbnail_path',
        'file_size',
        'views_count',
    ];

    /**
     * Bootstrap the model and automatically generate a unique slug when creating.
     */
    protected static function booted(): void
    {
        static::creating(function (Video $video): void {
            if (blank($video->slug)) {
                $video->slug = static::generateUniqueSlug($video->title);
            }
        });
    }

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'file_size' => 'integer',
            'views_count' => 'integer',
        ];
    }

    /**
     * Use slug for implicit route model binding.
     */
    public function getRouteKeyName(): string
    {
        return 'slug';
    }

    /**
     * Generate a URL-safe unique slug with a random suffix.
     */
    public static function generateUniqueSlug(string $title): string
    {
        $base = Str::slug(Str::limit($title, 200, '')) ?: 'video';

        do {
            $slug = $base.'-'.Str::lower(Str::random(6));
        } while (static::query()->where('slug', $slug)->exists());

        return $slug;
    }

    /**
     * Resolve the public or CDN URL for the video file on the active media disk.
     *
     * @return Attribute<string, never>
     */
    protected function videoUrl(): Attribute
    {
        return Attribute::get(
            fn (): string => Storage::disk(config('filesystems.media_disk'))->url($this->video_path),
        );
    }

    /**
     * Resolve the public or CDN URL for the thumbnail image if present.
     *
     * @return Attribute<string|null, never>
     */
    protected function thumbnailUrl(): Attribute
    {
        return Attribute::get(
            fn (): ?string => $this->thumbnail_path
                ? Storage::disk(config('filesystems.media_disk'))->url($this->thumbnail_path)
                : null,
        );
    }

    /**
     * Format the stored byte size into a human-readable string.
     *
     * @return Attribute<string, never>
     */
    protected function formattedFileSize(): Attribute
    {
        return Attribute::get(function (): string {
            if ($this->file_size === null || $this->file_size < 0) {
                return 'Unknown';
            }

            $units = ['B', 'KB', 'MB', 'GB', 'TB'];
            $size = (float) $this->file_size;
            $unitIndex = 0;

            while ($size >= 1024 && $unitIndex < count($units) - 1) {
                $size /= 1024;
                $unitIndex++;
            }

            $decimals = $unitIndex === 0 ? 0 : ($unitIndex >= 2 ? 1 : 0);

            return number_format($size, $decimals).' '.$units[$unitIndex];
        });
    }
}
