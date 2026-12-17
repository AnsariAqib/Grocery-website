<?php

namespace App\Filament\Resources\Orders\Schemas;

use App\Filament\Resources\Payments\PaymentResource;
use App\Models\Order;
use App\Models\OrderStatusLog;
use Filament\Forms\Components\Placeholder;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Schemas\Components\Grid;
use Filament\Schemas\Components\Group;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Illuminate\Support\HtmlString;

class OrderForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema->components([
            Grid::make(['default' => 1, 'lg' => 3])
                ->columnSpanFull()
                ->schema([
                    Group::make([
                        Section::make('Order & Customer Details')
                            ->schema([
                                TextInput::make('order_number')
                                    ->label('Order ID')
                                    ->disabled()
                                    ->dehydrated(false),

                                TextInput::make('user_id')
                                    ->label('User ID / Email')
                                    ->formatStateUsing(function ($state, ?Order $record): string {
                                        if ($record?->user) {
                                            return "#USR-{$record->user->id} ({$record->user->email})";
                                        }
                                        if ($state) {
                                            return "#USR-{$state}";
                                        }
                                        if (filled($record?->customer_email)) {
                                            return "Guest ({$record->customer_email})";
                                        }

                                        return 'Guest';
                                    })
                                    ->disabled()
                                    ->dehydrated(false),

                                TextInput::make('customer_email')
                                    ->label('Customer Email')
                                    ->email()
                                    ->maxLength(255)
                                    ->placeholder('—'),

                                TextInput::make('payment_method')
                                    ->label('Payment Method')
                                    ->formatStateUsing(fn (?string $state) => Order::PAYMENT_METHODS[$state] ?? strtoupper((string) $state))
                                    ->disabled()
                                    ->dehydrated(false),

                                TextInput::make('payment_status')
                                    ->label('Payment Status')
                                    ->formatStateUsing(fn (?string $state) => ucfirst((string) ($state ?: 'unpaid')))
                                    ->disabled()
                                    ->dehydrated(false),

                                TextInput::make('customer_name')
                                    ->label('Customer Name')
                                    ->required()
                                    ->maxLength(120),

                                TextInput::make('phone')
                                    ->label('Phone Number')
                                    ->required()
                                    ->maxLength(30),

                                Textarea::make('address')
                                    ->label('Delivery Address')
                                    ->rows(2)
                                    ->required()
                                    ->columnSpanFull(),

                                TextInput::make('landmark')
                                    ->label('Landmark')
                                    ->required()
                                    ->maxLength(255),

                                TextInput::make('city')
                                    ->label('City')
                                    ->maxLength(100),

                                TextInput::make('state')
                                    ->label('State')
                                    ->required()
                                    ->maxLength(100),

                                TextInput::make('pincode')
                                    ->label('Pincode')
                                    ->maxLength(20),
                            ])
                            ->columns(2),

                        Section::make('Ordered Items & Totals')
                            ->schema([
                                Placeholder::make('items_summary')
                                    ->hiddenLabel()
                                    ->content(function (?Order $record): HtmlString {
                                        if (! $record || empty($record->items)) {
                                            return new HtmlString('<span style="color:#7C6A5B;">No items recorded.</span>');
                                        }

                                        $rows = '';
                                        foreach ($record->items as $item) {
                                            $name = e($item['name'] ?? 'Item');
                                            $unit = e($item['unit'] ?? $item['weight'] ?? 'Pack');
                                            $qty = (int) ($item['qty'] ?? 1);
                                            $price = (int) ($item['price'] ?? 0);
                                            $lineTotal = $qty * $price;
                                            $rows .= "<tr style='border-bottom:1px solid #EFE7DC;'>
                                                <td style='padding:8px 6px;font-weight:600;color:#2B1810;'>{$name} <span style='color:#7C6A5B;font-weight:400;'>({$unit})</span></td>
                                                <td style='padding:8px 6px;text-align:center;'>{$qty}</td>
                                                <td style='padding:8px 6px;text-align:right;'>₹{$price}</td>
                                                <td style='padding:8px 6px;text-align:right;font-weight:700;'>₹{$lineTotal}</td>
                                            </tr>";
                                        }

                                        $extra = '';
                                        if ((int) $record->coupon_discount > 0) {
                                            $code = e((string) $record->coupon_code);
                                            $extra .= "<span>Coupon ({$code}): <strong style='color:#067647;'>-₹{$record->coupon_discount}</strong></span>";
                                        }
                                        if ((float) $record->gst_total > 0) {
                                            if ($record->gst_type === 'intra') {
                                                $extra .= '<span>CGST: <strong>₹'.number_format((float) $record->cgst_amount, 2).'</strong></span>';
                                                $extra .= '<span>SGST: <strong>₹'.number_format((float) $record->sgst_amount, 2).'</strong></span>';
                                            } elseif ($record->gst_type === 'inter') {
                                                $extra .= '<span>IGST: <strong>₹'.number_format((float) $record->igst_amount, 2).'</strong></span>';
                                            }
                                        }
                                        $deliveryText = (int) $record->delivery_fee > 0 ? "₹{$record->delivery_fee}" : 'FREE';

                                        $html = "<div style='overflow-x:auto;'>
                                            <table style='width:100%;border-collapse:collapse;font-size:13px;'>
                                                <thead>
                                                    <tr style='background:#FAF5EE;text-align:left;color:#4A372B;'>
                                                        <th style='padding:8px 6px;'>Item</th>
                                                        <th style='padding:8px 6px;text-align:center;'>Qty</th>
                                                        <th style='padding:8px 6px;text-align:right;'>Price</th>
                                                        <th style='padding:8px 6px;text-align:right;'>Total</th>
                                                    </tr>
                                                </thead>
                                                <tbody>{$rows}</tbody>
                                            </table>
                                            <div style='display:flex;flex-wrap:wrap;justify-content:flex-end;gap:14px;margin-top:10px;font-size:13px;color:#4A372B;'>
                                                <span>Subtotal: <strong>₹{$record->subtotal}</strong></span>
                                                {$extra}
                                                <span>Delivery: <strong>{$deliveryText}</strong></span>
                                                <span style='font-size:15px;color:#2B1810;'>Payable: <strong>₹{$record->total_amount}</strong></span>
                                            </div>
                                        </div>";

                                        return new HtmlString($html);
                                    }),
                            ]),

                        Section::make('Order Status Timeline')
                            ->description('Immutable audit history of automatic lifecycle events, Delhivery scans, and Super Admin overrides.')
                            ->schema([
                                Placeholder::make('status_timeline')
                                    ->hiddenLabel()
                                    ->content(function (?Order $record): HtmlString {
                                        if (! $record) {
                                            return new HtmlString('<span style="color:#7C6A5B;">No status logs yet.</span>');
                                        }

                                        $logs = $record->statusLogs()->with('user')->get();
                                        if ($logs->isEmpty()) {
                                            return new HtmlString('<span style="color:#7C6A5B;">No status transitions recorded yet.</span>');
                                        }

                                        $itemsHtml = '';
                                        foreach ($logs as $log) {
                                            /** @var OrderStatusLog $log */
                                            $time = e($log->created_at?->format('d M Y, h:i A') ?? '');
                                            $human = e($log->created_at?->diffForHumans() ?? '');
                                            $from = e(Order::STATUSES[$log->from_status] ?? ucfirst((string) ($log->from_status ?? 'New')));
                                            $to = e(Order::STATUSES[$log->to_status] ?? ucfirst((string) $log->to_status));
                                            $source = e(str_replace('_', ' ', ucfirst((string) $log->source)));
                                            $actor = $log->user
                                                ? e($log->user->name.' ('.$log->user->email.')')
                                                : 'System / Courier';
                                            $reason = filled($log->reason) ? '<div style="margin-top:4px;font-size:12px;color:#4A372B;"><strong>Reason / Remark:</strong> '.e($log->reason).'</div>' : '';

                                            $loc = is_array($log->meta) && ! empty($log->meta['location'])
                                                ? '<span style="color:#6E5A49;font-size:12px;"> · '.e((string) $log->meta['location']).'</span>'
                                                : '';

                                            $badgeBg = $log->source === OrderStatusLog::SOURCE_SUPER_ADMIN_OVERRIDE ? '#FEE2E2' : '#FAF5EE';
                                            $badgeColor = $log->source === OrderStatusLog::SOURCE_SUPER_ADMIN_OVERRIDE ? '#B91C1C' : '#4A372B';

                                            $emailNote = $log->email_notified_at
                                                ? '<div style="margin-top:4px;display:inline-flex;align-items:center;gap:4px;padding:2px 8px;border-radius:999px;background:#DCFCE7;color:#15803D;font-size:11px;font-weight:700;">&#9993; Email sent · '.e($log->email_notified_at->format('d M Y, h:i A')).'</div>'
                                                : '';

                                            $itemsHtml .= "<div style='padding:10px 12px;border:1px solid #EFE7DC;border-radius:10px;background:#FFFFFF;margin-bottom:8px;'>
                                                <div style='display:flex;justify-content:space-between;align-items:center;gap:8px;flex-wrap:wrap;'>
                                                    <div style='font-size:13px;font-weight:700;color:#2B1810;'>{$from} &rarr; {$to}{$loc}</div>
                                                    <span style='padding:2px 8px;border-radius:999px;font-size:11px;font-weight:700;background:{$badgeBg};color:{$badgeColor};'>{$source}</span>
                                                </div>
                                                <div style='margin-top:3px;font-size:11.5px;color:#7C6A5B;'>{$time} ({$human}) · Actor: {$actor}</div>
                                                {$reason}
                                                {$emailNote}
                                            </div>";
                                        }

                                        return new HtmlString("<div>{$itemsHtml}</div>");
                                    }),
                            ]),
                    ])->columnSpan(['default' => 1, 'lg' => 2]),

                    Group::make([
                        Section::make('Order & Courier Status (Read-Only)')
                            ->description('Updated automatically by Delhivery tracking & payment verification. Use Super Admin Override for exceptional manual changes.')
                            ->schema([
                                Select::make('status')
                                    ->label('Order Status')
                                    ->options(Order::STATUSES)
                                    ->disabled()
                                    ->dehydrated(false)
                                    ->native(false),

                                Placeholder::make('delhivery_summary')
                                    ->label('Delhivery Shipment')
                                    ->content(function (?Order $record): HtmlString {
                                        if (! $record) {
                                            return new HtmlString('—');
                                        }

                                        $awbHtml = filled($record->awb_number)
                                            ? "<a href='https://www.delhivery.com/track-v2/package/".e($record->awb_number)."' target='_blank' rel='noopener' style='font-family:monospace;font-weight:700;color:#1D4ED8;text-decoration:underline;'>".e($record->awb_number)." ↗</a>"
                                            : '<span style="color:#7C6A5B;">Not manifested yet</span>';

                                        $courierStatus = e($record->delhivery_status ?: '—');
                                        $location = filled($record->delhivery_location) ? ' · '.e($record->delhivery_location) : '';
                                        $lastSync = e($record->last_tracked_at?->diffForHumans() ?? 'Never');

                                        $alert = '';
                                        if (filled($record->shipment_error)) {
                                            $alert .= "<div style='margin-top:8px;padding:8px 10px;border-radius:8px;background:#FEF2F2;border:1px solid #FECACA;color:#B91C1C;font-size:12px;'><strong>Shipment Error:</strong> ".e($record->shipment_error)."</div>";
                                        }

                                        if ($record->needsRefundReview()) {
                                            $paymentsUrl = e(PaymentResource::getUrl('index'));
                                            $alert .= "<div style='margin-top:8px;padding:8px 10px;border-radius:8px;background:#FFF7ED;border:1px solid #FDBA74;color:#9A3412;font-size:12px;'>
                                                <strong>Refund Pending:</strong> Prepaid order is ".e($record->status_label).".
                                                <a href='{$paymentsUrl}' style='font-weight:700;text-decoration:underline;color:#9A3412;margin-left:4px;'>Open Payments Panel →</a>
                                            </div>";
                                        }

                                        return new HtmlString("
                                            <div style='font-size:13px;line-height:1.55;color:#2B1810;'>
                                                <div><strong>AWB:</strong> {$awbHtml}</div>
                                                <div><strong>Courier Status:</strong> {$courierStatus}{$location}</div>
                                                <div><strong>Last Synced:</strong> {$lastSync}</div>
                                                {$alert}
                                            </div>
                                        ");
                                    }),

                                Textarea::make('status_reason')
                                    ->label('Customer-Visible Status Reason')
                                    ->rows(2)
                                    ->disabled()
                                    ->dehydrated(false),

                                Textarea::make('admin_notes')
                                    ->label('Internal Notes (Staff Only)')
                                    ->rows(3)
                                    ->placeholder('Internal notes are never shown to customers...')
                                    ->helperText('Only internal admin notes can be edited here.'),
                            ]),
                    ])->columnSpan(['default' => 1, 'lg' => 1]),
                ]),
        ]);
    }
}
