<?php

namespace App\Filament\Resources\Products\Schemas;

use App\Filament\Pages\SeoAnalyticsPage;
use App\Models\Category;
use App\Models\Product;
use App\Models\Subcategory;
use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\Repeater;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Schemas\Components\Grid;
use Filament\Schemas\Components\Group;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Components\Utilities\Set;
use Filament\Schemas\Schema;
use Illuminate\Support\Str;

class ProductForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema->components([
            Grid::make(['default' => 1, 'lg' => 3])
                ->columnSpanFull()
                ->schema([
                    Group::make([
                        Section::make('Product Details')
                            ->schema([
                                // Not a product column: this only narrows the subcategory
                                // list, so it is hydrated from the saved record and dropped
                                // again before saving.
                                Select::make('category_id')
                                    ->label('Category')
                                    ->options(fn () => Category::query()
                                        ->orderBy('type')
                                        ->orderBy('sort_order')
                                        ->get()
                                        ->mapWithKeys(fn (Category $c) => [$c->id => $c->name])
                                        ->all())
                                    ->live()
                                    ->dehydrated(false)
                                    ->afterStateHydrated(fn (Select $component, ?object $record) => $component->state($record?->subcategory?->category_id))
                                    ->afterStateUpdated(fn (Set $set) => $set('subcategory_id', null))
                                    ->searchable()
                                    ->required(),

                                Select::make('subcategory_id')
                                    ->label('Subcategory')
                                    ->options(fn (Get $get) => Subcategory::query()
                                        ->when($get('category_id'), fn ($q, $id) => $q->where('category_id', $id))
                                        ->orderBy('sort_order')
                                        ->pluck('name', 'id')
                                        ->all())
                                    ->searchable()
                                    ->required()
                                    ->helperText('Pick a category first — this list follows it.'),

                                TextInput::make('name')
                                    ->required()
                                    ->maxLength(255)
                                    ->live(onBlur: true)
                                    ->afterStateUpdated(function (Set $set, ?string $state, ?object $record) {
                                        if ($record === null) {
                                            $set('slug', Str::slug((string) $state));
                                        }
                                    })
                                    ->columnSpanFull(),

                                TextInput::make('sku')
                                    ->label('SKU')
                                    ->maxLength(255)
                                    ->unique(ignoreRecord: true)
                                    ->helperText('Supplier code for bulk updates.'),

                                TextInput::make('pack_size')
                                    ->label('Pack size')
                                    ->maxLength(255)
                                    ->placeholder('250 g / 500 g / 1 kg')
                                    ->helperText('Used when no pack sizes are added below.'),

                                TextInput::make('price')
                                    ->maxLength(255)
                                    ->placeholder('₹149')
                                    ->helperText('Selling price shown on card (e.g. ₹149).'),

                                TextInput::make('old_price')
                                    ->label('Old / MRP Price')
                                    ->maxLength(255)
                                    ->placeholder('₹179')
                                    ->helperText('Optional strike-through price; % OFF auto-calculates.'),

                                TextInput::make('gst_rate')
                                    ->label('GST Rate (%) — Optional')
                                    ->numeric()
                                    ->minValue(0)
                                    ->maxValue(28)
                                    ->step('0.01')
                                    ->placeholder('Default from Site Settings')
                                    ->helperText('Leave blank to use default GST % from Site Settings.'),

                                Textarea::make('description')
                                    ->label('Short description')
                                    ->maxLength(255)
                                    ->rows(2)
                                    ->placeholder('Freshly ground aromatic masala blend...')
                                    ->helperText('Shown on the product detail page and under the title.')
                                    ->columnSpanFull(),

                                Textarea::make('search_keywords')
                                    ->label('Search keywords')
                                    ->rows(2)
                                    ->placeholder('masala, spices, seasoning')
                                    ->helperText('Extra words for catalogue search (hidden on card).')
                                    ->columnSpanFull(),
                            ])
                            ->columns(2),

                        Section::make('Photos')
                            ->description('Up to 3 photos with live grid preview. Drag thumbnails to reorder; the first photo is the main image.')
                            ->schema([
                                FileUpload::make('images')
                                    ->label('Product photos')
                                    ->image()
                                    ->multiple()
                                    ->reorderable()
                                    ->openable()
                                    ->panelLayout('grid')
                                    ->imagePreviewHeight('180')
                                    ->maxFiles(Product::MAX_IMAGES)
                                    ->disk('public_assets')
                                    ->directory('products')
                                    ->visibility('public')
                                    ->maxSize(25600)
                                    ->imageEditor()
                                    ->helperText('Drag & drop product images or browse.')
                                    ->columnSpanFull(),
                            ]),

                        Section::make('Pack sizes')
                            ->description('Optional pack sizes with individual prices and photos.')
                            ->schema([
                                Repeater::make('variants')
                                    ->hiddenLabel()
                                    ->addActionLabel('Add a pack size')
                                    ->reorderable()
                                    ->collapsed()
                                    ->itemLabel(fn (array $state): ?string => $state['size'] ?? null)
                                    ->defaultItems(0)
                                    ->schema([
                                        TextInput::make('size')
                                            ->required()
                                            ->maxLength(255)
                                            ->placeholder('500 g'),

                                        TextInput::make('sku')
                                            ->label('SKU')
                                            ->maxLength(255),

                                        TextInput::make('price')
                                            ->maxLength(255)
                                            ->placeholder('₹193'),

                                        TextInput::make('old_price')
                                            ->label('Old / MRP Price')
                                            ->maxLength(255)
                                            ->placeholder('₹229'),

                                        Toggle::make('is_active')
                                            ->label('Active')
                                            ->default(true)
                                            ->inline(false),

                                        FileUpload::make('images')
                                            ->label('Photos for this size')
                                            ->image()
                                            ->multiple()
                                            ->reorderable()
                                            ->openable()
                                            ->panelLayout('grid')
                                            ->imagePreviewHeight('120')
                                            ->maxFiles(Product::MAX_IMAGES)
                                            ->disk('public_assets')
                                            ->directory('products')
                                            ->maxSize(25600)
                                            ->helperText('Leave empty to use the product photos above.')
                                            ->columnSpanFull(),
                                    ])
                                    ->columns(2)
                                    ->columnSpanFull(),
                            ]),
                    ])->columnSpan(['default' => 1, 'lg' => 2]),

                    Group::make([
                        Section::make('Home Page & Visibility')
                            ->description('Control where this product is listed.')
                            ->schema([
                                Select::make('home_sections')
                                    ->label('Home Page Section')
                                    ->multiple()
                                    ->options(Product::HOME_SECTIONS)
                                    ->placeholder('Select section(s)...')
                                    ->native(false)
                                    ->helperText('Choose one or more Home Page sections. Leave empty for Catalogue only.'),

                                Toggle::make('is_active')
                                    ->label('Active (Live on site)')
                                    ->default(true),
                            ]),

                        Section::make('Card appearance')
                            ->schema([
                                TextInput::make('badge')
                                    ->maxLength(255)
                                    ->placeholder('Farm Fresh'),

                                TextInput::make('sort_order')
                                    ->numeric()
                                    ->default(0)
                                    ->helperText('Lower numbers come first.'),
                            ]),

                        Section::make('SEO')
                            ->description('How this product appears in Google. Blank fields are filled in automatically.')
                            ->icon('heroicon-o-magnifying-glass')
                            ->collapsible()
                            ->schema([
                                TextInput::make('slug')
                                    ->label('URL')
                                    ->prefix('/products/')
                                    ->required()
                                    ->maxLength(190)
                                    ->alphaDash()
                                    ->unique(ignoreRecord: true)
                                    ->dehydrateStateUsing(fn (?string $state) => Str::slug((string) $state))
                                    ->validationMessages(['unique' => 'Another product already uses this URL.'])
                                    ->helperText(fn (?object $record) => $record
                                        ? 'Changing it keeps the old link working — a 301 redirect is added under SEO → Redirects.'
                                        : 'Filled from the name. Lowercase words joined by hyphens.'),

                                TextInput::make('meta_title')
                                    ->label('SEO title')
                                    ->maxLength(120)
                                    ->placeholder('Product name | Brand')
                                    ->live(onBlur: true)
                                    ->helperText(fn (?string $state) => SeoAnalyticsPage::lengthHint($state, 40, 60)),

                                Textarea::make('meta_description')
                                    ->label('Meta description')
                                    ->rows(3)
                                    ->maxLength(500)
                                    ->placeholder('Uses the short description when blank')
                                    ->live(onBlur: true)
                                    ->helperText(fn (?string $state) => SeoAnalyticsPage::lengthHint($state, 120, 160)),
                            ]),
                    ])->columnSpan(['default' => 1, 'lg' => 1]),
                ]),
        ]);
    }
}
