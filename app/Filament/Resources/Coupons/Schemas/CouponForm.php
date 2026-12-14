<?php

namespace App\Filament\Resources\Coupons\Schemas;

use App\Models\Coupon;
use Filament\Forms\Components\DateTimePicker;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Schema;

class CouponForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema->components([
            Section::make('Coupon Details')
                ->schema([
                    TextInput::make('code')
                        ->label('Coupon Code')
                        ->required()
                        ->maxLength(50)
                        ->unique(ignoreRecord: true)
                        ->placeholder('SAVE10')
                        ->helperText('Automatically converted to uppercase.')
                        ->dehydrateStateUsing(fn (?string $state): string => strtoupper(trim((string) $state))),

                    Select::make('type')
                        ->label('Discount Type')
                        ->options([
                            Coupon::TYPE_FIXED => 'Fixed Amount (₹)',
                            Coupon::TYPE_PERCENT => 'Percentage (%)',
                        ])
                        ->default(Coupon::TYPE_FIXED)
                        ->required()
                        ->live()
                        ->native(false),

                    TextInput::make('value')
                        ->label(fn (Get $get): string => $get('type') === Coupon::TYPE_PERCENT ? 'Discount Percentage (%)' : 'Discount Amount (₹)')
                        ->numeric()
                        ->required()
                        ->minValue(1)
                        ->maxValue(fn (Get $get): int => $get('type') === Coupon::TYPE_PERCENT ? 100 : 100000),

                    TextInput::make('max_discount')
                        ->label('Max Discount Cap (₹)')
                        ->numeric()
                        ->minValue(1)
                        ->visible(fn (Get $get): bool => $get('type') === Coupon::TYPE_PERCENT)
                        ->helperText('Optional maximum discount in rupees for percentage coupons.'),

                    TextInput::make('min_order_amount')
                        ->label('Minimum Order Subtotal (₹)')
                        ->numeric()
                        ->default(0)
                        ->minValue(0),

                    TextInput::make('description')
                        ->label('Short Note / Description')
                        ->maxLength(255)
                        ->placeholder('10% off on orders above ₹499')
                        ->columnSpanFull(),
                ])
                ->columns(2),

            Section::make('Limits & Schedule')
                ->schema([
                    TextInput::make('usage_limit')
                        ->label('Total Usage Limit')
                        ->numeric()
                        ->minValue(1)
                        ->helperText('Leave blank for unlimited total uses.'),

                    TextInput::make('per_user_limit')
                        ->label('Per-Customer Limit')
                        ->numeric()
                        ->minValue(1)
                        ->helperText('Leave blank for unlimited uses per customer.'),

                    DateTimePicker::make('starts_at')
                        ->label('Starts At')
                        ->native(false),

                    DateTimePicker::make('expires_at')
                        ->label('Expires At')
                        ->native(false),

                    Toggle::make('is_active')
                        ->label('Active')
                        ->default(true)
                        ->inline(false),
                ])
                ->columns(2),
        ]);
    }
}
