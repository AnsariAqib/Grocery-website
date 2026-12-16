<?php

namespace App\Filament\Resources\SeoPages\Tables;

use App\Models\SeoPage;
use Filament\Actions\Action;
use Filament\Actions\EditAction;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;

class SeoPagesTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('label')
                    ->label('Page')
                    ->weight('semibold')
                    ->description(fn (SeoPage $record) => $record->path)
                    ->searchable(),

                TextColumn::make('meta_title')
                    ->label('SEO title')
                    ->placeholder('Built-in')
                    ->wrap()
                    ->limit(70),

                TextColumn::make('title_length')
                    ->label('Title')
                    ->state(fn (SeoPage $record) => filled($record->meta_title) ? mb_strlen(trim($record->meta_title)) : null)
                    ->placeholder('—')
                    ->badge()
                    ->color(fn ($state) => self::lengthColor($state, 50, 60))
                    ->width('1%'),

                TextColumn::make('description_length')
                    ->label('Description')
                    ->state(fn (SeoPage $record) => filled($record->meta_description) ? mb_strlen(trim($record->meta_description)) : null)
                    ->placeholder('—')
                    ->badge()
                    ->color(fn ($state) => self::lengthColor($state, 120, 160))
                    ->width('1%'),

                IconColumn::make('noindex')
                    ->label('Indexed')
                    ->state(fn (SeoPage $record) => ! $record->noindex)
                    ->boolean()
                    ->width('1%'),

                TextColumn::make('updated_at')
                    ->label('Last edited')
                    ->since()
                    ->color('gray')
                    ->toggleable(),
            ])
            ->defaultSort('sort_order')
            ->paginated(false)
            ->recordActions([
                Action::make('view')
                    ->label('View')
                    ->icon('heroicon-o-arrow-top-right-on-square')
                    ->color('gray')
                    ->url(fn (SeoPage $record) => url($record->path), shouldOpenInNewTab: true),
                EditAction::make(),
            ]);
    }

    private static function lengthColor(mixed $length, int $min, int $max): string
    {
        if (! is_numeric($length)) {
            return 'gray';
        }

        return match (true) {
            $length > $max => 'danger',
            $length < $min => 'warning',
            default => 'success',
        };
    }
}
