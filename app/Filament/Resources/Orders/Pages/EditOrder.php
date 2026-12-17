<?php

namespace App\Filament\Resources\Orders\Pages;

use App\Filament\Resources\Orders\OrderResource;
use App\Models\Order;
use App\Models\ShippingSetting;
use App\Services\DelhiveryService;
use App\Services\InvoiceService;
use App\Services\OrderNotificationService;
use Barryvdh\DomPDF\Facade\Pdf;
use Filament\Actions\Action;
use Filament\Actions\RestoreAction;
use Filament\Forms\Components\Placeholder;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\EditRecord;
use Illuminate\Support\HtmlString;
use Symfony\Component\HttpFoundation\StreamedResponse;

class EditOrder extends EditRecord
{
    protected static string $resource = OrderResource::class;

    public function mount(int|string $record): void
    {
        parent::mount($record);

        if ($this->record instanceof Order && ! $this->record->trashed()) {
            try {
                $result = app(DelhiveryService::class)->syncOrderResult($this->record, false);
                if ($result['updated']) {
                    $this->record->refresh();
                    $this->fillForm();
                }
            } catch (\Throwable) {
                // Soft fail: never crash the edit page when Delhivery is slow/unavailable
            }
        }
    }

    /**
     * Defense-in-depth: normal Edit save must never alter lifecycle status, AWB, or payment_status.
     *
     * @param  array<string, mixed>  $data
     * @return array<string, mixed>
     */
    protected function mutateFormDataBeforeSave(array $data): array
    {
        unset(
            $data['status'],
            $data['status_reason'],
            $data['awb_number'],
            $data['payment_status']
        );

        return $data;
    }

