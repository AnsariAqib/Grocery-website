<?php

namespace App\Support;

use App\Models\Product;
use App\Models\SeoPage;
use App\Models\Setting;
use Illuminate\Http\Request;

/**
 * The head every crawler reads.
 *
 * This site has no server-side rendering: the Vue pages are built in the
 * browser, so a title or an og: tag set from a page component arrives long
 * after WhatsApp, Facebook or a plain crawler has already read the document.
 * Everything here is therefore assembled in PHP and printed by
 * app.blade.php — and handed to the browser as `seoHead` on every Inertia
 * visit so the tab title and tags follow the visitor around the SPA too.
 *
 * Where each value comes from, first match wins:
 *   1. SEO -> Page SEO in the admin (per page), or the product's own SEO
 *      fields (per product);
 *   2. the `meta` prop the page's controller passes;
 *   3. PAGE_META below, for pages with no controller of their own;
 *   4. SEO -> SEO & Analytics site defaults.
 */
class Seo
{
    public const SITE_NAME = 'VIZORA FOODS';

    public const DEFAULT_TITLE = 'Premium Masala Powders & Marination Masala Online | VIZORA FOODS';

    /** Used when neither the page nor SEO & Analytics names its own keywords. */
    public const DEFAULT_KEYWORDS = 'masala powder online, marination masala, dehydrated masala, whole spices, red chilli powder, coriander powder, onion powder, garlic powder, VIZORA FOODS';

    public const DEFAULT_DESCRIPTION = 'Buy VIZORA marination masalas, onion, garlic & tomato powders, red chilli, coriander and whole spices online. Hygienically packed, delivered to your door.';

    /** Fallback share image (1200x630 WebP), used until one is set in Site Settings. */
    public const DEFAULT_IMAGE = 'assets/og-banner.webp';

    /** Google shows roughly this much of a title before cutting it. */
    private const TITLE_LIMIT = 70;

    private const DESCRIPTION_LIMIT = 160;

