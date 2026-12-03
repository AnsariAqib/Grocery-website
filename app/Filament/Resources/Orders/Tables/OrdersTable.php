<?php

namespace App\Filament\Resources\Orders\Tables;

use App\Models\Order;
use Filament\Actions\Action;
use Filament\Actions\EditAction;
use Filament\Actions\RestoreAction;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Notifications\Notification;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Filters\TrashedFilter;
use Filament\Tables\Table;

class OrdersTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('order_number')
                    ->label('Order ID')
                    ->searchable()
                    ->sortable()
                    ->weight('bold')
                    ->copyable()
                    ->description(fn (Order $record) => $record->trashed() ? 'Archived / Deleted' : null),

                TextColumn::make('customer_name')
                    ->label('Customer')
                    ->searchable(['customer_name', 'phone'])
                    ->weight('semibold')
                    ->description(fn (Order $record) => $record->phone.' · '.$record->city),

                TextColumn::make('items')
                    ->label('Items')
                    ->formatStateUsing(fn ($state) => is_array($state) ? count($state).' items' : '—')
                    ->color('gray'),

                TextColumn::make('total_amount')
                    ->label('Total')
                    ->sortable()
                    ->formatStateUsing(fn ($state) => '₹'.number_format((int) $state))
                    ->weight('bold'),

                TextColumn::make('payment_method')
                    ->label('Payment')
                    ->badge()
                    ->color('gray')
                    ->formatStateUsing(fn (?string $state) => strtoupper((string) $state)),

                TextColumn::make('status')
                    ->label('Status')
                    ->badge()
                    ->formatStateUsing(fn (?string $state) => Order::STATUSES[$state] ?? ucfirst((string) $state))
                    ->color(fn (?string $state) => match ($state) {
                        Order::STATUS_PENDING => 'warning',
                        Order::STATUS_CONFIRMED => 'info',
                        Order::STATUS_PACKED, Order::STATUS_SHIPPED => 'primary',
                        Order::STATUS_DELIVERED => 'success',
                        Order::STATUS_CANCELLED => 'danger',
                        default => 'gray',
                    }),

                TextColumn::make('status_reason')
                    ->label('Reason / Message')
                    ->placeholder('—')
                    ->limit(45)
                    ->wrap()
                    ->color('gray'),

                TextColumn::make('created_at')
                    ->label('Placed')
                    ->since()
                    ->sortable(),
            ])
            ->defaultSort('created_at', 'desc')
            ->filters([
                SelectFilter::make('status')
                    ->label('Order Status')
                    ->options(Order::STATUSES),
                TrashedFilter::make()
                    ->label('Deleted Archive'),
            ])
            ->emptyStateIcon('heroicon-o-shopping-bag')
            ->emptyStateHeading('No orders yet')
            ->emptyStateDescription('Orders placed from your storefront checkout will appear here.')
            ->recordActions([
                Action::make('confirmOrder')
                    ->label('Confirm')
                    ->icon('heroicon-o-check-circle')
                    ->color('success')
                    ->visible(fn (Order $record) => ! $record->trashed() && $record->status === Order::STATUS_PENDING)
                    ->requiresConfirmation()
                    ->modalHeading('Confirm this order?')
                    ->action(function (Order $record): void {
                        $record->update([
                            'status' => Order::STATUS_CONFIRMED,
                            'confirmed_at' => now(),
                        ]);

                        Notification::make()
                            ->title("Order {$record->order_number} confirmed!")
                            ->success()
                            ->send();
                    }),

                Action::make('updateStatus')
                    ->label('Status')
                    ->icon('heroicon-o-arrow-path')
                    ->color('info')
                    ->visible(fn (Order $record) => ! $record->trashed())
                    ->fillForm(fn (Order $record): array => [
                        'status' => $record->status,
                        'status_reason' => $record->status_reason,
                        'admin_notes' => $record->admin_notes,
                    ])
                    ->schema([
                        Select::make('status')
                            ->label('Order Status')
                            ->options(Order::STATUSES)
                            ->required()
                            ->native(false),
                        Textarea::make('status_reason')
                            ->label('Status / Rejection Message (Optional)')
                            ->rows(2)
                            ->placeholder('Optional note or reason for the customer...'),
                        Textarea::make('admin_notes')
                            ->label('Internal Notes (Optional)')
                            ->rows(2),
                    ])
                    ->action(function (Order $record, array $data): void {
                        $updates = [
                            'status' => $data['status'],
                            'status_reason' => $data['status_reason'] ?? null,
                            'admin_notes' => $data['admin_notes'] ?? null,
                        ];
                        if ($data['status'] === Order::STATUS_CONFIRMED && ! $record->confirmed_at) {
                            $updates['confirmed_at'] = now();
                        }
                        if ($data['status'] === Order::STATUS_CANCELLED && ! $record->cancelled_at) {
                            $updates['cancelled_at'] = now();
                        }
                        $record->update($updates);

                        Notification::make()
                            ->title("Order {$record->order_number} updated!")
                            ->success()
                            ->send();
                    }),

                Action::make('cancelAndDelete')
                    ->label('Delete')
                    ->icon('heroicon-o-trash')
                    ->color('danger')
                    ->visible(fn (Order $record) => ! $record->trashed())
                    ->modalHeading('Cancel & Delete Order')
                    ->modalDescription('Enter the reason why this order was not confirmed/deleted. It will stay searchable by Order ID in the database.')
                    ->schema([
                        Textarea::make('status_reason')
                            ->label('Reason / Message *')
                            ->required()
                            ->rows(3)
                            ->placeholder('e.g. Stock not available / Customer unreachable / Cancelled by customer'),
                    ])
                    ->action(function (Order $record, array $data): void {
                        $record->update([
                            'status' => Order::STATUS_CANCELLED,
                            'status_reason' => trim((string) $data['status_reason']),
                            'cancelled_at' => now(),
                        ]);
                        $record->delete();

                        Notification::make()
                            ->title("Order {$record->order_number} cancelled & archived with reason.")
                            ->warning()
                            ->send();
                    }),

                Action::make('whatsapp')
                    ->label('WhatsApp')
                    ->icon('heroicon-o-chat-bubble-left-ellipsis')
                    ->color('success')
                    ->url(fn (Order $record) => $record->whatsappUrl(), shouldOpenInNewTab: true),

                EditAction::make(),
                RestoreAction::make(),
            ]);
    }
}