    protected function getHeaderActions(): array
    {
        return [
            Action::make('retryShipment')
                ->label('Retry Shipment')
                ->icon('heroicon-o-paper-airplane')
                ->color('warning')
                ->visible(fn (): bool => $this->record instanceof Order
                    && ! $this->record->trashed()
                    && $this->record->status === Order::STATUS_CONFIRMED
                    && blank($this->record->awb_number))
                ->action(function (DelhiveryService $delhivery): void {
                    /** @var Order $order */
                    $order = $this->record;
                    $ok = $delhivery->createShipment($order);
                    $order->refresh();
                    $this->fillForm();

                    if ($ok) {
                        Notification::make()
                            ->title("Shipment created: AWB {$order->awb_number}")
                            ->success()
                            ->send();
                    } else {
                        Notification::make()
                            ->title('Shipment creation failed')
                            ->body($order->shipment_error ?: 'Delhivery could not create shipment.')
                            ->warning()
                            ->send();
                    }
                }),

            Action::make('downloadInvoice')
                ->label('Download Invoice')
                ->icon('heroicon-o-document-text')
                ->color('gray')
                ->visible(fn (): bool => $this->record instanceof Order)
                ->action(fn (InvoiceService $invoices): StreamedResponse => $invoices->downloadStream($this->record)),

            Action::make('downloadLabel')
                ->label('Download Label')
                ->icon('heroicon-o-document-arrow-down')
                ->color('gray')
                ->visible(fn (): bool => $this->record instanceof Order && filled($this->record->awb_number))
                ->action(function (DelhiveryService $delhivery): StreamedResponse {
                    /** @var Order $order */
                    $order = $this->record;
                    $label = $delhivery->getLabel($order) ?? [];
                    $setting = ShippingSetting::query()
                        ->where('provider', ShippingSetting::PROVIDER_DELHIVERY)
                        ->first();

                    $pdf = Pdf::loadView('pdf.delhivery-label', [
                        'order' => $order,
                        'label' => $label,
                        'setting' => $setting,
                    ]);

                    return response()->streamDownload(
                        fn () => print ($pdf->output()),
                        "label-{$order->order_number}.pdf"
                    );
                }),

            Action::make('track')
                ->label('Track')
                ->icon('heroicon-o-map-pin')
                ->color('gray')
                ->visible(fn (): bool => $this->record instanceof Order && filled($this->record->awb_number))
                ->url(fn (): string => 'https://www.delhivery.com/track-v2/package/'.$this->record->awb_number, shouldOpenInNewTab: true),

            Action::make('syncNow')
                ->label('Sync Now')
                ->icon('heroicon-o-arrow-path')
                ->color('info')
                ->visible(fn (): bool => $this->record instanceof Order
                    && ! $this->record->trashed()
                    && filled($this->record->awb_number)
                    && in_array($this->record->status, [
                        Order::STATUS_PACKED,
                        Order::STATUS_SHIPPED,
                        Order::STATUS_DELIVERY_FAILED,
                    ], true))
                ->action(function (DelhiveryService $delhivery): void {
                    /** @var Order $order */
                    $order = $this->record;
                    $result = $delhivery->syncOrderResult($order, true);
                    $order->refresh();

                    if (! $result['ok']) {
                        Notification::make()
                            ->title('Delhivery sync unavailable')
                            ->body($result['message'])
                            ->warning()
                            ->send();

                        return;
                    }

                    if ($result['updated']) {
                        $this->fillForm();
                        Notification::make()
                            ->title('Tracking updated')
                            ->body($result['message'])
                            ->success()
                            ->send();

                        return;
                    }

                    Notification::make()
                        ->title('Tracking up to date')
                        ->body($result['message'])
                        ->info()
                        ->send();
                }),

            Action::make('resendLastEmail')
                ->label('Resend Last Email')
                ->icon('heroicon-o-envelope')
                ->color('gray')
                ->requiresConfirmation()
                ->modalHeading('Resend Customer Status Email')
                ->modalDescription(fn (): string => "Send an email notification for the current status ({$this->record->status_label}) to {$this->record->notificationEmail()}?")
                ->visible(fn (): bool => $this->record instanceof Order
                    && filled($this->record->notificationEmail())
                    && in_array($this->record->status, OrderNotificationService::NOTIFIABLE_STATUSES, true))
                ->action(function (OrderNotificationService $notifications): void {
                    /** @var Order $order */
                    $order = $this->record;
                    $result = $notifications->resendForOrder($order);

                    if ($result['ok']) {
                        $order->refresh();
                        Notification::make()
                            ->title('Email Sent')
                            ->body($result['message'])
                            ->success()
                            ->send();
                    } else {
                        Notification::make()
                            ->title('Email Not Sent')
                            ->body($result['message'])
                            ->warning()
                            ->send();
                    }
                }),

            Action::make('superAdminOverride')
                ->label('Super Admin Override')
                ->icon('heroicon-o-shield-exclamation')
                ->color('danger')
                ->visible(fn (): bool => (bool) auth('admin')->user()?->isSuperAdmin())
                ->fillForm(fn (): array => [
                    'to_status' => $this->record->status,
                    'reason' => '',
                ])
                ->schema([
                    Placeholder::make('reopen_warning')
                        ->hiddenLabel()
                        ->visible(fn (): bool => $this->record instanceof Order && (in_array($this->record->status, [Order::STATUS_CANCELLED, Order::STATUS_RTO], true) || filled($this->record->awb_number)))
                        ->content(new HtmlString(
                            '<div style="padding:10px 12px;border-radius:8px;background:#FFF7ED;border:1px solid #FDBA74;color:#9A3412;font-size:12.5px;">
                                <strong>Warning:</strong> Agar aap Cancelled/RTO order ko wapas <strong>Pending / Confirmed</strong> par reopen karte hain, to purana AWB Delhivery me cancelled/closed ho sakta hai. Isliye AWB, shipment_error aur tracking fields reset ho jayenge — naya shipment <strong>Retry Shipment</strong> button se banayein.
                            </div>'
                        )),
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
                        ->rows(3)
                        ->placeholder('Explain why manual Super Admin override is required (min 5 characters)...'),
                ])
                ->action(function (array $data): void {
                    $admin = auth('admin')->user();
                    if (! $admin || ! $admin->isSuperAdmin()) {
                        abort(403, 'Only Super Admins can override order status.');
                    }

                    /** @var Order $order */
                    $order = $this->record;
                    $changed = $order->forceTransitionTo(
                        (string) $data['to_status'],
                        $admin->id,
                        (string) $data['reason']
                    );

                    $order->refresh();
                    $this->fillForm();

                    if ($changed) {
                        Notification::make()
                            ->title("Super Admin override applied ({$order->status_label})")
                            ->success()
                            ->send();
                    } else {
                        Notification::make()
                            ->title('Status unchanged')
                            ->body('Selected status matches the current status.')
                            ->info()
                            ->send();
                    }
                }),

            RestoreAction::make(),
        ];
    }
}
