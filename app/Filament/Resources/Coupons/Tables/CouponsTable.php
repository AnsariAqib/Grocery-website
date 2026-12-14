<?php

namespace App\Filament\Resources\Coupons\Tables;

use App\Models\Coupon;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteAction;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Columns\ToggleColumn;
use Filament\Tables\Filters\TernaryFilter;
use Filament\Tables\Table;

class CouponsTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('code')
                    ->searchable()
                    ->copyable()
                    ->badge()
                    ->width('1%')
                    ->color('warning')
                    ->weight('bold'),

                TextColumn::make('type')
                    ->label('Discount')
                    ->wrap()
                    ->formatStateUsing(fn (Coupon $record): string => $record->type === Coupon::TYPE_PERCENT
                        ? $record->value.'%'.($record->max_discount ? " (Max ₹{$record->max_discount})" : '')
                        : "₹{$record->value} OFF"),

                TextColumn::make('min_order_amount')
                    ->label('Min Order')
                    ->width('1%')
                    ->formatStateUsing(fn ($state): string => $state > 0 ? "₹{$state}" : 'None'),

                TextColumn::make('used_count')
                    ->label('Used')
                    ->width('1%')
                    ->formatStateUsing(fn (Coupon $record): string => $record->usage_limit
                        ? "{$record->used_count} / {$record->usage_limit}"
                        : (string) $record->used_count),

                TextColumn::make('expires_at')
                    ->label('Expires')
                    ->dateTime('d M Y, H:i')
                    ->wrap()
                    ->placeholder('No expiry'),

                ToggleColumn::make('is_active')
                    ->label('Active')
                    ->width('1%'),
            ])
            ->defaultSort('id', 'desc')
            ->filters([
                TernaryFilter::make('is_active')
                    ->label('Status')
                    ->placeholder('All coupons'),
            ])
            ->emptyStateIcon('heroicon-o-ticket')
            ->emptyStateHeading('No coupons created yet')
            ->emptyStateDescription('Create your first promo code to let customers apply discounts at cart & checkout.')
            ->recordActions([
                EditAction::make()->iconButton()->tooltip('Edit coupon'),
                DeleteAction::make()->iconButton()->tooltip('Delete coupon'),
            ])
            ->toolbarActions([
                BulkActionGroup::make([
                    DeleteBulkAction::make(),
                ]),
            ]);
    }
}
