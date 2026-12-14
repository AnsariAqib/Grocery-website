<?php

namespace App\Support;

use App\Models\Setting;
use Illuminate\Http\Request;

/**
 * The head every crawler reads.
 *
 * This site has no server-side rendering: the Vue pages are built in the
 * browser, so a title or an og: tag set from a page component arrives long
 * after WhatsApp, Facebook or a plain crawler has already read the document.
 * Everything here is therefore assembled in PHP and printed by
 * app.blade.php — from the same `meta` prop every controller already passes,
 * plus the site settings the admin can edit.
 */
class Seo
{
    public const SITE_NAME = 'VIZORA FOODS';

    public const DEFAULT_TITLE = 'Fresh Groceries & Pure Spices | Home - VIZORA FOODS';

    public const DEFAULT_DESCRIPTION = 'Shop fresh groceries, pure spices, dairy, and bulk B2B supplies in Surat from VIZORA FOODS. Trusted quality since 1984 with fast doorstep delivery. Order now!';

    /** Fallback share image (1200x630 WebP), used until one is set in Site Settings. */
    public const DEFAULT_IMAGE = 'assets/og-banner.webp';

    /**
     * Fallback SEO titles & descriptions for routes that do not inject `meta`.
     *
     * @var array<string, array{title: string, description: string}>
     */
    private const PAGE_META = [
        'PrivacyPolicy' => [
            'title' => 'Customer Data Privacy | Privacy Policy - VIZORA FOODS',
            'description' => 'Read the VIZORA FOODS privacy policy to learn how we collect, protect, and use your order, account, and inquiry information responsibly. Contact us anytime!',
        ],
        'TermsAndConditions' => [
            'title' => 'Website & Order Rules | Terms & Use - VIZORA FOODS',
            'description' => 'Review VIZORA FOODS terms and conditions covering online orders, pricing, payments, delivery, and B2B supply across Surat and Gujarat. Read before ordering!',
        ],
        'ReturnRefundPolicy' => [
            'title' => 'Easy Returns & Refunds | Return Policy - VIZORA FOODS',
            'description' => 'Learn about VIZORA FOODS 24-hour return reporting, replacement eligibility, and 5-7 day refund timelines for grocery orders in Surat. Shop with confidence!',
        ],
        'Cart' => [
            'title' => 'Your Shopping Cart | Order Review - VIZORA FOODS',
            'description' => 'Review your selected groceries, spices, and daily essentials in your VIZORA FOODS cart and proceed to fast checkout in Surat. Complete your order today!',
        ],
        'Checkout' => [
            'title' => 'Secure Order Checkout | Payment - VIZORA FOODS',
            'description' => 'Complete your VIZORA FOODS grocery order with Cash on Delivery or secure Razorpay online payment across Surat and Gujarat. Place your order today!',
        ],
        'Account' => [
            'title' => 'My Orders & Profile | Customer Account - VIZORA FOODS',
            'description' => 'Manage your VIZORA FOODS account profile, track order status, and review past grocery orders in Surat. Sign in to view your account details!',
        ],
    ];

    /** @var array<int, string> */
    private const NOINDEX_COMPONENTS = ['Cart', 'Checkout', 'Account'];

    /**
     * Query keys that name a page rather than a visitor's own narrowing.
     *
     * /products?category=Grocery is a page worth indexing on its own;
     * /products?search=atta&sort=low-high is the same page seen through one
     * visitor's filters, and every combination of those would otherwise look
     * like a separate URL with duplicate content.
     */
    private const CANONICAL_QUERY = ['segment', 'category', 'variety'];

