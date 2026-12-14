<?php

namespace App\Support;

/**
 * Resolves any stored media reference (relative disk path, /assets, /uploads,
 * or legacy /storage) to a public asset() URL under public/assets/, falling
 * back to the converted .webp sibling if the .jpg/.png was converted.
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

        $rel = self::stripKnownPrefix($path);

        if ($rel === '') {
            return null;
        }

        $assetCandidate = self::findExisting('assets/'.$rel);
        if ($assetCandidate !== null) {
            return asset($assetCandidate);
        }

        $uploadCandidate = self::findExisting('uploads/'.$rel);
        if ($uploadCandidate !== null) {
            return asset($uploadCandidate);
        }

        return asset('assets/'.$rel);
    }

    /**
     * Normalize a stored DB path to a clean path relative to public/assets/.
     */
    public static function stripKnownPrefix(string $path): string
    {
        $rel = ltrim(trim($path), '/');

        foreach (['storage/', 'uploads/', 'assets/'] as $prefix) {
            if (str_starts_with($rel, $prefix)) {
                $rel = ltrim(substr($rel, strlen($prefix)), '/');
            }
        }

        return $rel;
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
