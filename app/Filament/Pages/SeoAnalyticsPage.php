<?php

namespace App\Filament\Pages;

use App\Models\Setting;
use App\Support\Seo;
use BackedEnum;
use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Notifications\Notification;
use Filament\Pages\Page;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Tabs;
use Filament\Schemas\Components\Tabs\Tab;
use Filament\Schemas\Schema;
use Illuminate\Support\HtmlString;

/**
 * SEO -> SEO & Analytics: the site-wide search engine settings and the
 * third-party analytics / tracking integrations.
 *
 * Per-page titles live under SEO -> Page SEO, per-product ones on each
 * product, and old URLs under SEO -> Redirects.
 *
 * @property-read Schema $form
 */
class SeoAnalyticsPage extends Page
{
    protected static string|BackedEnum|null $navigationIcon = 'heroicon-o-globe-alt';

    protected static string|\UnitEnum|null $navigationGroup = 'SEO';

    protected static ?string $navigationLabel = 'SEO & Analytics';

    protected static ?int $navigationSort = 1;

    protected static ?string $title = 'SEO & Analytics';

    protected static ?string $slug = 'seo-analytics';

    protected string $view = 'filament.pages.seo-analytics';

    /**
     * Every setting this page owns: key => [label, group, type, sort].
     * Booleans are listed separately in BOOLEANS.
     */
    private const FIELDS = [
        'seo_default_title' => ['Default page title', 'seo', 'text', 1],
        'seo_default_description' => ['Default meta description', 'seo', 'textarea', 2],
        'seo_default_keywords' => ['Default meta keywords', 'seo', 'textarea', 2],
        'seo_og_image' => ['Link preview image', 'seo', 'text', 3],
        'seo_google_verification' => ['Google verification code', 'seo', 'text', 4],
        'seo_bing_verification' => ['Bing verification code', 'seo', 'text', 5],
        'seo_yandex_verification' => ['Yandex verification code', 'seo', 'text', 6],
        'seo_pinterest_verification' => ['Pinterest verification code', 'seo', 'text', 7],
        'seo_facebook_verification' => ['Facebook domain verification code', 'seo', 'text', 8],
        'seo_twitter_handle' => ['X (Twitter) handle', 'seo', 'text', 9],
        'seo_robots_extra' => ['Extra robots.txt rules', 'seo', 'textarea', 11],
        'seo_business_type' => ['Business type', 'seo', 'select', 12],
        'seo_opening_time' => ['Opening time', 'seo', 'text', 13],
        'seo_closing_time' => ['Closing time', 'seo', 'text', 14],
        'seo_locality' => ['City', 'seo', 'text', 15],
        'seo_region' => ['State', 'seo', 'text', 16],
        'seo_postal_code' => ['PIN code', 'seo', 'text', 17],
        'seo_latitude' => ['Latitude', 'seo', 'text', 18],
        'seo_longitude' => ['Longitude', 'seo', 'text', 19],
        'seo_price_range' => ['Price range', 'seo', 'text', 20],
        'analytics_ga4_id' => ['GA4 Measurement ID', 'analytics', 'text', 2],
        'analytics_gtm_id' => ['GTM Container ID', 'analytics', 'text', 3],
        'analytics_meta_pixel_id' => ['Meta Pixel ID', 'analytics', 'text', 4],
        'analytics_custom_head_scripts' => ['Custom head scripts', 'analytics', 'textarea', 5],
        'analytics_custom_body_scripts' => ['Custom body scripts', 'analytics', 'textarea', 6],
    ];

    private const BOOLEANS = [
        'seo_noindex_site' => ['Hide the whole site from search engines', 'seo', 10, false],
        'analytics_enabled' => ['Enable analytics tracking', 'analytics', 1, false],
    ];

    /** Shown as placeholders, and used by Seo when a field is left blank. */
    private const DEFAULTS = [
        'seo_business_type' => 'Store',
        'seo_opening_time' => '08:00',
        'seo_closing_time' => '22:00',
        'seo_price_range' => '₹₹',
    ];

    /** @var array<string, mixed> */
    public ?array $data = [];

    public function mount(): void
    {
        $state = [];

        foreach (array_keys(self::FIELDS) as $key) {
            $state[$key] = (string) (Setting::val($key) ?? '');
        }

        foreach (self::BOOLEANS as $key => [, , , $default]) {
            $state[$key] = Setting::bool($key, $default);
        }

        $state['seo_default_title'] = $state['seo_default_title'] ?: Seo::DEFAULT_TITLE;
        $state['seo_default_description'] = $state['seo_default_description'] ?: Seo::DEFAULT_DESCRIPTION;
        $state['seo_og_image'] = $state['seo_og_image'] ?: '/'.Seo::DEFAULT_IMAGE;
        $state['seo_business_type'] = $state['seo_business_type'] ?: self::DEFAULTS['seo_business_type'];
        $state['seo_og_image_upload'] = null;

        $this->form->fill($state);
    }

