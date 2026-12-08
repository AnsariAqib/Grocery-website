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
        return MediaPath::resolveUrl($path);
    }
}
