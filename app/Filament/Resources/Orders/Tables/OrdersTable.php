<?php

namespace App\Filament\Resources\Orders\Tables;

use App\Filament\Resources\Payments\PaymentResource;
use App\Models\Order;
use App\Models\OrderStatusLog;
use App\Models\ShippingSetting;
use App\Services\DelhiveryService;
use App\Services\InvoiceService;
use Barryvdh\DomPDF\Facade\Pdf;
use Filament\Actions\Action;
use Filament\Actions\EditAction;
use Filament\Actions\RestoreAction;
use Filament\Forms\Components\Placeholder;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Notifications\Notification;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Filters\TrashedFilter;
use Filament\Tables\Table;
use Illuminate\Support\HtmlString;
use Symfony\Component\HttpFoundation\StreamedResponse;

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
                    ->description(fn (Order $record) => $record->trashed()
                        ? 'Archived / Deleted'
                        : (filled($record->shipment_error) ? '⚠ '.$record->shipment_error : null)),

                TextColumn::make('customer_name')
                    ->label('Customer')
                    ->searchable(['customer_name', 'customer_email', 'phone'])
                    ->weight('semibold')
                    ->description(fn (Order $record) => $record->phone.' · '.$record->city),

                TextColumn::make('awb_number')
                    ->label('AWB / Courier')
                    ->searchable()
                    ->placeholder('—')
                    ->url(fn (Order $record): ?string => filled($record->awb_number)
                        ? 'https://www.delhivery.com/track-v2/package/'.$record->awb_number
                        : null, shouldOpenInNewTab: true)
                    ->description(fn (Order $record) => trim(($record->delhivery_status ?? '').($record->delhivery_location ? ' · '.$record->delhivery_location : '')) ?: null),

                TextColumn::make('total_amount')
                    ->label('Total')
                    ->sortable()
                    ->formatStateUsing(fn ($state) => '₹'.number_format((int) $state))
                    ->weight('bold'),

                TextColumn::make('payment_status')
                    ->label('Payment')
                    ->badge()
                    ->formatStateUsing(fn (?string $state, Order $record) => strtoupper((string) $record->payment_method).' · '.ucfirst((string) ($state ?: 'unpaid')))
                    ->color(fn (?string $state, Order $record) => $record->needsRefundReview()
                        ? 'danger'
                        : match ($state) {
                            Order::PAYMENT_STATUS_PAID => 'success',
                            Order::PAYMENT_STATUS_REFUNDED => 'info',
                            Order::PAYMENT_STATUS_FAILED, Order::PAYMENT_STATUS_EXPIRED => 'danger',
                            default => 'gray',
                        })
                    ->description(fn (Order $record) => $record->needsRefundReview() ? 'Refund Pending' : null),

                TextColumn::make('status')
                    ->label('Status')
                    ->badge()
                    ->formatStateUsing(fn (?string $state) => Order::STATUSES[$state] ?? ucfirst((string) $state))
                    ->color(fn (?string $state) => match ($state) {
                        Order::STATUS_PENDING => 'warning',
                        Order::STATUS_CONFIRMED => 'info',
                        Order::STATUS_PACKED, Order::STATUS_SHIPPED => 'primary',
                        Order::STATUS_DELIVERY_FAILED => 'warning',
                        Order::STATUS_DELIVERED => 'success',
                        Order::STATUS_RTO, Order::STATUS_CANCELLED => 'danger',
                        default => 'gray',
                    }),

                TextColumn::make('last_tracked_at')
                    ->label('Last Synced')
                    ->since()
                    ->placeholder('—')
                    ->sortable(),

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
                Action::make('retryShipment')
                    ->label('Retry Shipment')
                    ->icon('heroicon-o-paper-airplane')
                    ->color('warning')
                    ->visible(fn (Order $record) => ! $record->trashed() && $record->status === Order::STATUS_CONFIRMED && blank($record->awb_number))
                    ->action(function (Order $record, DelhiveryService $delhivery): void {
                        $ok = $delhivery->createShipment($record);
                        $record->refresh();
                        if ($ok) {
                            Notification::make()->title("Shipment created: AWB {$record->awb_number}")->success()->send();
                        } else {
                            Notification::make()->title('Shipment creation failed')->body($record->shipment_error ?: 'Unable to create shipment.')->warning()->send();
                        }
                    }),

                Action::make('syncNow')
                    ->label('Sync Now')
                    ->icon('heroicon-o-arrow-path')
                    ->color('info')
                    ->visible(fn (Order $record) => ! $record->trashed() && filled($record->awb_number) && in_array($record->status, [Order::STATUS_PACKED, Order::STATUS_SHIPPED, Order::STATUS_DELIVERY_FAILED], true))
                    ->action(function (Order $record, DelhiveryService $delhivery): void {
                        $res = $delhivery->syncOrderResult($record, true);
                        if (! $res['ok']) {
                            Notification::make()->title('Sync unavailable')->body($res['message'])->warning()->send();
                        } elseif ($res['updated']) {
                            Notification::make()->title("Order {$record->order_number} synced")->body($res['message'])->success()->send();
                        } else {
                            Notification::make()->title($res['message'])->info()->send();
                        }
                    }),

                Action::make('downloadInvoice')
                    ->label('Invoice')
                    ->icon('heroicon-o-document-text')
                    ->color('gray')
                    ->action(fn (Order $record, InvoiceService $invoices): StreamedResponse => $invoices->downloadStream($record)),

                Action::make('downloadLabel')
                    ->label('Label')
                    ->icon('heroicon-o-document-arrow-down')
                    ->color('gray')
                    ->visible(fn (Order $record) => filled($record->awb_number))
                    ->action(function (Order $record, DelhiveryService $delhivery): StreamedResponse {
                        $label = $delhivery->getLabel($record) ?? [];
                        $setting = ShippingSetting::query()->where('provider', ShippingSetting::PROVIDER_DELHIVERY)->first();
                        $pdf = Pdf::loadView('pdf.delhivery-label', ['order' => $record, 'label' => $label, 'setting' => $setting]);

                        return response()->streamDownload(fn () => print ($pdf->output()), "label-{$record->order_number}.pdf");
                    }),

                Action::make('track')
                    ->label('Track')
                    ->icon('heroicon-o-map-pin')
                    ->color('gray')
                    ->visible(fn (Order $record) => filled($record->awb_number))
                    ->url(fn (Order $record) => 'https://www.delhivery.com/track-v2/package/'.$record->awb_number, shouldOpenInNewTab: true),

                Action::make('openPayments')
                    ->label('Refund')
                    ->icon('heroicon-o-banknotes')
                    ->color('danger')
                    ->visible(fn (Order $record) => $record->needsRefundReview())
                    ->url(fn () => PaymentResource::getUrl('index')),

                Action::make('superAdminOverride')
                    ->label('Override')
                    ->icon('heroicon-o-shield-exclamation')
                    ->color('danger')
                    ->visible(fn () => (bool) auth('admin')->user()?->isSuperAdmin())
                    ->fillForm(fn (Order $record): array => [
                        'to_status' => $record->status,
                        'reason' => '',
                    ])
                    ->schema([
                        Placeholder::make('reopen_warning')
                            ->hiddenLabel()
                            ->visible(fn (Order $record) => in_array($record->status, [Order::STATUS_CANCELLED, Order::STATUS_RTO], true) || filled($record->awb_number))
                            ->content(new HtmlString('<div style="padding:8px 10px;border-radius:8px;background:#FFF7ED;border:1px solid #FDBA74;color:#9A3412;font-size:12px;">Reopening a Cancelled/RTO order to Pending/Confirmed resets AWB & tracking fields so you can generate a fresh shipment via Retry Shipment.</div>')),
                        Select::make('to_status')
                            ->label('New Status')
                            ->options(Order::STATUSES)
                            ->required()
                            ->native(false),
                        Textarea::make('reason')
                            ->label('Mandatory Override Reason *')
                            ->required()
                            ->minLength(5)
                            ->maxLength(500)
                            ->rows(3),
                    ])
                    ->action(function (Order $record, array $data): void {
                        $admin = auth('admin')->user();
                        if (! $admin || ! $admin->isSuperAdmin()) {
                            abort(403, 'Only Super Admins can override order status.');
                        }

                        $record->forceTransitionTo((string) $data['to_status'], $admin->id, (string) $data['reason']);
                        Notification::make()->title("Super Admin override applied on {$record->order_number}")->success()->send();
                    }),

                Action::make('cancelAndDelete')
                    ->label('Cancel & Delete')
                    ->icon('heroicon-o-trash')
                    ->color('danger')
                    ->visible(fn (Order $record) => ! $record->trashed() && $record->canTransitionTo(Order::STATUS_CANCELLED))
                    ->modalHeading('Cancel & Delete Order')
                    ->modalDescription('Enter the reason why this order was cancelled. If an AWB exists, Delhivery shipment cancellation will also be requested.')
                    ->schema([
                        Textarea::make('status_reason')
                            ->label('Reason / Message *')
                            ->required()
                            ->rows(3)
                            ->placeholder('e.g. Stock not available / Customer unreachable / Cancelled by customer'),
                    ])
                    ->action(function (Order $record, array $data, DelhiveryService $delhivery): void {
                        if (! $record->canTransitionTo(Order::STATUS_CANCELLED)) {
                            Notification::make()
                                ->title("Order {$record->order_number} cannot be cancelled.")
                                ->danger()
                                ->send();

                            return;
                        }

                        if (filled($record->awb_number)) {
                            $cancel = $delhivery->cancelShipment($record);
                            if (! ($cancel['ok'] ?? false)) {
                                Notification::make()
                                    ->title('Delhivery cancellation failed')
                                    ->body($cancel['message'] ?: 'Shipment could not be cancelled on Delhivery.')
                                    ->danger()
                                    ->send();

                                return;
                            }
                        }

                        $record->transitionTo(
                            Order::STATUS_CANCELLED,
                            OrderStatusLog::SOURCE_ADMIN,
                            trim((string) $data['status_reason']),
                            array_filter([
                                'admin_user_id' => auth('admin')->id(),
                                'awb' => $record->awb_number,
                            ]),
                            [],
                            auth('admin')->id()
                        );
                        $record->delete();

                        Notification::make()
                            ->title("Order {$record->order_number} cancelled & archived with reason.")
                            ->warning()
                            ->send();
                    }),

                EditAction::make(),
                RestoreAction::make(),
            ]);
    }
}
