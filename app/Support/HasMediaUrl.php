<?php

namespace App\Support;

/**
 * Resolves a media column to a browsable URL.
 *
 * Content seeded from the original hardcoded arrays holds ready-made paths
 * ("/assets/logo.png") or remote URLs (the Unsplash hero images); anything
 * uploaded through the admin holds a path under public/uploads. Both have to
 * work side by side, so seeded values and uploads resolve via asset().
 */
trait HasMediaUrl
{
    public function mediaUrl(?string $path): ?string
    {
        if (blank($path)) {
            return null;
        }

        if (str_starts_with($path, 'http://') || str_starts_with($path, 'https://')) {
            return $path;
        }

        if (str_starts_with($path, '/storage/')) {
            $rel = substr($path, strlen('/storage/'));

            return is_file(public_path('assets/'.$rel))
                ? asset('assets/'.$rel)
                : asset('uploads/'.$rel);
        }

        if (str_starts_with($path, '/')) {
            return asset(ltrim($path, '/'));
        }

        $trimmed = ltrim($path, '/');

        if (str_starts_with($trimmed, 'assets/') || str_starts_with($trimmed, 'uploads/')) {
            return asset($trimmed);
        }

        if (is_file(public_path('assets/'.$trimmed))) {
            return asset('assets/'.$trimmed);
        }

        return asset('uploads/'.$trimmed);
    }
}