    /**
     * Everything app.blade.php prints, for one request.
     *
     * @param  array<string, mixed>  $page  the Inertia page array
     * @return array<string, mixed>
     */
    public static function forPage(array $page, Request $request): array
    {
        $props = $page['props'] ?? [];
        $component = (string) ($page['component'] ?? '');
        $meta = is_array($props['meta'] ?? null) ? $props['meta'] : [];
        $fallback = self::PAGE_META[$component] ?? [];

        $title = trim((string) ($meta['title'] ?? ''))
            ?: ($fallback['title'] ?? self::setting('seo_default_title', self::DEFAULT_TITLE));
        $description = trim((string) ($meta['description'] ?? ''))
            ?: ($fallback['description'] ?? self::setting('seo_default_description', self::DEFAULT_DESCRIPTION));

        $configuredOg = self::setting('seo_og_image', '');
        if (in_array(ltrim($configuredOg, '/'), ['', 'assets/logo.png', 'assets/logo.webp'], true)) {
            $configuredOg = self::DEFAULT_IMAGE;
        }

        return [
            'title' => self::trim($title, 60),
            'description' => self::trim($description, 160),
            'canonical' => self::canonical($request),
            // A page may name its own picture — a product page hands over the
            // product's photo, which is what a shared link should show rather
            // than the shop's logo. Everything else falls back to the site
            // image set in Site Settings.
            'image' => self::imageUrl(
                trim((string) ($meta['image'] ?? '')) ?: $configuredOg
            ),
            'robots' => self::robots($request, $component),
            'siteName' => self::setting('brand_name', '') ?: self::setting('business_legal_name', self::SITE_NAME),
            'verification' => self::setting('seo_google_verification', ''),
            'jsonLd' => self::jsonLd($page, $request),
        ];
    }

    /**
     * The one URL this page should be indexed under.
     *
     * Built rather than taken from the request so that the filters, the search
     * box and the sort order all fold back onto the page they belong to.
     */
    private static function canonical(Request $request): string
    {
        $kept = [];

        foreach (self::CANONICAL_QUERY as $key) {
            $value = $request->query($key);

            if (is_string($value) && trim($value) !== '' && strtolower($value) !== 'all') {
                $kept[$key] = $value;
            }
        }

        $url = self::url($request->getPathInfo());

        return $kept === [] ? $url : $url.'?'.http_build_query($kept);
    }

    /**
     * A results page is not a page — it is one visitor's question, and a
     * thousand of them in the index only compete with the real pages. Followed
     * either way, so the products it lists still get crawled.
     */
    private static function robots(Request $request, string $component = ''): string
    {
        if (in_array($component, self::NOINDEX_COMPONENTS, true)) {
            return 'noindex, follow';
        }

        return filled($request->query('search')) ? 'noindex, follow' : 'index, follow';
    }

    /**
     * An absolute URL for a path, with the home page written the one way.
     *
     * `url('/')` drops the trailing slash, which would leave the sitemap
     * pointing at a URL the canonical tag spells differently.
     */
    public static function url(string $path): string
    {
        return $path === '/' ? rtrim(url('/'), '/').'/' : url($path);
    }

    /**
     * Same three rules as {@see HasMediaUrl}: an absolute URL and a shipped
     * `/assets/...` path are used as they are, anything else is an upload.
     */
    public static function imageUrl(?string $path): string
    {
        return MediaPath::resolveUrl($path) ?? asset(self::DEFAULT_IMAGE);
    }

    /**
     * Structured data: who the business is, and — on the stores page — where
     * each of its outlets is.
     *
     * @param  array<string, mixed>  $page
     * @return array<int, array<string, mixed>>
     */
    private static function jsonLd(array $page, Request $request): array
    {
        $graph = [self::organization(), self::localBusiness(), self::website()];

        $component = (string) ($page['component'] ?? '');
        $props = $page['props'] ?? [];
        $stores = $props['stores'] ?? null;

        if ($component === 'Stores' && is_array($stores) && $stores !== []) {
            $graph[] = self::storeList($stores);
        }

        if ($component === 'Product' && is_array($props['product'] ?? null)) {
            $graph[] = self::productSchema($props['product'], $request);
        }

        $breadcrumbs = self::pageBreadcrumbs($component, $props, $request);
        if ($breadcrumbs !== null) {
            $graph[] = $breadcrumbs;
        }

        return $graph;
    }

    /**
     * LocalBusiness / GroceryStore schema for local search visibility.
     *
     * @return array<string, mixed>
     */
    private static function localBusiness(): array
    {
        $settings = Setting::map();
        $phone = self::phone($settings['phone_primary'] ?? '');

        return array_filter([
            '@context' => 'https://schema.org',
            '@type' => ['GroceryStore', 'LocalBusiness'],
            '@id' => url('/').'#localbusiness',
            'name' => self::SITE_NAME,
            'url' => url('/'),
            'image' => asset(self::DEFAULT_IMAGE),
            'telephone' => $phone,
            'email' => $settings['email_primary'] ?? null,
            'priceRange' => '₹₹',
            'address' => [
                '@type' => 'PostalAddress',
                'streetAddress' => $settings['address_full'] ?? 'Surat, Gujarat, India',
                'addressLocality' => 'Surat',
                'addressRegion' => 'Gujarat',
                'addressCountry' => 'IN',
            ],
            'openingHoursSpecification' => [
                '@type' => 'OpeningHoursSpecification',
                'dayOfWeek' => ['Monday', 'Tuesday', 'Wednesday', 'Thursday', 'Friday', 'Saturday', 'Sunday'],
                'opens' => '08:00',
                'closes' => '22:00',
            ],
        ], fn ($value) => $value !== null && $value !== '');
    }

