<?php

namespace App\Filament\Resources\Orders\Schemas;

use App\Models\Order;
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
                                    ->disabled(),

                                TextInput::make('user_id')
                                    ->label('User ID / Email')
                                    ->formatStateUsing(fn ($state, ?\App\Models\Order $record) => $record?->user
                                        ? "#USR-{$record->user->id} ({$record->user->email})"
                                        : ($state ? "#USR-{$state}" : '—'))
                                    ->disabled(),

                                TextInput::make('payment_method')
                                    ->label('Payment Method')
                                    ->formatStateUsing(fn (?string $state) => Order::PAYMENT_METHODS[$state] ?? strtoupper((string) $state))
                                    ->disabled(),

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
                                            $unit = e($item['unit'] ?? '');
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
                                            <div style='display:flex;justify-content:flex-end;gap:18px;margin-top:10px;font-size:13px;color:#4A372B;'>
                                                <span>Subtotal: <strong>₹{$record->subtotal}</strong></span>
                                                <span>Delivery: <strong>₹{$record->delivery_fee}</strong></span>
                                                <span style='font-size:15px;color:#2B1810;'>Payable: <strong>₹{$record->total_amount}</strong></span>
                                            </div>
                                        </div>";

                                        return new HtmlString($html);
                                    }),
                            ]),
                    ])->columnSpan(['default' => 1, 'lg' => 2]),

                    Group::make([
                        Section::make('Order Status & Reason')
                            ->description('Update status or record a rejection/cancellation reason for future Order ID lookup.')
                            ->schema([
                                Select::make('status')
                                    ->label('Order Status')
                                    ->options(Order::STATUSES)
                                    ->required()
                                    ->native(false),

                                Textarea::make('status_reason')
                                    ->label('Cancellation / Status Reason')
                                    ->rows(3)
                                    ->placeholder('e.g. Stock unavailable, Customer requested cancel, Delivery area out of range')
                                    ->helperText('Saved permanently with the Order ID so you can explain it to the customer anytime.'),

                                Textarea::make('admin_notes')
                                    ->label('Internal Notes (Optional)')
                                    ->rows(2)
                                    ->placeholder('Optional note for staff only...'),
                            ]),
                    ])->columnSpan(['default' => 1, 'lg' => 1]),
                ]),
        ]);
    }
}

