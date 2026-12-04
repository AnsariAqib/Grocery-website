<?php

namespace App\Filament\Resources\Faqs\Schemas;

use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;

class FaqForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema->components([
            Section::make('FAQ Details')
                ->description('Manage questions and answers shown in the FAQ section on the Home Page.')
                ->columnSpanFull()
                ->schema([
                    TextInput::make('question')
                        ->label('Question')
                        ->required()
                        ->maxLength(500)
                        ->placeholder('e.g. How does VIZORA work?')
                        ->columnSpanFull(),

                    Textarea::make('answer')
                        ->label('Answer')
                        ->required()
                        ->rows(4)
                        ->maxLength(2000)
                        ->placeholder('Write a clear, helpful answer...')
                        ->columnSpanFull(),

                    TextInput::make('sort_order')
                        ->label('Display Order')
                        ->numeric()
                        ->default(0)
                        ->helperText('Lower numbers appear first (0, 1, 2...).'),

                    Toggle::make('is_active')
                        ->label('Show on Home Page')
                        ->default(true)
                        ->inline(false)
                        ->helperText('Turn OFF to hide this FAQ without deleting it.'),
                ])
                ->columns(2),
        ]);
    }
}

