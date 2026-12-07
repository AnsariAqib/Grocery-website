<?php

namespace App\Filament\Resources\Payments\Tables;

use App\Filament\Resources\Orders\OrderResource;
use App\Models\Payment;
use App\Services\RazorpayService;
use Filament\Actions\Action;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\Textarea;
use Filament\Notifications\Notification;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\Filter;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;

class PaymentsTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('order.order_number')
                    ->label('Order #')
                    ->searchable()
                    ->sortable()
                    ->weight('bold')
                    ->url(fn (Payment $record): ?string => $record->order_id
                        ? OrderResource::getUrl('edit', ['record' => $record->order_id])
                        : null),

                TextColumn::make('razorpay_order_id')
                    ->label('Razorpay Order ID')
                    ->searchable()
                    ->copyable()
                    ->fontFamily('mono'),

                TextColumn::make('razorpay_payment_id')
                    ->label('Razorpay Payment ID')
                    ->searchable()
                    ->copyable()
                    ->placeholder('—')
                    ->fontFamily('mono'),

                TextColumn::make('amount')
                    ->label('Amount')
                    ->sortable()
                    ->formatStateUsing(fn ($state) => '₹' . number_format(((int) $state) / 100, 2))
                    ->weight('bold'),

                TextColumn::make('status')
                    ->label('Status')
                    ->badge()
                    ->formatStateUsing(fn (?string $state) => Payment::STATUSES[$state] ?? ucfirst((string) $state))
                    ->color(fn (?string $state) => match ($state) {
                        Payment::STATUS_CREATED => 'warning',
                        Payment::STATUS_PAID => 'success',
                        Payment::STATUS_FAILED => 'danger',
                        Payment::STATUS_REFUNDED => 'info',
                        Payment::STATUS_EXPIRED => 'gray',
                        default => 'gray',
                    }),

                TextColumn::make('failure_reason')
                    ->label('Notes / Reason')
                    ->placeholder('—')
                    ->limit(40)
                    ->wrap()
                    ->color('gray'),

                TextColumn::make('created_at')
                    ->label('Created')
                    ->dateTime('d M Y, h:i A')
                    ->sortable(),
            ])
            ->defaultSort('created_at', 'desc')
            ->filters([
                SelectFilter::make('status')
                    ->label('Payment Status')
                    ->options(Payment::STATUSES),

                Filter::make('created_at')
                    ->form([
                        DatePicker::make('from')->label('From Date'),
                        DatePicker::make('until')->label('To Date'),
                    ])
                    ->query(function (Builder $query, array $data): Builder {
                        return $query
                            ->when(
                                $data['from'] ?? null,
                                fn (Builder $q, $date) => $q->whereDate('created_at', '>=', $date)
                            )
                            ->when(
                                $data['until'] ?? null,
                                fn (Builder $q, $date) => $q->whereDate('created_at', '<=', $date)
                            );
                    }),
            ])
            ->recordActions([
                Action::make('syncStatus')
                    ->label('Sync Status')
                    ->icon('heroicon-o-arrow-path')
                    ->color('warning')
                    ->visible(fn (Payment $record): bool => in_array($record->status, [Payment::STATUS_CREATED, Payment::STATUS_FAILED], true))
                    ->action(function (Payment $record, RazorpayService $razorpay): void {
                        try {
                            $updated = $razorpay->syncPaymentStatus($record);

                            Notification::make()
                                ->success()
                                ->title('Payment Status Synced')
                                ->body("Status is now: " . (Payment::STATUSES[$updated->status] ?? $updated->status))
                                ->send();
                        } catch (\Throwable $e) {
                            Notification::make()
                                ->danger()
                                ->title('Sync Failed')
                                ->body($e->getMessage())
                                ->send();
                        }
                    }),

                Action::make('refund')
                    ->label('Refund')
                    ->icon('heroicon-o-arrow-uturn-left')
                    ->color('danger')
                    ->requiresConfirmation()
                    ->modalHeading('Issue Razorpay Refund')
                    ->modalDescription(fn (Payment $record) => "Are you sure you want to issue a full refund of ₹" . number_format($record->amount / 100, 2) . " for order {$record->order?->order_number}?")
                    ->form([
                        Textarea::make('notes')
                            ->label('Refund Reason (Optional)')
                            ->maxLength(255)
                            ->rows(2),
                    ])
                    ->visible(fn (Payment $record): bool => $record->status === Payment::STATUS_PAID && filled($record->razorpay_payment_id))
                    ->action(function (Payment $record, array $data, RazorpayService $razorpay): void {
                        try {
                            $refunded = $razorpay->refundPayment($record, null, $data['notes'] ?? null);

                            Notification::make()
                                ->success()
                                ->title('Refund Processed')
                                ->body("Refund ID: {$refunded->refund_id}")
                                ->send();
                        } catch (\Throwable $e) {
                            Notification::make()
                                ->danger()
                                ->title('Refund Failed')
                                ->body($e->getMessage())
                                ->send();
                        }
                    }),
            ])
            ->emptyStateIcon('heroicon-o-banknotes')
            ->emptyStateHeading('No payments yet')
            ->emptyStateDescription('Online Razorpay payments will appear here.');
    }
}