    public function form(Schema $schema): Schema
    {
        return $schema
            ->components([
                Tabs::make('seo')
                    ->columnSpanFull()
                    ->persistTabInQueryString()
                    ->tabs([
                        Tab::make('Search defaults')
                            ->icon('heroicon-o-magnifying-glass')
                            ->schema([$this->defaultsSection(), $this->indexingSection()]),

                        Tab::make('Verification')
                            ->icon('heroicon-o-check-badge')
                            ->schema([$this->verificationSection()]),

                        Tab::make('Local business')
                            ->icon('heroicon-o-map-pin')
                            ->schema([$this->localBusinessSection()]),

                        Tab::make('Analytics & tracking')
                            ->icon('heroicon-o-chart-bar')
                            ->schema([$this->analyticsSection()]),
                    ]),
            ])
            ->statePath('data');
    }

    private function defaultsSection(): Section
    {
        return Section::make('Site-wide defaults')
            ->description('Used on any page that has no title or description of its own. Each page can be tuned under SEO → Page SEO, and each product on its edit screen.')
            ->schema([
                TextInput::make('seo_default_title')
                    ->label('Default page title')
                    ->maxLength(120)
                    ->placeholder(Seo::DEFAULT_TITLE)
                    ->live(onBlur: true)
                    ->helperText(fn (?string $state) => self::lengthHint($state, 50, 60))
                    ->columnSpanFull(),

                Textarea::make('seo_default_description')
                    ->label('Default meta description')
                    ->rows(3)
                    ->maxLength(300)
                    ->placeholder(Seo::DEFAULT_DESCRIPTION)
                    ->live(onBlur: true)
                    ->helperText(fn (?string $state) => self::lengthHint($state, 120, 160))
                    ->columnSpanFull(),

                Textarea::make('seo_default_keywords')
                    ->label('Default meta keywords')
                    ->rows(2)
                    ->maxLength(500)
                    ->placeholder(Seo::DEFAULT_KEYWORDS)
                    ->helperText('Comma-separated. Leave blank to use the suggested list shown here. Pages and products can set their own under Page SEO.')
                    ->columnSpanFull(),

                FileUpload::make('seo_og_image_upload')
                    ->label('Upload a new link preview image')
                    ->image()
                    ->disk('public_assets')
                    ->directory('seo')
                    ->maxSize(4096)
                    ->acceptedFileTypes(['image/jpeg', 'image/png', 'image/webp'])
                    ->helperText('What WhatsApp, Facebook and LinkedIn show when someone shares the site. 1200 × 630 px works best. Uploading replaces the path below.'),

                TextInput::make('seo_og_image')
                    ->label('Current link preview image')
                    ->maxLength(500)
                    ->placeholder('/assets/og-banner.webp')
                    ->helperText('A path like /assets/og-banner.webp or a full https:// URL.'),

                TextInput::make('seo_twitter_handle')
                    ->label('X (Twitter) handle')
                    ->maxLength(50)
                    ->prefix('@')
                    ->placeholder('vizorafoods')
                    ->rules(['nullable', 'regex:/^@?[A-Za-z0-9_]{1,15}$/'])
                    ->validationMessages(['regex' => 'Only letters, numbers and underscores, up to 15 characters.'])
                    ->helperText('Optional. Credits your account on link previews shared on X.'),
            ])
            ->columns(2);
    }

    private function indexingSection(): Section
    {
        return Section::make('Indexing & robots.txt')
            ->schema([
                Toggle::make('seo_noindex_site')
                    ->label('Hide the whole site from search engines')
                    ->helperText('Only for a staging copy or a site that is not ready yet. While this is on, Google will drop every page from its results.')
                    ->onColor('danger')
                    ->columnSpanFull(),

                Textarea::make('seo_robots_extra')
                    ->label('Extra robots.txt rules')
                    ->rows(4)
                    ->maxLength(2000)
                    ->placeholder("User-agent: GPTBot\nDisallow: /")
                    ->helperText(new HtmlString('Optional, one rule per line (<code>User-agent:</code>, <code>Allow:</code>, <code>Disallow:</code>, <code>Crawl-delay:</code>). Added after the built-in rules. <a href="/robots.txt" target="_blank" class="underline">View robots.txt</a> · <a href="/sitemap.xml" target="_blank" class="underline">View sitemap.xml</a>'))
                    ->columnSpanFull(),
            ]);
    }

