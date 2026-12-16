<?php

namespace App\Filament\Pages;

use App\Models\Setting;
use BackedEnum;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Notifications\Notification;
use Filament\Pages\Page;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;

/**
 * Dedicated admin page under "System -> Social Links" for managing
 * Instagram, YouTube, Facebook URLs and WhatsApp number.
 *
 * @property-read Schema $form
 */
class SocialLinksPage extends Page
{
    protected static string|BackedEnum|null $navigationIcon = 'heroicon-o-share';

    protected static string|\UnitEnum|null $navigationGroup = 'System';

    protected static ?string $navigationLabel = 'Social Links';

    protected static ?int $navigationSort = 2;

    protected static ?string $title = 'Social Links';

    protected static ?string $slug = 'social-links';

    protected string $view = 'filament.pages.social-links';

    /** @var array<string, mixed> */
    public ?array $data = [];

    public function mount(): void
    {
        $this->form->fill([
            'social_instagram' => (string) (Setting::val('social_instagram') ?? ''),
            'social_youtube' => (string) (Setting::val('social_youtube') ?? ''),
            'social_facebook' => (string) (Setting::val('social_facebook') ?? ''),
            'social_linkedin' => (string) (Setting::val('social_linkedin') ?? ''),
            'whatsapp_enabled' => Setting::bool('whatsapp_enabled', false),
            'whatsapp_number' => (string) (Setting::val('whatsapp_number') ?? ''),
            'whatsapp_message' => (string) (Setting::val('whatsapp_message') ?? ''),
        ]);
    }

    public function form(Schema $schema): Schema
    {
        return $schema
            ->components([
                Section::make('Social Media & WhatsApp')
                    ->description('Add your social links and WhatsApp number. Leave any field blank to hide its icon on the website.')
                    ->columnSpanFull()
                    ->schema([
                        TextInput::make('social_instagram')
                            ->label('Instagram URL')
                            ->url()
                            ->maxLength(255)
                            ->placeholder('https://www.instagram.com/yourhandle')
                            ->helperText('Leave empty to hide Instagram icon.'),

                        TextInput::make('social_youtube')
                            ->label('YouTube URL')
                            ->url()
                            ->maxLength(255)
                            ->placeholder('https://www.youtube.com/@yourchannel')
                            ->helperText('Leave empty to hide YouTube icon.'),

                        TextInput::make('social_facebook')
                            ->label('Facebook URL')
                            ->url()
                            ->maxLength(255)
                            ->placeholder('https://www.facebook.com/yourpage')
                            ->helperText('Leave empty to hide Facebook icon.'),

                        TextInput::make('social_linkedin')
                            ->label('LinkedIn URL')
                            ->url()
                            ->maxLength(255)
                            ->placeholder('https://www.linkedin.com/company/yourcompany')
                            ->helperText('Leave empty to hide LinkedIn icon.'),

                        Toggle::make('whatsapp_enabled')
                            ->label('Enable WhatsApp Floating Button')
                            ->inline(false)
                            ->helperText('Show/hide the WhatsApp quick chat button on the storefront.'),

                        TextInput::make('whatsapp_number')
                            ->label('WhatsApp Number')
                            ->maxLength(20)
                            ->placeholder('9876543210 or 919876543210')
                            ->rules(['nullable', 'regex:/^[0-9+\s\-()]+$/'])
                            ->helperText('Enter digits only — WhatsApp link (wa.me/...) is generated automatically. Leave empty to hide icon.'),

                        Textarea::make('whatsapp_message')
                            ->label('Pre-filled WhatsApp Message')
                            ->rows(2)
                            ->maxLength(500)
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
            'social_instagram' => ['label' => 'Instagram URL', 'group' => 'social', 'type' => 'url', 'sort' => 1],
            'social_youtube' => ['label' => 'YouTube URL', 'group' => 'social', 'type' => 'url', 'sort' => 2],
            'social_facebook' => ['label' => 'Facebook URL', 'group' => 'social', 'type' => 'url', 'sort' => 3],
            'social_linkedin' => ['label' => 'LinkedIn URL', 'group' => 'social', 'type' => 'url', 'sort' => 4],
            'whatsapp_enabled' => ['label' => 'Show WhatsApp button', 'group' => 'whatsapp', 'type' => 'boolean', 'sort' => 1],
            'whatsapp_number' => ['label' => 'WhatsApp number', 'group' => 'whatsapp', 'type' => 'phone', 'sort' => 2],
            'whatsapp_message' => ['label' => 'Pre-filled message', 'group' => 'whatsapp', 'type' => 'textarea', 'sort' => 3],
        ];

        foreach ($fields as $key => $meta) {
            $value = $meta['type'] === 'boolean'
                ? (($state[$key] ?? false) ? '1' : '0')
                : trim((string) ($state[$key] ?? ''));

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

        Notification::make()
            ->title('Social links updated!')
            ->success()
            ->send();
    }
}

