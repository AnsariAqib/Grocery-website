<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;

/**
 * One old URL pointed at its new home (SEO -> Redirects).
 *
 * Only consulted after a request has already 404'd (see bootstrap/app.php),
 * so a redirect can never hide a live page. Keeps Google's ranking for a URL
 * that moved — a renamed product, a deleted category, a page from the old
 * static site — instead of letting it decay into a 404.
 */
class SeoRedirect extends Model
{
    private const CACHE_KEY = 'seo_redirects.map';

    public const STATUS_CODES = [
        301 => '301 — Permanent (moved for good, passes ranking)',
        302 => '302 — Temporary (will come back)',
    ];

    protected $fillable = [
        'from_path', 'to_url', 'status_code', 'is_active', 'note',
    ];

    protected $casts = [
        'is_active' => 'boolean',
        'status_code' => 'integer',
        'hits' => 'integer',
        'last_hit_at' => 'datetime',
    ];

    protected static function booted(): void
    {
        static::saving(function (self $redirect) {
            $redirect->from_path = self::normalizePath((string) $redirect->from_path);
            $redirect->to_url = trim((string) $redirect->to_url);

            if (! array_key_exists((int) $redirect->status_code, self::STATUS_CODES)) {
                $redirect->status_code = 301;
            }
        });

        static::saved(fn () => Cache::forget(self::CACHE_KEY));
        static::deleted(fn () => Cache::forget(self::CACHE_KEY));
    }

    /**
     * "/Old-Page/", "old-page", "https://site.com/old-page?x=1" all become
     * "/old-page" — the one form lookups compare against.
     */
    public static function normalizePath(string $value): string
    {
        $value = trim($value);

        if (preg_match('#^https?://#i', $value)) {
            $value = (string) parse_url($value, PHP_URL_PATH);
        }

        $value = explode('?', $value, 2)[0];
        $value = explode('#', $value, 2)[0];
        $value = '/'.trim(rawurldecode($value), '/');

        return mb_strtolower($value);
    }

    /**
     * The redirect for this request, or null to let the 404 stand.
     */
    public static function responseFor(Request $request): ?RedirectResponse
    {
        $path = self::normalizePath($request->getPathInfo());

        $map = Cache::rememberForever(self::CACHE_KEY, fn (): array => self::query()
            ->where('is_active', true)
            ->get(['id', 'from_path', 'to_url', 'status_code'])
            ->keyBy('from_path')
            ->map(fn (self $redirect) => [
                'id' => $redirect->id,
                'to' => $redirect->to_url,
                'code' => $redirect->status_code,
            ])
            ->all());

        $match = $map[$path] ?? null;

        if ($match === null || blank($match['to'])) {
            return null;
        }

        $target = $match['to'];

        // A site-relative target keeps the visitor on whichever domain they
        // came in on.
        if (! preg_match('#^https?://#i', $target)) {
            $target = url('/'.ltrim($target, '/'));
        }

        // Never bounce a URL onto itself.
        if (self::normalizePath($target) === $path && parse_url($target, PHP_URL_HOST) === $request->getHost()) {
            return null;
        }

        // Counted with a plain query so the model's saved() hook — and the
        // cache flush it triggers — stays out of every redirected request.
        self::query()->whereKey($match['id'])->update([
            'hits' => DB::raw('hits + 1'),
            'last_hit_at' => now(),
        ]);

        return redirect()->away($target, (int) $match['code']);
    }
}