    private function verificationSection(): Section
    {
        $hint = 'Paste only the code — or the whole <meta> tag, the code is taken out of it.';

        return Section::make('Search console verification')
            ->description('Proves to each search engine that you own this site, so you can submit the sitemap and see search data. Sitemap URL to submit: '.url('/sitemap.xml'))
            ->schema([
                TextInput::make('seo_google_verification')
                    ->label('Google Search Console')
                    ->maxLength(255)
                    ->placeholder('abc123xyz…')
                    ->helperText('HTML tag method. '.$hint),

                TextInput::make('seo_bing_verification')
                    ->label('Bing Webmaster Tools')
                    ->maxLength(255)
                    ->placeholder('msvalidate.01 code')
                    ->helperText($hint),

                TextInput::make('seo_yandex_verification')
                    ->label('Yandex Webmaster')
                    ->maxLength(255)
                    ->helperText($hint),

                TextInput::make('seo_pinterest_verification')
                    ->label('Pinterest')
                    ->maxLength(255)
                    ->helperText($hint),

                TextInput::make('seo_facebook_verification')
                    ->label('Facebook / Meta domain verification')
                    ->maxLength(255)
                    ->helperText('Needed to edit link previews and run ads for your domain. '.$hint),
            ])
            ->columns(2);
    }

    private function localBusinessSection(): Section
    {
        return Section::make('Local business details')
            ->description('Fed to Google as structured data — the facts behind the business panel and map results. Phone, email and street address come from Site Settings.')
            ->schema([
                Select::make('seo_business_type')
                    ->label('Business type')
                    ->options(Seo::BUSINESS_TYPES)
                    ->native(false)
                    ->required(),

                TextInput::make('seo_price_range')
                    ->label('Price range')
                    ->maxLength(10)
                    ->placeholder(self::DEFAULTS['seo_price_range'])
                    ->helperText('₹ = budget, ₹₹ = moderate, ₹₹₹ = premium.'),

                TextInput::make('seo_opening_time')
                    ->label('Opens at')
                    ->placeholder(self::DEFAULTS['seo_opening_time'])
                    ->rules(['nullable', 'regex:/^([01]?\d|2[0-3]):[0-5]\d$/'])
                    ->validationMessages(['regex' => 'Use 24-hour time like 08:00.'])
                    ->helperText('24-hour time, e.g. 08:00.'),

                TextInput::make('seo_closing_time')
                    ->label('Closes at')
                    ->placeholder(self::DEFAULTS['seo_closing_time'])
                    ->rules(['nullable', 'regex:/^([01]?\d|2[0-3]):[0-5]\d$/'])
                    ->validationMessages(['regex' => 'Use 24-hour time like 22:00.'])
                    ->helperText('24-hour time, e.g. 22:00.'),

                TextInput::make('seo_locality')
                    ->label('City')
                    ->maxLength(100)
                    ->placeholder('City the business operates from'),

                TextInput::make('seo_region')
                    ->label('State')
                    ->maxLength(100)
                    ->placeholder('State'),

                TextInput::make('seo_postal_code')
                    ->label('PIN code')
                    ->maxLength(6)
                    ->rules(['nullable', 'digits:6'])
                    ->placeholder('6-digit PIN'),

                TextInput::make('seo_latitude')
                    ->label('Latitude')
                    ->rules(['nullable', 'numeric', 'between:-90,90'])
                    ->placeholder('e.g. 28.3670')
                    ->helperText('Right-click your shop in Google Maps to copy its coordinates.'),

                TextInput::make('seo_longitude')
                    ->label('Longitude')
                    ->rules(['nullable', 'numeric', 'between:-180,180'])
                    ->placeholder('e.g. 79.4304'),
            ])
            ->columns(2);
    }

