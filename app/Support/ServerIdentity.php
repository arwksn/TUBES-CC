<?php

namespace App\Support;

class ServerIdentity
{
    /**
     * Resolve the active server node identifier for observability headers and UI badges.
     */
    public static function name(): string
    {
        $configured = config('app.server_name');

        if (is_string($configured) && $configured !== '') {
            return $configured;
        }

        $hostname = gethostname();

        return is_string($hostname) && $hostname !== '' ? $hostname : 'unknown';
    }

    /**
     * Resolve the active media storage disk name.
     */
    public static function mediaDisk(): string
    {
        return (string) config('filesystems.media_disk', 'public');
    }

    /**
     * Determine whether CloudFront / custom CDN URL is active for S3 media delivery.
     */
    public static function isCdnActive(): bool
    {
        return self::mediaDisk() === 's3' && filled(config('filesystems.disks.s3.url'));
    }

    /**
     * Get the configured CDN base URL when active.
     */
    public static function cdnUrl(): ?string
    {
        if (! self::isCdnActive()) {
            return null;
        }

        $url = config('filesystems.disks.s3.url');

        return is_string($url) && $url !== '' ? $url : null;
    }

    /**
     * Human-readable storage & delivery label for presentation and watch page metadata.
     */
    public static function mediaSourceLabel(): string
    {
        if (self::mediaDisk() !== 's3') {
            return 'Local Public Storage';
        }

        return self::isCdnActive() ? 'Amazon S3 + CloudFront CDN' : 'Amazon S3 (Direct)';
    }
}
