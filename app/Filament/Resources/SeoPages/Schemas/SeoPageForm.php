<?php

namespace App\Filament\Resources\SeoPages\Schemas;

use App\Filament\Pages\SeoAnalyticsPage;
use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;

class SeoPageForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema->components([
            Section::make('Page')
                ->schema([
                    TextInput::make('label')
                        ->label('Page')
                        ->disabled()
                        ->dehydrated(false),

                    TextInput::make('path')
                        ->label('Address')
                        ->prefix(rtrim(url('/'), '/'))
                        ->disabled()
                        ->dehydrated(false),
                ])
                ->columns(2)
                ->columnSpanFull(),

            Section::make('Google search result')
                ->description('What appears in Google for this page. Leave a field blank to keep the built-in text.')
                ->schema([
                    TextInput::make('meta_title')
                        ->label('SEO title')
                        ->maxLength(120)
                        ->placeholder('Built-in title')
                        ->live(onBlur: true)
                        ->helperText(fn (?string $state) => SeoAnalyticsPage::lengthHint($state, 50, 60).' Put the main keyword first and the brand last, e.g. "Pure Masala Powders Online | VIZORA FOODS".'),

                    Textarea::make('meta_description')
                        ->label('Meta description')
                        ->rows(3)
                        ->maxLength(500)
                        ->placeholder('Built-in description')
                        ->live(onBlur: true)
                        ->helperText(fn (?string $state) => SeoAnalyticsPage::lengthHint($state, 120, 160).' Say what the visitor gets and end with a reason to click.'),

                    TextInput::make('meta_keywords')
                        ->label('Focus keywords')
                        ->maxLength(500)
                        ->placeholder('masala powder online, marination masala, dehydrated spices')
                        ->helperText('Optional, comma separated. Google ignores this tag, but Bing and others still read it — and it reminds whoever writes this page what it should rank for.'),
                ])
                ->columnSpanFull(),

            Section::make('Sharing & indexing')
                ->schema([
                    FileUpload::make('og_image')
                        ->label('Link preview image')
                        ->image()
                        ->disk('public_assets')
                        ->directory('seo')
                        ->maxSize(4096)
                        ->acceptedFileTypes(['image/jpeg', 'image/png', 'image/webp'])
                        ->helperText('Optional. Shown when this page is shared on WhatsApp, Facebook or LinkedIn. 1200 × 630 px. Blank uses the site-wide image.'),

                    Toggle::make('noindex')
                        ->label('Hide this page from search engines')
                        ->onColor('danger')
                        ->helperText('Adds "noindex" and drops the page from sitemap.xml. Leave off for any page you want found on Google.'),
                ])
                ->columns(2)
                ->columnSpanFull(),
        ]);
    }
}
