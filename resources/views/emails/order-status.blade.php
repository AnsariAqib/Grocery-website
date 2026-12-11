<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>{{ $emailData['subject'] }}</title>
</head>
<body style="margin:0;padding:0;background-color:#FAF5EE;font-family:-apple-system,BlinkMacSystemFont,'Segoe UI',Roboto,Helvetica,Arial,sans-serif;color:#2B1810;">
  <table role="presentation" width="100%" cellspacing="0" cellpadding="0" style="padding:28px 14px;">
    <tr>
      <td align="center">
        <table role="presentation" width="100%" cellspacing="0" cellpadding="0" style="max-width:580px;background:#FFFFFF;border:1px solid #EAE0D5;border-radius:16px;overflow:hidden;">
          <!-- Header -->
          <tr>
            <td style="background:#2B1810;padding:22px 26px;text-align:center;">
              <div style="font-size:21px;font-weight:800;letter-spacing:0.1em;color:#FFFFFF;">VIZORA FOODS</div>
              <div style="font-size:12px;color:#F5A60A;font-weight:700;margin-top:4px;text-transform:uppercase;letter-spacing:0.06em;">
                {{ $emailData['badge'] }}
              </div>
            </td>
          </tr>

          <!-- Body -->
          <tr>
            <td style="padding:26px 24px;">
              <p style="margin:0 0 10px;font-size:15px;line-height:1.5;">
                Hello <strong>{{ $emailData['customer_name'] }}</strong>,
              </p>

              <h1 style="margin:0 0 10px;font-size:20px;line-height:1.3;color:#2B1810;">
                {{ $emailData['headline'] }}
              </h1>

              <p style="margin:0 0 18px;font-size:14.5px;line-height:1.6;color:#5C4838;">
                {{ $emailData['intro'] }}
              </p>

              <!-- Order Summary Box -->
              <div style="background:#FAF5EE;border:1px solid #EAE0D5;border-radius:12px;padding:14px 16px;margin-bottom:18px;font-size:13.5px;line-height:1.6;">
                <div><strong>Order Number:</strong> #{{ $emailData['order_number'] }}</div>
                <div><strong>Order Status:</strong> {{ $emailData['status_label'] }}</div>
                <div><strong>Payment Method:</strong> {{ $emailData['payment_label'] }}</div>
                @if(!empty($emailData['awb_number']))
                  <div><strong>Courier:</strong> Delhivery (AWB: <span style="font-family:monospace;font-weight:700;">{{ $emailData['awb_number'] }}</span>)</div>
                @endif
                @if(!empty($emailData['location']))
                  <div><strong>Current Location:</strong> {{ $emailData['location'] }}</div>
                @endif
                @if(!empty($emailData['reason']))
                  <div style="margin-top:6px;"><strong>Note:</strong> {{ $emailData['reason'] }}</div>
                @endif
              </div>

              @if(!empty($emailData['refund_note']))
                <div style="background:#FFFBEB;border:1px solid #FDE68A;border-radius:10px;padding:12px 14px;margin-bottom:18px;font-size:13.5px;color:#92400E;line-height:1.5;">
                  {{ $emailData['refund_note'] }}
                </div>
              @endif

              <!-- CTA Buttons -->
              @if(!empty($emailData['tracking_url']))
                <div style="text-align:center;margin-bottom:18px;">
                  <a href="{{ $emailData['tracking_url'] }}" target="_blank" rel="noopener noreferrer" style="display:inline-block;background:#2B1810;color:#FFFFFF;text-decoration:none;font-size:14px;font-weight:700;padding:12px 24px;border-radius:10px;">
                    Track Your Shipment
                  </a>
                </div>
              @endif

              <!-- Items & Address on Confirmed -->
              @if(!empty($emailData['show_full_summary']) && !empty($emailData['items']))
                <table role="presentation" width="100%" cellspacing="0" cellpadding="0" style="border-collapse:collapse;margin-bottom:16px;font-size:13px;">
                  <thead>
                    <tr style="background:#FAF5EE;color:#4A372B;text-align:left;">
                      <th style="padding:8px 10px;border-bottom:1px solid #EAE0D5;">Item</th>
                      <th style="padding:8px 10px;border-bottom:1px solid #EAE0D5;text-align:center;">Qty</th>
                      <th style="padding:8px 10px;border-bottom:1px solid #EAE0D5;text-align:right;">Amount</th>
                    </tr>
                  </thead>
                  <tbody>
                    @foreach($emailData['items'] as $item)
                      <tr>
                        <td style="padding:8px 10px;border-bottom:1px solid #F1E8DD;">
                          <strong>{{ $item['name'] }}</strong>
                          @if(!empty($item['unit']))
                            <span style="color:#7C6A5B;">({{ $item['unit'] }})</span>
                          @endif
                        </td>
                        <td style="padding:8px 10px;border-bottom:1px solid #F1E8DD;text-align:center;">{{ $item['qty'] }}</td>
                        <td style="padding:8px 10px;border-bottom:1px solid #F1E8DD;text-align:right;">&#8377;{{ number_format($item['line_total']) }}</td>
                      </tr>
                    @endforeach
                  </tbody>
                </table>

                <div style="text-align:right;font-size:13.5px;color:#4A372B;margin-bottom:16px;line-height:1.6;">
                  <div>Subtotal: &#8377;{{ number_format($emailData['subtotal']) }}</div>
                  <div>Delivery Fee: &#8377;{{ number_format($emailData['delivery_fee']) }}</div>
                  <div style="font-size:15px;color:#2B1810;font-weight:800;">Total Payable: &#8377;{{ number_format($emailData['total_amount']) }}</div>
                </div>

                @if(!empty($emailData['full_address']))
                  <div style="border-top:1px solid #F1E8DD;padding-top:12px;margin-bottom:18px;font-size:13px;color:#5C4838;line-height:1.5;">
                    <strong style="color:#2B1810;">Delivery Address:</strong><br>
                    {{ $emailData['full_address'] }}
                  </div>
                @endif
              @endif

              <div style="text-align:center;margin-top:8px;">
                <a href="{{ $emailData['account_url'] }}" target="_blank" rel="noopener noreferrer" style="display:inline-block;background:#FAF5EE;color:#2B1810;border:1px solid #E0D3C3;text-decoration:none;font-size:13px;font-weight:700;padding:10px 20px;border-radius:10px;">
                  View Order in My Account
                </a>
              </div>
            </td>
          </tr>

          <!-- Footer -->
          <tr>
            <td style="background:#FAF5EE;padding:14px 24px;text-align:center;font-size:12px;color:#7C6A5B;border-top:1px solid #EAE0D5;">
              Thank you for shopping with VIZORA FOODS.
            </td>
          </tr>
        </table>
      </td>
    </tr>
  </table>
</body>
</html>

