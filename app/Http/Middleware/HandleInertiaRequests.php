<?php

namespace App\Http\Middleware;

use App\Models\Catalogue;
use App\Models\Category;
use App\Models\PromoPopup;
use App\Models\Setting;
use App\Services\OrderPricingService;
use App\Support\Seo;
use Closure;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Inertia\Middleware;

class HandleInertiaRequests extends Middleware
{
    /**
     * On a full page load app.blade.php prints the SEO head. An Inertia visit
     * gets JSON instead and never runs that template, so the finished head is
     * attached here as `seoHead` and resources/js/app.js applies it — the
     * same title, description, canonical and share tags either way.
     *
     * Skipped for partial reloads, which carry only a few props and would
     * otherwise compute the head of a page missing its own `meta`.
     */
    public function handle(Request $request, Closure $next)
    {
        $response = parent::handle($request, $next);

        if (
            $response instanceof JsonResponse
            && $response->headers->get('X-Inertia') === 'true'
            && ! $request->headers->has('X-Inertia-Partial-Data')
        ) {
            try {
                // Decoded twice on purpose: as objects to write back (so an
                // empty `{}` prop stays an object, not `[]`), and as arrays
                // for Seo to read.
                $page = $response->getData();

                if (is_object($page) && isset($page->component, $page->props) && is_object($page->props)) {
                    $seo = Seo::forPage(json_decode($response->getContent(), true), $request);
                    $page->props->seoHead = Seo::clientHead($seo);
                    $response->setData($page);
                }
            } catch (\Throwable) {
                // A head that failed to build is not worth breaking the visit.
            }
        }

        return $response;
    }

    /**
     * Site-wide content every page needs. Sharing it here keeps the chrome
     * components (top bar, footer, contact band, WhatsApp button) dynamic
     * without every controller having to pass the same props.
     */
    public function share(Request $request): array
    {
        $settings = Setting::map();

        $primary = $settings['phone_primary'] ?? '';
        $secondary = $settings['phone_secondary'] ?? '';

        return array_merge(parent::share($request), [
            'site' => [
                // Stamped with the file's own mtime. The logo was replaced with
                // a transparent version, but the URL never changed, so browsers
                // went on showing the old one — a white square behind the
                // emblem, which is plain to see against the navy footer.
                'logoUrl' => $this->resolveBrandLogo($settings['brand_logo'] ?? null) ?: $this->logoUrl(),
                'brandName' => $settings['brand_name'] ?? ($settings['business_legal_name'] ?? 'VIZORA'),
                'brandTagline' => $settings['brand_tagline'] ?? '',
                'showLogoImage' => Setting::bool('show_logo_image', false),
                'businessLegalName' => $settings['business_legal_name'] ?? '',
                'businessGst' => $settings['business_gst'] ?? '',
                'businessEstablished' => $settings['business_established'] ?? '',
                'businessServiceArea' => $settings['business_service_area'] ?? '',
                'businessWorkingDays' => $settings['business_working_days'] ?? '',
                'announcement' => [
                    'enabled' => Setting::bool('announcement_enabled', true),
                    'bgColor' => $settings['announcement_bg_color'] ?? '#1A0E07',
                    'items' => array_values(array_filter([
                        $settings['announcement_item_1'] ?? '',
                        $settings['announcement_item_2'] ?? '',
                        $settings['announcement_item_3'] ?? '',
                    ], fn ($v) => trim((string) $v) !== '')),
                ],
                'phonePrimary' => $primary,
                'phoneSecondary' => $secondary,
                'phoneDisplay' => Setting::phoneDisplay(),
                'emailPrimary' => $settings['email_primary'] ?? '',
                'emailSecondary' => $settings['email_secondary'] ?? '',
                'addressShort' => $settings['address_short'] ?? '',
                'addressFooter' => $settings['address_footer'] ?? '',
                'addressFull' => $settings['address_full'] ?? '',
                'storeHours' => $settings['store_hours'] ?? '',
                'footerTagline' => $settings['footer_tagline'] ?? '',
                // Null where the admin has not filled one in, so the icon is
                // left off rather than sitting there doing nothing when it is
                // clicked.
                'social' => [
                    'facebook' => $this->socialUrl($settings['social_facebook'] ?? '', 'https://www.facebook.com/'),
                    'instagram' => $this->socialUrl($settings['social_instagram'] ?? '', 'https://www.instagram.com/'),
                    'youtube' => $this->socialUrl($settings['social_youtube'] ?? '', 'https://www.youtube.com/'),
                    'linkedin' => $this->socialUrl($settings['social_linkedin'] ?? '', 'https://www.linkedin.com/company/'),
                ],
            ],
            // The footer's two category columns. Read from the catalogue so a
            // renamed or retired category is not left as a dead link at the
            // bottom of every page.
            'footerCategories' => $this->footerCategories(),
            'whatsapp' => [
                'enabled' => Setting::bool('whatsapp_enabled'),
                'number' => $settings['whatsapp_number'] ?? '',
                'message' => $settings['whatsapp_message'] ?? '',
                'url' => $this->whatsappUrl($settings),
            ],
            'catalogues' => $this->catalogues(),
            // The clock the storefront retires scheduled content against.
            // Visitor devices can be minutes or days off, so useLiveSchedule
            // measures the browser against this rather than trusting it.
            'serverTime' => now()->toIso8601String(),
            // Shared rather than per-controller: a popup can be scoped to any
            // page, and PromoPopup::forPage() already decides whether this one
            // qualifies. Null on every page it does not apply to.
            'promoPopup' => $this->promoPopup($request),
            'pricing' => app(OrderPricingService::class)->getConfig(),
            'auth' => [
                'user' => $request->user() ? [
                    'id' => $request->user()->id,
                    'name' => $request->user()->name,
                    'email' => $request->user()->email,
                ] : null,
            ],
        ]);
    }

