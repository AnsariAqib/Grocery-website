<?php

namespace App\Support;

use Illuminate\Support\Facades\Storage;

/**
 * Resolves a media column to a browsable URL.
 *
 * Content seeded from the original hardcoded arrays holds ready-made paths
 * ("/assets/logo.png") or remote URLs (the Unsplash hero images); anything
 * uploaded through the admin holds a path relative to the public disk. Both
 * have to work side by side, so seeded values are passed through untouched.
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
            if (is_file(public_path('assets/'.$rel))) {
                return '/assets/'.$rel;
            }
        }

        if (str_starts_with($path, '/')) {
            return $path;
        }

        $trimmed = ltrim($path, '/');
        if (is_file(public_path('assets/'.$trimmed))) {
            return '/assets/'.$trimmed;
        }

        if (is_file(public_path('uploads/'.$trimmed))) {
            return Storage::disk('public_uploads')->url($trimmed);
        }

        return Storage::disk('public')->url($path);
    }
}