    /**
     * Product structured data for individual product detail pages.
     *
     * @param  array<string, mixed>  $product
     * @return array<string, mixed>
     */
    private static function productSchema(array $product, Request $request): array
    {
        $priceRaw = preg_replace('/[^0-9.]/', '', (string) ($product['price'] ?? ''));
        $offer = [
            '@type' => 'Offer',
            'url' => self::canonical($request),
            'priceCurrency' => 'INR',
            'availability' => 'https://schema.org/InStock',
        ];
        if ($priceRaw !== '' && empty($product['priceOnRequest'])) {
            $offer['price'] = $priceRaw;
        }

        return array_filter([
            '@context' => 'https://schema.org',
            '@type' => 'Product',
            'name' => $product['name'] ?? '',
            'description' => $product['description'] ?? self::DEFAULT_DESCRIPTION,
            'image' => filled($product['image'] ?? null) ? self::imageUrl((string) $product['image']) : asset(self::DEFAULT_IMAGE),
            'sku' => $product['sku'] ?? null,
            'brand' => filled($product['brand'] ?? null) ? ['@type' => 'Brand', 'name' => $product['brand']] : null,
            'category' => $product['category'] ?? null,
            'offers' => $offer,
        ], fn ($value) => $value !== null && $value !== '');
    }

