<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Shipping Label - {{ $order->order_number }}</title>
    <style>
        body { font-family: DejaVu Sans, sans-serif; font-size: 12px; color: #1F2937; margin: 18px; }
        .box { border: 2px solid #111827; padding: 14px; }
        .header-table { width: 100%; border-collapse: collapse; border-bottom: 1px solid #D1D5DB; margin-bottom: 10px; }
        .header-table td { vertical-align: top; padding-bottom: 10px; }
        .brand { font-size: 16px; font-weight: bold; color: #111827; }
        .awb { font-family: monospace; font-size: 15px; font-weight: bold; margin-top: 4px; }
        .badge { display: inline-block; padding: 3px 8px; border: 1px solid #111827; font-weight: bold; font-size: 11px; }
        .grid { width: 100%; border-collapse: collapse; margin-top: 10px; }
        .grid th, .grid td { border: 1px solid #D1D5DB; padding: 6px 8px; text-align: left; }
        .grid th { background: #F3F4F6; font-size: 11px; }
        .muted { color: #6B7280; font-size: 11px; }
        .section-title { font-weight: bold; font-size: 11px; text-transform: uppercase; color: #4B5563; margin-bottom: 4px; }
        .barcode-img { max-height: 55px; margin-top: 6px; }
    </style>
</head>
<body>
    @php
        $brand = $setting?->seller_name ?: (\App\Models\Setting::val('brand_name') ?: \App\Models\Setting::val('business_legal_name') ?: 'Store');
    @endphp
    <div class="box">
        <table class="header-table">
            <tr>
                <td style="width: 65%;">
                    <div class="brand">{{ strtoupper($brand) }} — DELHIVERY</div>
                    <div class="awb">AWB: {{ $order->awb_number }}</div>
                    @if(!empty($label['sort_code']))
                        <div class="muted">Sort Code: <strong>{{ $label['sort_code'] }}</strong></div>
                    @endif
                    @if(!empty($label['barcode']) && str_starts_with((string) $label['barcode'], 'data:image'))
                        <img src="{{ $label['barcode'] }}" class="barcode-img" alt="AWB Barcode">
                    @endif
                </td>
                <td style="width: 35%; text-align: right;">
                    <span class="badge">{{ $order->payment_method === 'cod' ? 'COD: Rs. ' . $order->total_amount : 'PREPAID' }}</span>
                    <div class="muted" style="margin-top: 6px;">Order: <strong>{{ $order->order_number }}</strong></div>
                    <div class="muted">Date: {{ $order->created_at?->format('d M Y') }}</div>
                </td>
            </tr>
        </table>

        <table style="width: 100%; border-collapse: collapse; margin-bottom: 10px;">
            <tr>
                <td style="width: 55%; vertical-align: top; padding-right: 12px;">
                    <div class="section-title">Deliver To</div>
                    <div><strong>{{ $label['name'] ?? $order->customer_name }}</strong></div>
                    <div>{{ $label['address'] ?? $order->address }}@if($order->landmark), Near {{ $order->landmark }}@endif</div>
                    <div>{{ $order->city }}@if($order->state), {{ $order->state }}@endif - <strong>{{ $label['pin'] ?? $order->pincode }}</strong></div>
                    <div>Phone: {{ $order->phone }}</div>
                </td>
                <td style="width: 45%; vertical-align: top; border-left: 1px solid #E5E7EB; padding-left: 12px;">
                    <div class="section-title">Shipped From</div>
                    <div><strong>{{ $brand }}</strong></div>
                    @if($setting?->pickup_location_name)
                        <div class="muted">Warehouse: {{ $setting->pickup_location_name }}</div>
                    @endif
                    @if($setting?->pickup_address)
                        <div>{{ $setting->pickup_address }}</div>
                    @endif
                    @if($setting?->pickup_city || $setting?->pickup_pin)
                        <div>{{ $setting->pickup_city }} {{ $setting->pickup_state }} - {{ $setting->pickup_pin }}</div>
                    @endif
                    @if($setting?->seller_gst_tin)
                        <div class="muted">GSTIN: {{ $setting->seller_gst_tin }}</div>
                    @endif
                </td>
            </tr>
        </table>

        <table class="grid">
            <thead>
                <tr>
                    <th>Item</th>
                    <th>Unit</th>
                    <th style="text-align:center;">Qty</th>
                    <th style="text-align:right;">Amount</th>
                </tr>
            </thead>
            <tbody>
                @foreach(($order->items ?? []) as $item)
                    <tr>
                        <td>{{ $item['name'] ?? 'Item' }}</td>
                        <td>{{ $item['unit'] ?? $item['weight'] ?? 'Pack' }}</td>
                        <td style="text-align:center;">{{ (int) ($item['qty'] ?? 1) }}</td>
                        <td style="text-align:right;">Rs. {{ ((int) ($item['price'] ?? 0)) * ((int) ($item['qty'] ?? 1)) }}</td>
                    </tr>
                @endforeach
            </tbody>
        </table>

        <div style="text-align: right; margin-top: 8px; font-weight: bold;">
            Total Payable: Rs. {{ $order->total_amount }} ({{ strtoupper((string) $order->payment_method) }})
        </div>
    </div>
</body>
</html>
