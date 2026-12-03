<?php

namespace App\Filament\Pages;

use App\Models\Setting;
use BackedEnum;
use Filament\Forms\Components\ColorPicker;
use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Notifications\Notification;
use Filament\Pages\Page;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Illuminate\Support\Facades\File;

/**
 * Admin page under "Home Page" to manage the storefront Brand Logo
 * and the top Announcement Bar dynamically.
 *
 * @property-read Schema $form
 */
class LogoAnnouncementPage extends Page
{
    protected static string|BackedEnum|null $navigationIcon = 'heroicon-o-megaphone';

    protected static string|\UnitEnum|null $navigationGroup = 'Home Page';

    protected static ?string $navigationLabel = 'Logo & Announcement Bar';

    protected static ?int $navigationSort = 0;

    protected static ?string $title = 'Logo & Announcement Bar';

    protected static ?string $slug = 'logo-announcement';

    protected string $view = 'filament.pages.logo-announcement';

    /** @var array<string, mixed> */
    public ?array $data = [];

    public function mount(): void
    {
        $settings = Setting::map();

        $this->form->fill([
            'brand_name' => $settings['brand_name'] ?? 'VIZORA',
            'brand_tagline' => $settings['brand_tagline'] ?? 'Fresh • Local • Organic',
            'brand_logo' => $settings['brand_logo'] ?? null,
            'show_logo_image' => Setting::bool('show_logo_image', false),
            'announcement_enabled' => Setting::bool('announcement_enabled', true),
            'announcement_item_1' => $settings['announcement_item_1'] ?? 'Fresh from Local Farmers',
            'announcement_item_2' => $settings['announcement_item_2'] ?? 'Naturally Grown',
            'announcement_item_3' => $settings['announcement_item_3'] ?? 'Farm to Home',
            'announcement_bg_color' => $settings['announcement_bg_color'] ?? '#1A0E07',
        ]);
    }

    public function form(Schema $schema): Schema
    {
        return $schema
            ->components([
                Section::make('Brand & Header Logo')
                    ->description('Customize your storefront brand name, tagline, or upload a custom logo image.')
                    ->columns(2)
                    ->schema([
                        TextInput::make('brand_name')
                            ->label('Brand Name')
                            ->required()
                            ->maxLength(60)
                            ->placeholder('VIZORA'),

                        TextInput::make('brand_tagline')
                            ->label('Tagline (under logo)')
                            ->maxLength(80)
                            ->placeholder('Fresh • Local • Organic'),

                        FileUpload::make('brand_logo')
                            ->label('Logo Image (Optional)')
                            ->image()
                            ->disk('public')
                            ->directory('branding')
                            ->helperText('Recommended: transparent PNG or JPG.'),

                        Toggle::make('show_logo_image')
                            ->label('Use uploaded logo image instead of default')
                            ->inline(false),
                    ]),

                Section::make('Top Announcement Bar')
                    ->description('Manage the green announcement strip shown at the very top of every page.')
                    ->columns(2)
                    ->schema([
                        Toggle::make('announcement_enabled')
                            ->label('Show Announcement Bar')
                            ->inline(false),

                        ColorPicker::make('announcement_bg_color')
                            ->label('Background Color')
                            ->default('#1A0E07'),

                        TextInput::make('announcement_item_1')
                            ->label('Announcement Item 1')
                            ->maxLength(80),

                        TextInput::make('announcement_item_2')
                            ->label('Announcement Item 2')
                            ->maxLength(80),

                        TextInput::make('announcement_item_3')
                            ->label('Announcement Item 3')
                            ->maxLength(80),
                    ]),
            ])
            ->statePath('data');
    }

    public function save(): void
    {
        $state = $this->form->getState();

        $logoPath = $state['brand_logo'] ?? null;
        if (is_string($logoPath) && $logoPath !== '') {
            $source = storage_path('app/public/'.ltrim($logoPath, '/'));
            $destDir = public_path('assets/branding');
            $dest = public_path('assets/'.ltrim($logoPath, '/'));
            if (is_file($source)) {
                File::ensureDirectoryExists($destDir);
                File::copy($source, $dest);
            }
        }

        $entries = [
            'brand_name' => [(string) ($state['brand_name'] ?? 'VIZORA'), 'text', 'Brand Name', 1],
            'brand_tagline' => [(string) ($state['brand_tagline'] ?? ''), 'text', 'Brand Tagline', 2],
            'brand_logo' => [(string) ($logoPath ?? ''), 'image', 'Brand Logo', 3],
            'show_logo_image' => [($state['show_logo_image'] ?? false) ? '1' : '0', 'boolean', 'Use Logo Image', 4],
            'announcement_enabled' => [($state['announcement_enabled'] ?? true) ? '1' : '0', 'boolean', 'Show Announcement Bar', 5],
            'announcement_bg_color' => [(string) ($state['announcement_bg_color'] ?? '#1A0E07'), 'text', 'Announcement Bar Color', 6],
            'announcement_item_1' => [(string) ($state['announcement_item_1'] ?? ''), 'text', 'Announcement Item 1', 7],
            'announcement_item_2' => [(string) ($state['announcement_item_2'] ?? ''), 'text', 'Announcement Item 2', 8],
            'announcement_item_3' => [(string) ($state['announcement_item_3'] ?? ''), 'text', 'Announcement Item 3', 9],
        ];

        foreach ($entries as $key => [$value, $type, $label, $order]) {
            Setting::updateOrCreate(
                ['key' => $key],
                [
                    'value' => $value,
                    'group' => 'branding',
                    'type' => $type,
                    'label' => $label,
                    'sort_order' => $order,
                ],
            );
        }

        Notification::make()
            ->title('Logo & Announcement Bar saved!')
            ->success()
            ->send();
    }
}

