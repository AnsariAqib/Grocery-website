<?php

namespace App\Filament\Resources\Users\Tables;

use App\Models\User;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\TernaryFilter;
use Filament\Tables\Table;

class UsersTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('id')
                    ->label('User ID')
                    ->width('1%')
                    ->formatStateUsing(fn ($state): string => "#USR-{$state}")
                    ->sortable(),

                TextColumn::make('name')
                    ->label('Customer')
                    ->searchable(['name', 'email'])
                    ->weight('semibold')
                    ->wrap()
                    ->description(fn (User $record): string => $record->email)
                    ->sortable(),

                TextColumn::make('orders_count')
                    ->label('Orders')
                    ->numeric()
                    ->width('1%')
                    ->sortable()
                    ->badge()
                    ->color(fn ($state): string => (int) $state > 0 ? 'success' : 'gray'),

                TextColumn::make('orders_sum_total_amount')
                    ->label('Total Spent')
                    ->width('1%')
                    ->formatStateUsing(fn ($state): string => '₹'.number_format((int) ($state ?? 0)))
                    ->sortable(),

                IconColumn::make('email_verified_at')
                    ->label('Verified')
                    ->width('1%')
                    ->boolean()
                    ->getStateUsing(fn (User $record): bool => $record->email_verified_at !== null),

                TextColumn::make('created_at')
                    ->label('Joined')
                    ->width('1%')
                    ->dateTime('d M Y')
                    ->sortable(),
            ])
            ->defaultSort('id', 'desc')
            ->filters([
                TernaryFilter::make('email_verified_at')
                    ->label('Email Verified')
                    ->nullable(),
            ])
            ->emptyStateIcon('heroicon-o-users')
            ->emptyStateHeading('No registered customers yet')
            ->emptyStateDescription('Customer accounts created on the storefront will appear here (admin accounts are excluded).');
    }
}
