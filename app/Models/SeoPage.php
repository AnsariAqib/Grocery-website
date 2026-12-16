<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Cache;

/**
 * The admin's own title, description, keywords, share image and indexing
 * switch for one public page. Every field is optional: a blank one falls
 * back to the text the page's controller ships with.
 *
 * Read on every page load, so the whole table is cached as one map and the
 * cache is dropped whenever a row is saved.
 */
class SeoPage extends Model
{
    private const CACHE_KEY = 'seo_pages.by_component';

    protected $fillable = [
        'page_key', 'component', 'label', 'path',
        'meta_title', 'meta_description', 'meta_keywords', 'og_image',
        'noindex', 'sort_order',
    ];

    protected $casts = [
        'noindex' => 'boolean',
    ];

    protected static function booted(): void
    {
        static::saved(fn () => self::forgetCache());
        static::deleted(fn () => self::forgetCache());
    }

    public static function forgetCache(): void
    {
        Cache::forget(self::CACHE_KEY);
    }

    /**
     * The row for an Inertia page component, or null.
     *
     * @return array<string, mixed>|null
     */
    public static function forComponent(string $component): ?array
    {
        if ($component === '') {
            return null;
        }

        $map = Cache::rememberForever(self::CACHE_KEY, function (): array {
            return self::query()
                ->get(['component', 'path', 'meta_title', 'meta_description', 'meta_keywords', 'og_image', 'noindex'])
                ->keyBy('component')
                ->map(fn (self $page) => [
                    'path' => $page->path,
                    'title' => trim((string) $page->meta_title),
                    'description' => trim((string) $page->meta_description),
                    'keywords' => trim((string) $page->meta_keywords),
                    'image' => trim((string) $page->og_image),
                    'noindex' => (bool) $page->noindex,
                ])
                ->all();
        });

        return $map[$component] ?? null;
    }

    /**
     * Paths the admin has hidden from search engines, for the sitemap.
     *
     * @return array<int, string>
     */
    public static function noindexPaths(): array
    {
        return self::query()->where('noindex', true)->pluck('path')->all();
    }
}