    /**
     * A social link the browser can actually follow, or null so the icon is
     * left off the page entirely.
     *
     * The admin might paste a whole profile URL or type just the handle; "#"
     * is what the seeder leaves behind for a page that does not exist yet.
     */
    private function socialUrl(string $value, string $base): ?string
    {
        $value = trim($value);

        if ($value === '' || $value === '#') {
            return null;
        }

        if (str_starts_with($value, 'http://') || str_starts_with($value, 'https://')) {
            return $value;
        }

        if (str_starts_with($value, 'www.')) {
            return 'https://'.$value;
        }

        // A bare handle, with or without the @ people habitually type first.
        return $base.ltrim($value, '@/');
    }

    /**
     * The category links in the footer, one column per side of the business.
     *
     * Capped rather than listing everything: the footer is a shortcut to the
     * busiest aisles, and both category pages already show the full set.
     *
     * @return array<string, array<int, array{name: string, icon: string, href: string}>>
     */
    private function footerCategories(): array
    {
        $categories = Category::active()->ordered()->get(['id', 'name', 'type', 'icon']);

        $columns = [];

        foreach ([Category::TYPE_STORE => 'retail', Category::TYPE_B2B => 'b2b'] as $type => $segment) {
            $columns[$type] = $categories
                ->where('type', $type)
                ->take(6)
                ->map(fn (Category $category) => [
                    'name' => $category->name,
                    'icon' => $category->icon ?: 'fa-tag',
                    'href' => '/products?segment='.$segment.'&category='.rawurlencode($category->name),
                ])
                ->values()
                ->all();
        }

        return $columns;
    }

    /**
     * The logo with a version on the end, so a replaced file is actually
     * fetched rather than served from a year-old cache. Same trick the admin
     * panel uses for its stylesheet.
     */
    private function logoUrl(): string
    {
        $path = public_path('assets/vizora-logo.jpg');
        $version = is_file($path) ? filemtime($path) : null;

        return asset('assets/vizora-logo.jpg').($version ? '?v='.$version : '');
    }

    /**
     * Route name -> Inertia page, so a popup scoped to "Offers" in the admin
     * matches /promotions. share() runs before Inertia has resolved the
     * component, which is why this maps the route rather than reading it.
     */
    private const ROUTE_PAGES = [
        'home' => 'Home',
        'about' => 'About',
        'stores' => 'Stores',
        'categories' => 'Categories',
        'b2b-categories' => 'B2bCategories',
        'products' => 'Products',
        'promotions' => 'Promotions',
        'contact' => 'Contact',
    ];

    /**
     * The single popup due on this page, if any. Only GET page loads get one —
     * a form post should never come back with an interstitial.
     */
    private function promoPopup(Request $request): ?array
    {
        if (! $request->isMethod('GET')) {
            return null;
        }

        $page = self::ROUTE_PAGES[$request->route()?->getName()] ?? null;

        return PromoPopup::forPage($page)?->toStorefrontArray();
    }

    /**
     * The master catalogue behind each download button, keyed by type. A null
     * entry means nothing is uploaded yet — the storefront then opens the
     * "coming soon" modal instead of downloading.
     */
    private function catalogues(): array
    {
        $rows = Catalogue::active()
            ->ordered()
            ->whereNotNull('file')
            ->get()
            ->groupBy('type');

        $props = [];

        foreach (array_keys(Catalogue::TYPES) as $type) {
            // First active row of that type wins, matching Catalogue::forType().
            $catalogue = $rows->get($type)?->first();

            $props[$type] = $catalogue === null ? null : [
                'title' => $catalogue->title,
                'description' => $catalogue->description,
                'url' => $catalogue->file_url,
                'downloadUrl' => route('catalogue.download', $type),
                'size' => $catalogue->file_size_label,
            ];
        }

        return $props;
    }

    private function resolveBrandLogo(?string $path): ?string
    {
        $url = \App\Support\MediaPath::resolveUrl($path);
        if ($url === null) {
            return null;
        }

        $rel = ltrim((string) parse_url($url, PHP_URL_PATH), '/');
        if ($rel !== '' && is_file(public_path($rel))) {
            return $url.'?v='.filemtime(public_path($rel));
        }

        return $url;
    }

    private function whatsappUrl(array $settings): ?string
    {
        $number = preg_replace('/\D/', '', $settings['whatsapp_number'] ?? '');

        if ($number === '') {
            return null;
        }

        if (strlen($number) === 10) {
            $number = '91'.$number;
        }

        $message = $settings['whatsapp_message'] ?? '';

        return 'https://wa.me/'.$number.($message ? '?text='.rawurlencode($message) : '');
    }
}