    private function analyticsSection(): Section
    {
        return Section::make('Analytics & Tracking')
            ->description('Configure Google Analytics 4, Google Tag Manager, Meta Pixel, or custom tracking scripts.')
            ->schema([
                Toggle::make('analytics_enabled')
                    ->label('Enable Analytics Tracking')
                    ->helperText('Turn off to pause all tracking scripts on the storefront without clearing your IDs.')
                    ->columnSpanFull(),

                TextInput::make('analytics_ga4_id')
                    ->label('Google Analytics 4 (GA4) Measurement ID')
                    ->maxLength(32)
                    ->placeholder('G-XXXXXXXXXX')
                    ->rules(['nullable', 'regex:/^G-[A-Z0-9]+$/i'])
                    ->validationMessages([
                        'regex' => 'Enter a valid GA4 Measurement ID starting with G- (e.g. G-ABC123XYZ).',
                    ])
                    ->helperText('Leave blank if you load GA4 through Google Tag Manager.'),

                TextInput::make('analytics_gtm_id')
                    ->label('Google Tag Manager (GTM) Container ID')
                    ->maxLength(32)
                    ->placeholder('GTM-XXXXXXX')
                    ->rules(['nullable', 'regex:/^GTM-[A-Z0-9]+$/i'])
                    ->validationMessages([
                        'regex' => 'Enter a valid GTM Container ID starting with GTM- (e.g. GTM-ABC1234).',
                    ])
                    ->helperText('Injects GTM in <head> and <noscript> in <body>.'),

                TextInput::make('analytics_meta_pixel_id')
                    ->label('Meta (Facebook) Pixel ID')
                    ->maxLength(32)
                    ->placeholder('123456789012345')
                    ->rules(['nullable', 'regex:/^[0-9]+$/'])
                    ->validationMessages([
                        'regex' => 'Meta Pixel ID must contain digits only.',
                    ])
                    ->helperText('Leave blank to disable Meta Pixel.'),

                Textarea::make('analytics_custom_head_scripts')
                    ->label('Custom <head> Scripts')
                    ->rows(4)
                    ->maxLength(10000)
                    ->placeholder('<!-- e.g. Microsoft Clarity, Hotjar -->')
                    ->helperText('Optional raw HTML/script tags injected before </head>. Only paste code from a provider you trust — it runs on every page, checkout included.')
                    ->columnSpanFull(),

                Textarea::make('analytics_custom_body_scripts')
                    ->label('Custom <body> Scripts')
                    ->rows(4)
                    ->maxLength(10000)
                    ->placeholder('<!-- Optional tracking snippets placed after <body> -->')
                    ->helperText('Optional raw HTML/script tags injected right after <body>.')
                    ->columnSpanFull(),
            ])
            ->columns(2);
    }

    public function save(): void
    {
        $state = $this->form->getState();

        // A fresh upload becomes the share image.
        $upload = $state['seo_og_image_upload'] ?? null;
        if (is_array($upload)) {
            $upload = reset($upload) ?: null;
        }
        if (is_string($upload) && $upload !== '') {
            $state['seo_og_image'] = '/assets/'.ltrim($upload, '/');
        }

        foreach (self::FIELDS as $key => [$label, $group, $type, $sort]) {
            $value = trim((string) ($state[$key] ?? ''));

            if (in_array($key, ['analytics_ga4_id', 'analytics_gtm_id'], true) && $value !== '') {
                $value = strtoupper($value);
            }

            if (str_ends_with($key, '_verification')) {
                $value = Seo::verificationCode($value);
            }

            if ($key === 'seo_twitter_handle') {
                $value = ltrim($value, '@');
            }

            Setting::updateOrCreate(
                ['key' => $key],
                [
                    'value' => $value,
                    'group' => $group,
                    'type' => $type,
                    'label' => $label,
                    'sort_order' => $sort,
                ],
            );
        }

        foreach (self::BOOLEANS as $key => [$label, $group, $sort]) {
            Setting::updateOrCreate(
                ['key' => $key],
                [
                    'value' => ! empty($state[$key]) ? '1' : '0',
                    'group' => $group,
                    'type' => 'boolean',
                    'label' => $label,
                    'sort_order' => $sort,
                ],
            );
        }

        Setting::forgetCache();

        // Show the saved path and clear the upload box for next time.
        $this->data['seo_og_image'] = $state['seo_og_image'] ?? '';
        $this->data['seo_og_image_upload'] = null;

        $notification = Notification::make()->title('SEO & Analytics settings saved!');

        if (! empty($state['seo_noindex_site'])) {
            $notification->warning()->body('Heads up: the whole site is currently hidden from search engines.');
        } else {
            $notification->success();
        }

        $notification->send();
    }

    /**
     * "52 characters — good length" style feedback under a title or
     * description, so the admin can see when Google will cut it off.
     */
    public static function lengthHint(?string $value, int $min, int $max): string
    {
        $length = mb_strlen(trim((string) $value));

        if ($length === 0) {
            return "Recommended {$min}–{$max} characters.";
        }

        $verdict = match (true) {
            $length < $min => 'a little short',
            $length > $max => 'too long — Google will cut the end off',
            default => 'good length',
        };

        return "{$length} characters — {$verdict} (aim for {$min}–{$max}).";
    }
}