    /** schema.org business types the admin can choose from. */
    public const BUSINESS_TYPES = [
        'Store' => 'Store (general retail)',
        'GroceryStore' => 'Grocery store',
        'WholesaleStore' => 'Wholesale store',
        'FoodEstablishment' => 'Food business',
        'LocalBusiness' => 'Local business (generic)',
    ];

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
            'description' => 'Review VIZORA FOODS terms and conditions covering online orders, pricing, payments, delivery and B2B supply. Read before ordering!',
        ],
        'ReturnRefundPolicy' => [
            'title' => 'Easy Returns & Refunds | Return Policy - VIZORA FOODS',
            'description' => 'Learn about VIZORA FOODS 24-hour return reporting, replacement eligibility, and 5-7 day refund timelines for your orders. Shop with confidence!',
        ],
        'TrackOrder' => [
            'title' => 'Track Your Order | Live Delivery Status - VIZORA FOODS',
            'description' => 'Track your VIZORA FOODS order in real time with your order number or Delhivery AWB and phone number. See packing, shipping and delivery updates.',
        ],
        'Cart' => [
            'title' => 'Your Shopping Cart | Order Review - VIZORA FOODS',
            'description' => 'Review the masalas and spices in your VIZORA FOODS cart and proceed to fast, secure checkout. Complete your order today!',
        ],
        'Checkout' => [
            'title' => 'Secure Order Checkout | Payment - VIZORA FOODS',
            'description' => 'Complete your VIZORA FOODS order with Cash on Delivery or secure Razorpay online payment. Place your order today!',
        ],
        'Account' => [
            'title' => 'My Orders & Profile | Customer Account - VIZORA FOODS',
            'description' => 'Manage your VIZORA FOODS account profile, track order status, and review past orders. Sign in to view your account details!',
        ],
    ];

    /** Private to one customer — never indexed, whatever the admin sets. */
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
        $override = self::pageOverride($component, $request);

        $title = ($override['title'] ?? '')
            ?: trim((string) ($meta['title'] ?? ''))
            ?: ($fallback['title'] ?? self::setting('seo_default_title', self::DEFAULT_TITLE));

        $description = ($override['description'] ?? '')
            ?: trim((string) ($meta['description'] ?? ''))
            ?: ($fallback['description'] ?? self::setting('seo_default_description', self::DEFAULT_DESCRIPTION));

        $configuredOg = self::setting('seo_og_image', '');
        if (in_array(ltrim($configuredOg, '/'), ['', 'assets/logo.png', 'assets/logo.webp'], true)) {
            $configuredOg = self::DEFAULT_IMAGE;
        }

        $twitter = ltrim(self::setting('seo_twitter_handle', ''), '@');

        return [
            'title' => self::trim($title, self::TITLE_LIMIT),
            'description' => self::trim($description, self::DESCRIPTION_LIMIT),
            'keywords' => self::trim(
                ($override['keywords'] ?? '')
                    ?: trim((string) ($meta['keywords'] ?? ''))
                    ?: self::setting('seo_default_keywords', self::DEFAULT_KEYWORDS),
                500
            ),
            'canonical' => self::canonical($request),
            // A page may name its own picture — a product page hands over the
            // product's photo, which is what a shared link should show rather
            // than the shop's logo. Then the admin's per-page image, then the
            // site image from SEO & Analytics.
            'image' => self::imageUrl(
                trim((string) ($meta['image'] ?? '')) ?: (($override['image'] ?? '') ?: $configuredOg)
            ),
            'ogType' => $component === 'Product' ? 'product' : 'website',
            // A controller can also ask for noindex — the catalogue does for a
            // filter that matches no products, which is an empty page.
            'robots' => self::robots($request, $component, (bool) ($override['noindex'] ?? false) || ! empty($meta['noindex'])),
            'siteName' => self::brandName(),
            'twitterSite' => $twitter !== '' ? '@'.$twitter : '',
            'verification' => self::verificationTags(),
            'jsonLd' => self::jsonLd($page, $request),
        ];
    }

    /**
     * The part of forPage() the browser needs to keep the head in step on
     * an Inertia visit. Structured data is left out — crawlers only ever read
     * it from the first, server-rendered load.
     *
     * @param  array<string, mixed>  $seo
     * @return array<string, string>
     */
    public static function clientHead(array $seo): array
    {
        return [
            'title' => (string) $seo['title'],
            'description' => (string) $seo['description'],
            'keywords' => (string) $seo['keywords'],
            'canonical' => (string) $seo['canonical'],
            'image' => (string) $seo['image'],
            'robots' => (string) $seo['robots'],
            'ogType' => (string) $seo['ogType'],
        ];
    }

    /**
     * The admin's SEO -> Page SEO row for this page, if it applies.
     *
     * The products grid is one page only when unfiltered: /products?category=X
     * builds its own title from the category, and the "All Products" text
     * would be wrong for it.
     *
     * @return array<string, mixed>|null
     */
    private static function pageOverride(string $component, Request $request): ?array
    {
        if ($component === 'Products' && (filled($request->query('category')) || filled($request->query('variety')))) {
            return null;
        }

        try {
            return SeoPage::forComponent($component);
        } catch (\Throwable) {
            // Before the SEO migration has run the table does not exist yet;
            // the page still renders with its built-in text.
            return null;
        }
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

        return $kept === [] ? $url : $url.'?'.http_build_query($kept, '', '&', PHP_QUERY_RFC3986);
    }

    /**
     * A results page is not a page — it is one visitor's question, and a
     * thousand of them in the index only compete with the real pages. Followed
     * either way, so the products it lists still get crawled.
     */
    private static function robots(Request $request, string $component, bool $pageNoindex): string
    {
        // SEO & Analytics -> "Hide the whole site from search engines", for a
        // staging copy or a site that is not ready yet.
        if (Setting::bool('seo_noindex_site', false)) {
            return 'noindex, nofollow';
        }

        if (in_array($component, self::NOINDEX_COMPONENTS, true) || $pageNoindex) {
            return 'noindex, follow';
        }

        if (filled($request->query('search'))) {
            return 'noindex, follow';
        }

        // Lets Google show a large image preview and a full snippet, which is
        // what product and recipe-style results are built from.
        return 'index, follow, max-image-preview:large, max-snippet:-1, max-video-preview:-1';
    }

    /**
     * Ownership tags for every webmaster console the admin has filled in.
     *
     * @return array<string, string> meta name => content
     */
    private static function verificationTags(): array
    {
        $tags = [
            'google-site-verification' => 'seo_google_verification',
            'msvalidate.01' => 'seo_bing_verification',
            'yandex-verification' => 'seo_yandex_verification',
            'p:domain_verify' => 'seo_pinterest_verification',
            'facebook-domain-verification' => 'seo_facebook_verification',
        ];

        $out = [];

        foreach ($tags as $name => $key) {
            $value = self::verificationCode(self::setting($key, ''));

            if ($value !== '') {
                $out[$name] = $value;
            }
        }

        return $out;
    }

    /**
     * Admins often paste the whole `<meta name=".." content="..">` tag rather
     * than just the code. Take the content out of it either way.
     */
    public static function verificationCode(string $value): string
    {
        $value = trim($value);

        if (preg_match('/content\s*=\s*["\']([^"\']+)["\']/i', $value, $m)) {
            $value = $m[1];
        }

        return trim(strip_tags($value));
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

    /** The name the business trades under, as set in the admin. */
    public static function brandName(): string
    {
        return self::setting('brand_name', '') ?: self::setting('business_legal_name', self::SITE_NAME);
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

        if ($component === 'Home' && is_array($props['faqs'] ?? null) && $props['faqs'] !== []) {
            $faq = self::faqSchema($props['faqs']);
            if ($faq !== null) {
                $graph[] = $faq;
            }
        }

        $breadcrumbs = self::pageBreadcrumbs($component, $props, $request);
        if ($breadcrumbs !== null) {
            $graph[] = $breadcrumbs;
        }

        return $graph;
    }

    /**
     * LocalBusiness / GroceryStore schema for local search visibility — the
     * data behind the map pack and the business panel in Google results.
     * Every field comes from SEO & Analytics -> Local business.
     *
     * @return array<string, mixed>
     */
    private static function localBusiness(): array
    {
        $settings = Setting::map();
        $phone = self::phone($settings['phone_primary'] ?? '');

        $type = self::setting('seo_business_type', 'Store');
        if (! array_key_exists($type, self::BUSINESS_TYPES)) {
            $type = 'Store';
        }

        $opens = self::time(self::setting('seo_opening_time', '08:00'), '08:00');
        $closes = self::time(self::setting('seo_closing_time', '22:00'), '22:00');

        $lat = self::setting('seo_latitude', '');
        $lng = self::setting('seo_longitude', '');
        $geo = is_numeric($lat) && is_numeric($lng)
            ? ['@type' => 'GeoCoordinates', 'latitude' => (float) $lat, 'longitude' => (float) $lng]
            : null;

        return array_filter([
            '@context' => 'https://schema.org',
            '@type' => $type === 'LocalBusiness' ? 'LocalBusiness' : [$type, 'LocalBusiness'],
            '@id' => url('/').'#localbusiness',
            'name' => self::brandName(),
            'url' => url('/'),
            'image' => self::imageUrl(self::setting('seo_og_image', '') ?: self::DEFAULT_IMAGE),
            'logo' => self::logoUrl(),
            'telephone' => $phone,
            'email' => $settings['email_primary'] ?? null,
            'priceRange' => self::setting('seo_price_range', '₹₹'),
            'address' => array_filter([
                '@type' => 'PostalAddress',
                'streetAddress' => $settings['address_full'] ?? '',
                'addressLocality' => self::setting('seo_locality', ''),
                'addressRegion' => self::setting('seo_region', ''),
                'postalCode' => self::setting('seo_postal_code', ''),
                'addressCountry' => 'IN',
            ], fn ($value) => $value !== null && $value !== ''),
            'geo' => $geo,
            'openingHoursSpecification' => [
                '@type' => 'OpeningHoursSpecification',
                'dayOfWeek' => ['Monday', 'Tuesday', 'Wednesday', 'Thursday', 'Friday', 'Saturday', 'Sunday'],
                'opens' => $opens,
                'closes' => $closes,
            ],
            'sameAs' => self::socialProfiles() ?: null,
            'parentOrganization' => ['@id' => url('/').'#organization'],
        ], fn ($value) => $value !== null && $value !== '');
    }

    /**
     * Product structured data for individual product detail pages. A product
     * sold in several pack sizes is described as one AggregateOffer with its
     * price range, which is what Google prints as "₹49 – ₹199".
     *
     * @param  array<string, mixed>  $product
     * @return array<string, mixed>
     */
    private static function productSchema(array $product, Request $request): array
    {
        $url = self::canonical($request);

        $prices = collect(is_array($product['variants'] ?? null) ? $product['variants'] : [])
            ->filter(fn ($variant) => is_array($variant) && empty($variant['priceOnRequest']))
            ->map(fn (array $variant) => Product::parseNumericPrice($variant['price'] ?? null))
            ->filter(fn (int $price) => $price > 0)
            ->values();

        if ($prices->isEmpty() && empty($product['priceOnRequest'])) {
            $base = Product::parseNumericPrice($product['price'] ?? null);
            if ($base > 0) {
                $prices = collect([$base]);
            }
        }

        $offer = [
            '@type' => 'Offer',
            'url' => $url,
            'priceCurrency' => 'INR',
            'availability' => 'https://schema.org/InStock',
            'itemCondition' => 'https://schema.org/NewCondition',
            'seller' => ['@id' => url('/').'#organization'],
        ];

        if ($prices->count() > 1 && $prices->min() !== $prices->max()) {
            $offer['@type'] = 'AggregateOffer';
            $offer['lowPrice'] = $prices->min();
            $offer['highPrice'] = $prices->max();
            $offer['offerCount'] = $prices->count();
        } elseif ($prices->isNotEmpty()) {
            $offer['price'] = $prices->first();
        }

        $images = collect(is_array($product['images'] ?? null) ? $product['images'] : [])
            ->filter(fn ($image) => is_string($image) && $image !== '')
            ->map(fn (string $image) => self::imageUrl($image))
            ->values()
            ->all();

        if ($images === []) {
            $images = [filled($product['image'] ?? null) ? self::imageUrl((string) $product['image']) : asset(self::DEFAULT_IMAGE)];
        }

        // Own-label products have no brand typed in; the shop is the brand.
        $brand = trim((string) ($product['brand'] ?? '')) ?: self::brandName();

        return array_filter([
            '@context' => 'https://schema.org',
            '@type' => 'Product',
            '@id' => $url.'#product',
            'name' => $product['name'] ?? '',
            'description' => self::trim((string) (($product['description'] ?? '') ?: self::DEFAULT_DESCRIPTION), 5000),
            'image' => $images,
            'sku' => $product['sku'] ?? null,
            'brand' => ['@type' => 'Brand', 'name' => $brand],
            'category' => $product['category'] ?? null,
            'url' => $url,
            'offers' => $offer,
        ], fn ($value) => $value !== null && $value !== '');
    }

    /**
     * The home page FAQ as FAQPage data.
     *
     * @param  array<int, mixed>  $faqs
     * @return array<string, mixed>|null
     */
    private static function faqSchema(array $faqs): ?array
    {
        $items = [];

        foreach ($faqs as $faq) {
            if (! is_array($faq)) {
                continue;
            }

            $question = self::trim((string) ($faq['q'] ?? $faq['question'] ?? ''), 500);
            $answer = trim(strip_tags((string) ($faq['a'] ?? $faq['answer'] ?? ''), '<p><br><ul><ol><li><a><b><strong><i><em>'));

            if ($question === '' || $answer === '') {
                continue;
            }

            $items[] = [
                '@type' => 'Question',
                'name' => $question,
                'acceptedAnswer' => ['@type' => 'Answer', 'text' => $answer],
            ];
        }

        return $items === [] ? null : [
            '@context' => 'https://schema.org',
            '@type' => 'FAQPage',
            'mainEntity' => $items,
        ];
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
                'TrackOrder' => ['Track Order', '/track-order'],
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

        return self::breadcrumbList($trail);
    }

    /**
     * @param  array<int, array{name: string, url: string}>  $trail
     * @return array<string, mixed>
     */
    private static function breadcrumbList(array $trail): array
    {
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

        $brandName = self::brandName();
        $legalName = trim((string) ($settings['business_legal_name'] ?? ''));

        $data = [
            '@context' => 'https://schema.org',
            '@type' => 'Organization',
            '@id' => url('/').'#organization',
            'name' => $brandName,
            'legalName' => $legalName !== '' && $legalName !== $brandName ? $legalName : null,
            'url' => url('/'),
            'logo' => self::logoUrl(),
            'image' => self::imageUrl(self::setting('seo_og_image', '') ?: self::DEFAULT_IMAGE),
            'description' => self::setting('seo_default_description', self::DEFAULT_DESCRIPTION),
            'foundingDate' => $settings['business_established'] ?? null,
            'email' => $settings['email_primary'] ?? null,
            'telephone' => $phones[0] ?? null,
            'address' => array_filter([
                '@type' => 'PostalAddress',
                'streetAddress' => ($settings['address_full'] ?? '') ?: ($settings['address_short'] ?? null),
                'addressLocality' => self::setting('seo_locality', ''),
                'addressRegion' => self::setting('seo_region', ''),
                'postalCode' => self::setting('seo_postal_code', ''),
                'addressCountry' => 'IN',
            ], fn ($value) => $value !== null && $value !== ''),
        ];

        if ($phones !== []) {
            $data['contactPoint'] = array_map(fn (string $number) => [
                '@type' => 'ContactPoint',
                'telephone' => $number,
                'contactType' => 'customer service',
                'areaServed' => 'IN',
                'availableLanguage' => ['English', 'Hindi'],
            ], $phones);
        }

        $socials = self::socialProfiles();
        if ($socials !== []) {
            $data['sameAs'] = $socials;
        }

        return array_filter($data, fn ($value) => $value !== null && $value !== '');
    }

    /**
     * Full profile URLs for every social account the admin filled in.
     *
     * @return array<int, string>
     */
    private static function socialProfiles(): array
    {
        $settings = Setting::map();

        $bases = [
            'social_facebook' => 'https://www.facebook.com/',
            'social_instagram' => 'https://www.instagram.com/',
            'social_youtube' => 'https://www.youtube.com/',
            'social_linkedin' => 'https://www.linkedin.com/company/',
        ];

        $urls = [];

        foreach ($bases as $key => $base) {
            $value = trim((string) ($settings[$key] ?? ''));

            if ($value === '' || $value === '#') {
                continue;
            }

            if (str_starts_with($value, 'www.')) {
                $value = 'https://'.$value;
            }

            $urls[] = preg_match('#^https?://#i', $value) ? $value : $base.ltrim($value, '@/');
        }

        return $urls;
    }

    private static function logoUrl(): string
    {
        $logo = trim((string) Setting::val('brand_logo', ''));

        return ($logo !== '' ? MediaPath::resolveUrl($logo) : null)
            ?? (is_file(public_path('assets/vizora-logo.jpg')) ? asset('assets/vizora-logo.jpg') : asset(self::DEFAULT_IMAGE));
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
            'url' => self::url('/'),
            'name' => self::brandName(),
            'inLanguage' => 'en-IN',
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

        foreach (array_values($stores) as $store) {
            if (! is_array($store) || blank($store['name'] ?? null)) {
                continue;
            }

            $items[] = [
                '@type' => 'ListItem',
                'position' => count($items) + 1,
                'item' => array_filter([
                    '@type' => 'Store',
                    'name' => $store['name'],
                    // The props carry a site-relative path; structured data
                    // only counts an absolute one.
                    'image' => filled($store['image'] ?? null) ? self::imageUrl($store['image']) : null,
                    'telephone' => self::phone((string) ($store['phone'] ?? '')),
                    'email' => $store['email'] ?? null,
                    'hasMap' => $store['mapUrl'] ?? null,
                    'parentOrganization' => ['@id' => url('/').'#organization'],
                    'address' => array_filter([
                        '@type' => 'PostalAddress',
                        'streetAddress' => $store['address'] ?? null,
                        'addressLocality' => self::setting('seo_locality', ''),
                        'addressRegion' => self::setting('seo_region', ''),
                        'addressCountry' => 'IN',
                    ], fn ($value) => $value !== null && $value !== ''),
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
        ]), '', '&', PHP_QUERY_RFC3986);

        $trail[] = ['name' => $category, 'url' => $categoryUrl];

        if (filled($variety)) {
            $trail[] = ['name' => $variety, 'url' => $categoryUrl.'&variety='.rawurlencode($variety)];
        }

        return self::breadcrumbList($trail);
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

    /** "8:00 AM", "8", "08:00" all become "08:00". */
    private static function time(string $value, string $default): string
    {
        $value = trim($value);

        if (preg_match('/^(\d{1,2})(?::(\d{2}))?\s*(am|pm)?$/i', $value, $m)) {
            $hour = (int) $m[1];
            $minute = (int) ($m[2] ?? 0);
            $meridiem = strtolower($m[3] ?? '');

            if ($meridiem === 'pm' && $hour < 12) {
                $hour += 12;
            } elseif ($meridiem === 'am' && $hour === 12) {
                $hour = 0;
            }

            if ($hour <= 23 && $minute <= 59) {
                return sprintf('%02d:%02d', $hour, $minute);
            }
        }

        return $default;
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
        $text = trim(preg_replace('/\s+/', ' ', html_entity_decode(strip_tags($text), ENT_QUOTES | ENT_HTML5, 'UTF-8')) ?? '');

        if (mb_strlen($text) <= $limit) {
            return $text;
        }

        return rtrim(mb_substr($text, 0, mb_strrpos(mb_substr($text, 0, $limit), ' ') ?: $limit), ' ,.–-').'…';
    }
}
