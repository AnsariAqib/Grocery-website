<?php

namespace App\Support;

/**
 * Resolves any stored media reference (static /assets, /uploads, legacy /storage,
 * or relative disk path) to a public asset() URL, automatically falling back to
 * the converted .webp sibling when the legacy .jpg/.png has been converted.
 */
class MediaPath
{
    public static function resolveUrl(?string $path): ?string
    {
        $path = trim((string) $path);
        if ($path === '') {
            return null;
        }

        if (str_starts_with($path, 'http://') || str_starts_with($path, 'https://')) {
            return $path;
        }

        if (str_starts_with($path, '/storage/')) {
            $rel = ltrim(substr($path, strlen('/storage/')), '/');

            return self::preferExisting($rel);
        }

        if (str_starts_with($path, '/')) {
            $rel = ltrim($path, '/');

            return asset(self::resolveRelativeOnDisk($rel));
        }

        return self::preferExisting(ltrim($path, '/'));
    }

    private static function preferExisting(string $rel): string
    {
        if (str_starts_with($rel, 'assets/') || str_starts_with($rel, 'uploads/')) {
            return asset(self::resolveRelativeOnDisk($rel));
        }

        $assetCandidate = self::findExisting('assets/'.$rel);
        if ($assetCandidate !== null) {
            return asset($assetCandidate);
        }

        $uploadCandidate = self::findExisting('uploads/'.$rel);
        if ($uploadCandidate !== null) {
            return asset($uploadCandidate);
        }

        return asset('uploads/'.$rel);
    }

    private static function resolveRelativeOnDisk(string $rel): string
    {
        return self::findExisting($rel) ?? $rel;
    }

    private static function findExisting(string $rel): ?string
    {
        if (is_file(public_path($rel))) {
            return $rel;
        }

        if (preg_match('/\.(jpe?g|png)$/i', $rel) === 1) {
            $webp = (string) preg_replace('/\.(jpe?g|png)$/i', '.webp', $rel);
            if (is_file(public_path($webp))) {
                return $webp;
            }
        }

        return null;
    }
}
