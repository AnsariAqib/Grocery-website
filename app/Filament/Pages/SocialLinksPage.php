<?php

namespace App\Filament\Pages;

use App\Models\Setting;
use BackedEnum;
use Filament\Forms\Components\TextInput;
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
            'whatsapp_number' => (string) (Setting::val('whatsapp_number') ?? ''),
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

                        TextInput::make('whatsapp_number')
                            ->label('WhatsApp Number')
                            ->maxLength(20)
                            ->placeholder('9879197739 or 919879197739')
                            ->rules(['nullable', 'regex:/^[0-9+\s\-()]+$/'])
                            ->helperText('Enter digits only — WhatsApp link (wa.me/...) is generated automatically. Leave empty to hide icon.'),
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
            'whatsapp_number' => ['label' => 'WhatsApp number', 'group' => 'whatsapp', 'type' => 'phone', 'sort' => 1],
        ];

        foreach ($fields as $key => $meta) {
            Setting::updateOrCreate(
                ['key' => $key],
                [
                    'value' => trim((string) ($state[$key] ?? '')),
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