    /**
     * BreadcrumbList schema across public subpages.
     *
     * @param  array<string, mixed>  $props
     * @return array<string, mixed>|null
     */
    private static function pageBreadcrumbs(string $component, array $props, Request $request): ?array
    {
        if ($component === 'Products' && filled($request->query('category'))) {
            return self::breadcrumbs($request);
        }

        $trail = [['name' => 'Home', 'url' => self::url('/')]];

        if ($component === 'Product' && is_array($props['trail'] ?? null) && is_array($props['product'] ?? null)) {
            $t = $props['trail'];
            if (filled($t['categoryLabel'] ?? null) && filled($t['categoryHref'] ?? null)) {
                $trail[] = ['name' => $t['categoryLabel'], 'url' => self::url($t['categoryHref'])];
            }
            if (filled($t['category'] ?? null) && filled($t['categoryProductsHref'] ?? null)) {
                $trail[] = ['name' => $t['category'], 'url' => self::url($t['categoryProductsHref'])];
            }
            $trail[] = ['name' => (string) ($props['product']['name'] ?? 'Product'), 'url' => self::canonical($request)];
        } else {
            $staticMap = [
                'About' => ['About Us', '/about'],
                'Stores' => ['Our Stores', '/stores'],
                'Categories' => ['Categories', '/categories'],
                'B2bCategories' => ['B2B Categories', '/b2b-categories'],
                'Products' => ['Products', '/products'],
                'Contact' => ['Contact Us', '/contact'],
                'PrivacyPolicy' => ['Privacy Policy', '/privacy-policy'],
                'TermsAndConditions' => ['Terms & Conditions', '/terms-and-conditions'],
                'ReturnRefundPolicy' => ['Return & Refund Policy', '/return-refund-policy'],
            ];

            if (! isset($staticMap[$component])) {
                return null;
            }

            [$label, $path] = $staticMap[$component];
            $trail[] = ['name' => $label, 'url' => self::url($path)];
        }

        return [
            '@context' => 'https://schema.org',
            '@type' => 'BreadcrumbList',
            'itemListElement' => array_map(fn (array $crumb, int $index) => [
                '@type' => 'ListItem',
                'position' => $index + 1,
                'name' => $crumb['name'],
                'item' => $crumb['url'],
            ], $trail, array_keys($trail)),
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private static function organization(): array
    {
        $settings = Setting::map();

        $phones = array_values(array_filter([
            self::phone($settings['phone_primary'] ?? ''),
            self::phone($settings['phone_secondary'] ?? ''),
        ]));

        $socials = array_values(array_filter([
            $settings['social_facebook'] ?? '',
            $settings['social_instagram'] ?? '',
            $settings['social_linkedin'] ?? '',
        ], fn ($url) => filled($url) && $url !== '#'));

        $brandName = trim((string) ($settings['brand_name'] ?? '')) ?: trim((string) ($settings['business_legal_name'] ?? '')) ?: self::SITE_NAME;
        $logoPath = trim((string) ($settings['brand_logo'] ?? ''));
        $logoUrl = $logoPath !== '' ? asset('uploads/'.ltrim($logoPath, '/')) : asset(self::DEFAULT_IMAGE);

        $data = [
            '@context' => 'https://schema.org',
            '@type' => 'Organization',
            '@id' => url('/').'#organization',
            'name' => $settings['business_legal_name'] ?? $brandName,
            'alternateName' => $brandName,
            'url' => url('/'),
            'logo' => $logoUrl,
            'image' => asset(self::DEFAULT_IMAGE),
            'description' => self::setting('seo_default_description', self::DEFAULT_DESCRIPTION),
            'foundingDate' => $settings['business_established'] ?? null,
            'email' => $settings['email_primary'] ?? null,
            'telephone' => $phones[0] ?? null,
            'areaServed' => $settings['business_service_area'] ?? null,
            'address' => [
                '@type' => 'PostalAddress',
                'streetAddress' => $settings['address_full'] ?? ($settings['address_short'] ?? null),
                'addressLocality' => $settings['address_footer'] ?? ($settings['address_short'] ?? null),
                'addressCountry' => 'IN',
            ],
        ];

        if (count($phones) > 1) {
            $data['contactPoint'] = array_map(fn (string $number) => [
                '@type' => 'ContactPoint',
                'telephone' => $number,
                'contactType' => 'customer service',
                'areaServed' => 'IN',
            ], $phones);
        }

        if ($socials !== []) {
            $data['sameAs'] = $socials;
        }

        return array_filter($data, fn ($value) => $value !== null && $value !== '');
    }

    /**
     * Tells a search engine the site has its own catalogue search, which is
     * what a "search this site" box in the results is built from.
     *
     * @return array<string, mixed>
     */
    private static function website(): array
    {
        return [
            '@context' => 'https://schema.org',
            '@type' => 'WebSite',
            '@id' => url('/').'#website',
            'url' => url('/'),
            'name' => self::SITE_NAME,
            'publisher' => ['@id' => url('/').'#organization'],
            'potentialAction' => [
                '@type' => 'SearchAction',
                'target' => [
                    '@type' => 'EntryPoint',
                    'urlTemplate' => url('/products').'?search={search_term_string}',
                ],
                'query-input' => 'required name=search_term_string',
            ],
        ];
    }

    /**
     * Each outlet as its own business, which is what puts a chain's branches
     * on the map rather than only its head office.
     *
     * @param  array<int, array<string, mixed>>  $stores
     * @return array<string, mixed>
     */
    private static function storeList(array $stores): array
    {
        $items = [];

        foreach (array_values($stores) as $index => $store) {
            if (! is_array($store) || blank($store['name'] ?? null)) {
                continue;
            }

            $items[] = [
                '@type' => 'ListItem',
                'position' => $index + 1,
                'item' => array_filter([
                    '@type' => 'GroceryStore',
                    'name' => $store['name'],
                    // The props carry a site-relative path; structured data
                    // only counts an absolute one.
                    'image' => filled($store['image'] ?? null) ? self::imageUrl($store['image']) : null,
                    'telephone' => self::phone((string) ($store['phone'] ?? '')),
                    'email' => $store['email'] ?? null,
                    'hasMap' => $store['mapUrl'] ?? null,
                    'parentOrganization' => ['@id' => url('/').'#organization'],
                    'address' => [
                        '@type' => 'PostalAddress',
                        'streetAddress' => $store['address'] ?? null,
                        'addressLocality' => 'Surat',
                        'addressRegion' => 'Gujarat',
                        'addressCountry' => 'IN',
                    ],
                ], fn ($value) => $value !== null && $value !== ''),
            ];
        }

        return [
            '@context' => 'https://schema.org',
            '@type' => 'ItemList',
            'name' => 'Our stores and outlets',
            'itemListElement' => $items,
        ];
    }

    /**
     * The trail the catalogue page already draws on screen, in the form Google
     * prints under a result instead of the bare URL.
     *
     * @return array<string, mixed>
     */
    private static function breadcrumbs(Request $request): array
    {
        $segment = strtolower((string) $request->query('segment'));
        $isB2b = str_contains($segment, 'b2b');
        $category = trim((string) $request->query('category'));
        $variety = trim((string) $request->query('variety'));

        $trail = [
            ['name' => 'Home', 'url' => self::url('/')],
            [
                'name' => $isB2b ? 'B2B Categories' : 'Store Categories',
                'url' => self::url($isB2b ? '/b2b-categories' : '/categories'),
            ],
        ];

        $categoryUrl = self::url('/products').'?'.http_build_query(array_filter([
            'segment' => $isB2b ? 'b2b' : 'retail',
            'category' => $category,
        ]));

        $trail[] = ['name' => $category, 'url' => $categoryUrl];

        if (filled($variety)) {
            $trail[] = ['name' => $variety, 'url' => $categoryUrl.'&variety='.rawurlencode($variety)];
        }

        return [
            '@context' => 'https://schema.org',
            '@type' => 'BreadcrumbList',
            'itemListElement' => array_map(fn (array $crumb, int $index) => [
                '@type' => 'ListItem',
                'position' => $index + 1,
                'name' => $crumb['name'],
                'item' => $crumb['url'],
            ], $trail, array_keys($trail)),
        ];
    }

    /**
     * One dialable number in international form.
     *
     * Settings hold bare ten-digit numbers and a store row often lists two in
     * the same cell ("9099081400 / 9099081409"); structured data wants a single
     * number, so the first one is taken and given its country code.
     */
    private static function phone(string $number): ?string
    {
        $cleaned = preg_replace('/[\s\-()]+/', '', trim($number)) ?? '';
        $first = preg_split('#[/,;|&]+#', $cleaned, -1, PREG_SPLIT_NO_EMPTY)[0] ?? '';
        $digits = preg_replace('/[^0-9+]/', '', $first) ?? '';

        if ($digits === '' || $digits === '+') {
            return null;
        }

        if (str_starts_with($digits, '+')) {
            return $digits;
        }

        return strlen($digits) === 10 ? '+91'.$digits : '+'.$digits;
    }

    /**
     * Sanitized analytics configuration for app.blade.php.
     *
     * @return array{enabled: bool, ga4Id: string, gtmId: string, metaPixelId: string, customHead: string, customBody: string}
     */
    public static function analytics(): array
    {
        if (! Setting::bool('analytics_enabled', false)) {
            return [
                'enabled' => false,
                'ga4Id' => '',
                'gtmId' => '',
                'metaPixelId' => '',
                'customHead' => '',
                'customBody' => '',
            ];
        }

        $ga4 = strtoupper(trim((string) Setting::val('analytics_ga4_id', '')));
        $gtm = strtoupper(trim((string) Setting::val('analytics_gtm_id', '')));
        $pixel = trim((string) Setting::val('analytics_meta_pixel_id', ''));

        return [
            'enabled' => true,
            'ga4Id' => preg_match('/^G-[A-Z0-9]+$/', $ga4) ? $ga4 : '',
            'gtmId' => preg_match('/^GTM-[A-Z0-9]+$/', $gtm) ? $gtm : '',
            'metaPixelId' => preg_match('/^[0-9]+$/', $pixel) ? $pixel : '',
            'customHead' => trim((string) Setting::val('analytics_custom_head_scripts', '')),
            'customBody' => trim((string) Setting::val('analytics_custom_body_scripts', '')),
        ];
    }

    private static function setting(string $key, string $default): string
    {
        $value = trim((string) Setting::val($key, ''));

        return $value !== '' ? $value : $default;
    }

    /** Search results cut a description off anyway; cut it on a word. */
    private static function trim(string $text, int $limit): string
    {
        $text = trim(preg_replace('/\s+/', ' ', strip_tags($text)) ?? '');

        if (mb_strlen($text) <= $limit) {
            return $text;
        }

        return rtrim(mb_substr($text, 0, mb_strrpos(mb_substr($text, 0, $limit), ' ') ?: $limit), ' ,.–-').'…';
    }
}
