<?php

namespace App\Filament\Resources\SeoRedirects\Schemas;

use App\Models\SeoRedirect;
use Closure;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Illuminate\Database\Eloquent\Model;

class SeoRedirectForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema->components([
            Section::make('Redirect')
                ->schema([
                    TextInput::make('from_path')
                        ->label('Old URL')
                        ->required()
                        ->maxLength(255)
                        ->placeholder('/old-page')
                        ->helperText('The address that no longer works. A path like /old-page, or paste the full old link — only its path is kept.')
                        ->rules([
                            fn (?Model $record): Closure => function (string $attribute, $value, Closure $fail) use ($record) {
                                $path = SeoRedirect::normalizePath((string) $value);

                                if ($path === '/') {
                                    $fail('The home page cannot be redirected.');

                                    return;
                                }

                                if (preg_match('#^/(admin|livewire|auth|checkout|account|webhooks)(/|$)#', $path)) {
                                    $fail('That part of the site cannot be redirected.');

                                    return;
                                }

                                $taken = SeoRedirect::query()
                                    ->where('from_path', $path)
                                    ->when($record, fn ($query) => $query->whereKeyNot($record->getKey()))
                                    ->exists();

                                if ($taken) {
                                    $fail('There is already a redirect from '.$path.'.');
                                }
                            },
                        ]),

                    TextInput::make('to_url')
                        ->label('New URL')
                        ->required()
                        ->maxLength(500)
                        ->placeholder('/products/new-product  or  https://…')
                        ->rules(['regex:#^(/|https?://)#i'])
                        ->validationMessages(['regex' => 'Start with / for a page on this site, or https:// for another site.'])
                        ->helperText('Where visitors and Google should go instead.'),

                    Select::make('status_code')
                        ->label('Type')
                        ->options(SeoRedirect::STATUS_CODES)
                        ->default(301)
                        ->required()
                        ->native(false)
                        ->helperText('Use 301 unless the old page is coming back — only a 301 hands its Google ranking to the new URL.'),

                    Toggle::make('is_active')
                        ->label('Active')
                        ->default(true),

                    TextInput::make('note')
                        ->label('Note')
                        ->maxLength(255)
                        ->placeholder('Why this redirect exists (optional)')
                        ->columnSpanFull(),
                ])
                ->columns(2)
                ->columnSpanFull(),
        ]);
    }
}
