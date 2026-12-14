<?php

namespace App\Filament\Resources\Reels\Tables;

use Filament\Actions\Action;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteAction;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Tables\Columns\ImageColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Columns\ToggleColumn;
use Filament\Tables\Filters\TernaryFilter;
use Filament\Tables\Table;

class ReelsTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->columns([
                // The raw disk column, not the cover_url accessor: that accessor
                // may hand back a YouTube CDN address, which this column would
                // try to resolve against the public disk.
                ImageColumn::make('cover_image')
                    ->disk('public_uploads')
                    ->label('')
                    ->placeholder('—')
                    ->width('1%')
                    ->size(56),

                TextColumn::make('title')
                    ->label('Heading')
                    ->placeholder('—')
                    ->description(fn ($record) => $record->caption)
                    ->wrap()
                    ->weight('semibold')
                    ->searchable(),

                TextColumn::make('source_type')
                    ->label('Source')
                    ->badge()
                    ->width('1%')
                    ->formatStateUsing(fn (?string $state) => $state === 'upload' ? 'Uploaded Video' : 'YouTube')
                    ->color(fn (?string $state) => $state === 'upload' ? 'success' : 'info'),

                ToggleColumn::make('is_active')
                    ->label('Live')
                    ->width('1%'),
            ])
            ->defaultSort('sort_order')
            ->reorderable('sort_order')
            ->filters([
                TernaryFilter::make('is_active')
                    ->label('Visibility')
                    ->placeholder('All shorts'),
            ])
            ->emptyStateIcon('heroicon-o-play-circle')
            ->emptyStateHeading('No shorts yet')
            ->emptyStateDescription('Paste a YouTube Shorts link and it appears on the promotions page, below the offers.')
            ->paginated(false)
            ->recordActions([
                Action::make('open')
                    ->iconButton()
                    ->tooltip('View on YouTube')
                    ->icon('heroicon-o-arrow-top-right-on-square')
                    ->url(fn ($record) => $record->permalink, shouldOpenInNewTab: true)
                    ->visible(fn ($record) => filled($record->youtube_id)),
                EditAction::make()->iconButton()->tooltip('Edit'),
                DeleteAction::make()->iconButton()->tooltip('Delete'),
            ])
            ->toolbarActions([
                BulkActionGroup::make([
                    DeleteBulkAction::make(),
                ]),
            ]);
    }
}
