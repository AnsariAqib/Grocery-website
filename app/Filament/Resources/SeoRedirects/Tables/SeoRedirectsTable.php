<?php

namespace App\Filament\Resources\SeoRedirects\Tables;

use App\Models\SeoRedirect;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteAction;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Columns\ToggleColumn;
use Filament\Tables\Filters\TernaryFilter;
use Filament\Tables\Table;

class SeoRedirectsTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('from_path')
                    ->label('Old URL')
                    ->weight('semibold')
                    ->searchable()
                    ->copyable()
                    ->description(fn (SeoRedirect $record) => '→ '.$record->to_url),

                TextColumn::make('status_code')
                    ->label('Type')
                    ->badge()
                    ->color(fn ($state) => (int) $state === 301 ? 'success' : 'warning')
                    ->width('1%'),

                TextColumn::make('hits')
                    ->label('Used')
                    ->numeric()
                    ->sortable()
                    ->width('1%'),

                TextColumn::make('last_hit_at')
                    ->label('Last used')
                    ->since()
                    ->placeholder('Never')
                    ->sortable()
                    ->color('gray'),

                TextColumn::make('note')
                    ->color('gray')
                    ->limit(40)
                    ->toggleable(isToggledHiddenByDefault: true),

                ToggleColumn::make('is_active')
                    ->label('Active')
                    ->width('1%'),
            ])
            ->defaultSort('created_at', 'desc')
            ->filters([
                TernaryFilter::make('is_active')->label('Status'),
            ])
            ->emptyStateIcon('heroicon-o-arrow-uturn-right')
            ->emptyStateHeading('No redirects yet')
            ->emptyStateDescription('Add one when a page or product moves, so old links and Google rankings carry over.')
            ->recordActions([
                EditAction::make()->iconButton(),
                DeleteAction::make()->iconButton(),
            ])
            ->toolbarActions([
                BulkActionGroup::make([
                    DeleteBulkAction::make(),
                ]),
            ]);
    }
}
