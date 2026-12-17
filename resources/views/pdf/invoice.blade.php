<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Tax Invoice - {{ $order->order_number }}</title>
    <style>
        body { font-family: DejaVu Sans, sans-serif; font-size: 11.5px; color: #1F2937; margin: 20px; line-height: 1.45; }
        .wrap { border: 1px solid #D1D5DB; padding: 18px; }
        .top-table { width: 100%; border-collapse: collapse; border-bottom: 2px solid #1A0E07; margin-bottom: 14px; }
        .top-table td { vertical-align: top; padding-bottom: 12px; }
        .brand { font-size: 18px; font-weight: bold; color: #1A0E07; margin-bottom: 4px; }
        .inv-title { font-size: 18px; font-weight: bold; color: #1A0E07; text-align: right; letter-spacing: 0.5px; }
        .muted { color: #6B7280; font-size: 10.5px; }
        .meta-table { width: 100%; border-collapse: collapse; margin-bottom: 14px; }
        .meta-table td { width: 50%; vertical-align: top; padding: 10px; border: 1px solid #E5E7EB; background: #FAF5EE; }
        .sec-label { font-size: 10px; font-weight: bold; text-transform: uppercase; color: #6B7280; margin-bottom: 4px; letter-spacing: 0.5px; }
        .items-table { width: 100%; border-collapse: collapse; margin-top: 6px; }
        .items-table th { background: #1A0E07; color: #FFFFFF; padding: 7px 8px; font-size: 10.5px; text-align: left; }
        .items-table td { border-bottom: 1px solid #E5E7EB; padding: 7px 8px; vertical-align: top; }
        .num { text-align: right; }
        .center { text-align: center; }
        .summary-wrap { width: 100%; border-collapse: collapse; margin-top: 14px; }
        .summary-wrap td { vertical-align: top; }
        .totals-table { width: 100%; border-collapse: collapse; }
        .totals-table td { padding: 4px 8px; font-size: 11px; border-bottom: 1px solid #F3F4F6; }
        .totals-table tr.grand td { border-top: 2px solid #1A0E07; border-bottom: 2px solid #1A0E07; font-size: 13px; font-weight: bold; background: #FEF3C7; padding: 7px 8px; color: #1A0E07; }
        .badge { display: inline-block; padding: 2px 7px; border-radius: 4px; font-size: 10px; font-weight: bold; border: 1px solid #D1D5DB; background: #F9FAFB; }
        .footer { margin-top: 18px; padding-top: 10px; border-top: 1px solid #E5E7EB; text-align: center; font-size: 10px; color: #6B7280; }
    </style>
</head>
<body>
    <div class="wrap">
        <table class="top-table">
            <tr>
                <td style="width: 60%;">
                    <div class="brand">{{ $seller['name'] }}</div>
                    @if($seller['gstin'])
                        <div><strong>GSTIN:</strong> {{ $seller['gstin'] }}</div>
                    @endif
                    @if($seller['address'])
                        <div class="muted">{{ $seller['address'] }}</div>
                    @endif
                    @if($seller['city_state_pin'])
                        <div class="muted">{{ $seller['city_state_pin'] }}</div>
                    @endif
                    @if($seller['phone'] || $seller['email'])
                        <div class="muted">
                            @if($seller['phone']) Ph: {{ $seller['phone'] }} @endif
                            @if($seller['phone'] && $seller['email']) | @endif
                            @if($seller['email']) {{ $seller['email'] }} @endif
                        </div>
                    @endif
                </td>
                <td style="width: 40%; text-align: right;">
                    <div class="inv-title">TAX INVOICE</div>
                    <div><strong>Invoice No:</strong> INV-{{ $order->order_number }}</div>
                    <div><strong>Order No:</strong> {{ $order->order_number }}</div>
                    <div class="muted"><strong>Order Date:</strong> {{ $order->created_at?->format('d M Y, h:i A') }}</div>
                    <div style="margin-top: 4px;">
                        <span class="badge">{{ strtoupper((string) $order->payment_method) }} — {{ strtoupper((string) ($order->payment_status ?: 'unpaid')) }}</span>
                    </div>
                </td>
            </tr>
        </table>

        <table class="meta-table">
            <tr>
                <td>
                    <div class="sec-label">Billed &amp; Shipped To</div>
                    <div><strong>{{ $order->customer_name }}</strong></div>
                    <div>{{ $order->address }}@if($order->landmark), Near {{ $order->landmark }}@endif</div>
                    <div>{{ $order->city }}@if($order->state), {{ $order->state }}@endif - {{ $order->pincode }}</div>
                    <div>Phone: {{ $order->phone }}</div>
                    @if($order->notificationEmail())
                        <div>Email: {{ $order->notificationEmail() }}</div>
                    @endif
                </td>
                <td>
                    <div class="sec-label">Supply &amp; Dispatch Details</div>
                    <div><strong>Place of Supply:</strong> {{ $order->state ?: 'N/A' }}</div>
                    @if($seller['state'])
                        <div><strong>Origin State:</strong> {{ $seller['state'] }}</div>
                    @endif
                    <div>
                        <strong>Tax Type:</strong>
                        @if($order->gst_type === 'intra')
                            Intra-State (CGST + SGST)
                        @elseif($order->gst_type === 'inter')
                            Inter-State (IGST)
                        @else
                            Exempt / No GST
                        @endif
                    </div>
                    @if($order->awb_number)
                        <div><strong>Courier / AWB:</strong> {{ ucfirst((string) ($order->courier_name ?: 'Delhivery')) }} ({{ $order->awb_number }})</div>
                    @endif
                </td>
            </tr>
        </table>

        <table class="items-table">
            <thead>
                <tr>
                    <th style="width: 5%;">#</th>
                    <th style="width: 39%;">Item Description</th>
                    <th style="width: 14%;">Pack</th>
                    <th class="center" style="width: 8%;">Qty</th>
                    <th class="num" style="width: 11%;">MRP</th>
                    <th class="num" style="width: 11%;">Rate</th>
                    <th class="num" style="width: 12%;">Amount</th>
                </tr>
            </thead>
            <tbody>
                @foreach(($order->items ?? []) as $idx => $item)
                    @php
                        $qty = (int) ($item['qty'] ?? 1);
                        $price = (int) ($item['price'] ?? 0);
                        $mrp = (int) ($item['mrp'] ?? $price);
                    @endphp
                    <tr>
                        <td>{{ $idx + 1 }}</td>
                        <td>
                            <strong>{{ $item['name'] ?? 'Item' }}</strong>
                            @if(isset($item['gst_rate']) && $item['gst_rate'] !== null)
                                <div class="muted">GST {{ rtrim(rtrim(number_format((float) $item['gst_rate'], 2), '0'), '.') }}%</div>
                            @endif
                        </td>
                        <td>{{ $item['unit'] ?? $item['weight'] ?? 'Pack' }}</td>
                        <td class="center">{{ $qty }}</td>
                        <td class="num">Rs. {{ $mrp }}</td>
                        <td class="num">Rs. {{ $price }}</td>
                        <td class="num"><strong>Rs. {{ $price * $qty }}</strong></td>
                    </tr>
                @endforeach
            </tbody>
        </table>

        <table class="summary-wrap">
            <tr>
                <td style="width: 52%; padding-right: 16px;">
                    <div class="sec-label">Order Notes</div>
                    <div class="muted">
                        Order Status: <strong>{{ $order->status_label }}</strong><br>
                        @if($order->coupon_code)
                            Applied Coupon: <strong>{{ $order->coupon_code }}</strong><br>
                        @endif
                        This is a computer-generated invoice and does not require a physical signature.
                    </div>
                </td>
                <td style="width: 48%;">
                    <table class="totals-table">
                        <tr>
                            <td>Items MRP Total</td>
                            <td class="num">Rs. {{ (int) $order->mrp_total }}</td>
                        </tr>
                        @if((int) $order->discount_total > 0)
                            <tr>
                                <td>Item Discount</td>
                                <td class="num">- Rs. {{ (int) $order->discount_total }}</td>
                            </tr>
                        @endif
                        @if((int) $order->coupon_discount > 0)
                            <tr>
                                <td>Coupon Discount ({{ $order->coupon_code }})</td>
                                <td class="num">- Rs. {{ (int) $order->coupon_discount }}</td>
                            </tr>
                        @endif
                        <tr>
                            <td>Taxable Value</td>
                            <td class="num">Rs. {{ number_format((float) $order->taxable_amount, 2) }}</td>
                        </tr>
                        @if($order->gst_type === 'intra' && (float) $order->gst_total > 0)
                            @php
                                $taxBase = (float) $order->taxable_amount;
                                $cgstPct = $taxBase > 0 ? round(((float) $order->cgst_amount / $taxBase) * 100, 2) : ((float) $order->gst_rate / 2);
                                $sgstPct = $taxBase > 0 ? round(((float) $order->sgst_amount / $taxBase) * 100, 2) : ((float) $order->gst_rate / 2);
                            @endphp
                            <tr>
                                <td>CGST ({{ rtrim(rtrim(number_format($cgstPct, 2), '0'), '.') }}%)</td>
                                <td class="num">Rs. {{ number_format((float) $order->cgst_amount, 2) }}</td>
                            </tr>
                            <tr>
                                <td>SGST ({{ rtrim(rtrim(number_format($sgstPct, 2), '0'), '.') }}%)</td>
                                <td class="num">Rs. {{ number_format((float) $order->sgst_amount, 2) }}</td>
                            </tr>
                        @elseif($order->gst_type === 'inter' && (float) $order->gst_total > 0)
                            <tr>
                                <td>IGST ({{ rtrim(rtrim(number_format((float) $order->gst_rate, 2), '0'), '.') }}%)</td>
                                <td class="num">Rs. {{ number_format((float) $order->igst_amount, 2) }}</td>
                            </tr>
                        @endif
                        <tr>
                            <td>Delivery Charges</td>
                            <td class="num">{{ (int) $order->delivery_fee > 0 ? 'Rs. ' . (int) $order->delivery_fee : 'FREE' }}</td>
                        </tr>
                        <tr class="grand">
                            <td>Grand Total</td>
                            <td class="num">Rs. {{ (int) $order->total_amount }}</td>
                        </tr>
                    </table>
                </td>
            </tr>
        </table>

        <div class="footer">
            Thank you for shopping with {{ $seller['name'] }}!
        </div>
    </div>
</body>
</html>
