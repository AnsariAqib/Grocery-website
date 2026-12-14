<?php

namespace App\Filament\Resources\Faqs\Tables;

use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteAction;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Columns\ToggleColumn;
use Filament\Tables\Filters\TernaryFilter;
use Filament\Tables\Table;

class FaqsTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('question')
                    ->searchable()
                    ->weight('semibold')
                    ->wrap(),

                TextColumn::make('answer')
                    ->limit(70)
                    ->color('gray')
                    ->wrap(),

                ToggleColumn::make('is_active')
                    ->label('Live')
                    ->width('1%'),
            ])
            ->defaultSort('sort_order')
            ->reorderable('sort_order')
            ->filters([
                TernaryFilter::make('is_active')
                    ->label('Visibility')
                    ->placeholder('All FAQs'),
            ])
            ->emptyStateIcon('heroicon-o-question-mark-circle')
            ->emptyStateHeading('No FAQs yet')
            ->emptyStateDescription('Add your first FAQ and the FAQ section appears on the Home Page.')
            ->recordActions([
                EditAction::make()->iconButton()->tooltip('Edit FAQ'),
                DeleteAction::make()->iconButton()->tooltip('Delete FAQ'),
            ])
            ->toolbarActions([
                BulkActionGroup::make([
                    DeleteBulkAction::make(),
                ]),
            ]);
    }
}

