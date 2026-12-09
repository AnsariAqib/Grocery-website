<?php

namespace App\Filament\Pages;

use App\Models\Setting;
use App\Support\Seo;
use BackedEnum;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Notifications\Notification;
use Filament\Pages\Page;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;

/**
 * Dedicated admin page under "System -> SEO & Analytics" for managing
 * site-wide SEO metadata and third-party analytics / tracking integrations.
 *
 * @property-read Schema $form
 */
class SeoAnalyticsPage extends Page
{
    protected static string|BackedEnum|null $navigationIcon = 'heroicon-o-globe-alt';

    protected static string|\UnitEnum|null $navigationGroup = 'System';

    protected static ?string $navigationLabel = 'SEO & Analytics';

    protected static ?int $navigationSort = 3;

    protected static ?string $title = 'SEO & Analytics';

    protected static ?string $slug = 'seo-analytics';

    protected string $view = 'filament.pages.seo-analytics';

    /** @var array<string, mixed> */
    public ?array $data = [];

    public function mount(): void
    {
        $this->form->fill([
            'seo_default_title' => (string) (Setting::val('seo_default_title') ?? Seo::DEFAULT_TITLE),
            'seo_default_description' => (string) (Setting::val('seo_default_description') ?? Seo::DEFAULT_DESCRIPTION),
            'seo_og_image' => (string) (Setting::val('seo_og_image') ?? '/'.Seo::DEFAULT_IMAGE),
            'seo_google_verification' => (string) (Setting::val('seo_google_verification') ?? ''),
            'analytics_enabled' => Setting::bool('analytics_enabled', false),
            'analytics_ga4_id' => (string) (Setting::val('analytics_ga4_id') ?? ''),
            'analytics_gtm_id' => (string) (Setting::val('analytics_gtm_id') ?? ''),
            'analytics_meta_pixel_id' => (string) (Setting::val('analytics_meta_pixel_id') ?? ''),
            'analytics_custom_head_scripts' => (string) (Setting::val('analytics_custom_head_scripts') ?? ''),
            'analytics_custom_body_scripts' => (string) (Setting::val('analytics_custom_body_scripts') ?? ''),
        ]);
    }

    public function form(Schema $schema): Schema
    {
        return $schema
            ->components([
                Section::make('SEO Settings')
                    ->description('Default search engine metadata and link preview settings used across the storefront.')
                    ->columnSpanFull()
                    ->schema([
                        TextInput::make('seo_default_title')
                            ->label('Default Page Title')
                            ->maxLength(120)
                            ->placeholder(Seo::DEFAULT_TITLE)
                            ->helperText('Used on any page without its own title. Keep under ~60 characters.'),

                        TextInput::make('seo_google_verification')
                            ->label('Google Search Console Verification Code')
                            ->maxLength(255)
                            ->placeholder('e.g. abc123xyz...')
                            ->helperText('Only the content value from Google Search Console HTML tag method, not the full <meta> tag.'),

                        Textarea::make('seo_default_description')
                            ->label('Default Meta Description')
                            ->rows(3)
                            ->maxLength(300)
                            ->placeholder(Seo::DEFAULT_DESCRIPTION)
                            ->helperText('Shown under the title in Google results and social link previews. Aim for 150–160 characters.')
                            ->columnSpanFull(),

                        TextInput::make('seo_og_image')
                            ->label('Default Link Preview Image (OG Image)')
                            ->maxLength(500)
                            ->placeholder('/assets/og-banner.webp')
                            ->helperText('1200x630 works best. Enter a relative path like /assets/og-banner.webp or a full URL.')
                            ->columnSpanFull(),
                    ])
                    ->columns(2),

                Section::make('Analytics & Tracking')
                    ->description('Configure Google Analytics 4, Google Tag Manager, Meta Pixel, or custom tracking scripts.')
                    ->columnSpanFull()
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
                            ->placeholder('<!-- e.g. Microsoft Clarity, Hotjar, Bing Webmaster -->')
                            ->helperText('Optional raw HTML/script tags injected before </head>.')
                            ->columnSpanFull(),

                        Textarea::make('analytics_custom_body_scripts')
                            ->label('Custom <body> Scripts')
                            ->rows(4)
                            ->maxLength(10000)
                            ->placeholder('<!-- Optional tracking snippets placed after <body> -->')
                            ->helperText('Optional raw HTML/script tags injected right after <body>.')
                            ->columnSpanFull(),
                    ])
                    ->columns(2),
            ])
            ->statePath('data');
    }

    public function save(): void
    {
        $state = $this->form->getState();

        $fields = [
            'seo_default_title' => ['label' => 'Default page title', 'group' => 'seo', 'type' => 'text', 'sort' => 1],
            'seo_default_description' => ['label' => 'Default meta description', 'group' => 'seo', 'type' => 'textarea', 'sort' => 2],
            'seo_og_image' => ['label' => 'Link preview image', 'group' => 'seo', 'type' => 'text', 'sort' => 3],
            'seo_google_verification' => ['label' => 'Google verification code', 'group' => 'seo', 'type' => 'text', 'sort' => 4],
            'analytics_ga4_id' => ['label' => 'GA4 Measurement ID', 'group' => 'analytics', 'type' => 'text', 'sort' => 2],
            'analytics_gtm_id' => ['label' => 'GTM Container ID', 'group' => 'analytics', 'type' => 'text', 'sort' => 3],
            'analytics_meta_pixel_id' => ['label' => 'Meta Pixel ID', 'group' => 'analytics', 'type' => 'text', 'sort' => 4],
            'analytics_custom_head_scripts' => ['label' => 'Custom head scripts', 'group' => 'analytics', 'type' => 'textarea', 'sort' => 5],
            'analytics_custom_body_scripts' => ['label' => 'Custom body scripts', 'group' => 'analytics', 'type' => 'textarea', 'sort' => 6],
        ];

        foreach ($fields as $key => $meta) {
            $value = trim((string) ($state[$key] ?? ''));
            if (in_array($key, ['analytics_ga4_id', 'analytics_gtm_id'], true) && $value !== '') {
                $value = strtoupper($value);
            }

            Setting::updateOrCreate(
                ['key' => $key],
                [
                    'value' => $value,
                    'group' => $meta['group'],
                    'type' => $meta['type'],
                    'label' => $meta['label'],
                    'sort_order' => $meta['sort'],
                ],
            );
        }

        Setting::updateOrCreate(
            ['key' => 'analytics_enabled'],
            [
                'value' => ! empty($state['analytics_enabled']) ? '1' : '0',
                'group' => 'analytics',
                'type' => 'boolean',
                'label' => 'Enable analytics tracking',
                'sort_order' => 1,
            ],
        );

        Setting::forgetCache();

        Notification::make()
            ->title('SEO & Analytics settings saved!')
            ->success()
            ->send();
    }
}

