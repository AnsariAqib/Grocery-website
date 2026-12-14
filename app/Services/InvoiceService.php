<?php

namespace App\Services;

use App\Models\Order;
use App\Models\Setting;
use App\Models\ShippingSetting;
use Barryvdh\DomPDF\Facade\Pdf;
use Barryvdh\DomPDF\PDF as DomPdfInstance;
use Symfony\Component\HttpFoundation\StreamedResponse;

class InvoiceService
{
    public function buildPdf(Order $order): DomPdfInstance
    {
        $settings = Setting::map();
        $shipping = ShippingSetting::query()
            ->where('provider', ShippingSetting::PROVIDER_DELHIVERY)
            ->first();

        $sellerName = trim((string) ($shipping?->seller_name ?: ($settings['business_legal_name'] ?? ($settings['brand_name'] ?? 'Store'))));
        $sellerGst = trim((string) ($shipping?->seller_gst_tin ?: ($settings['business_gst'] ?? '')));
        $sellerAddress = trim((string) ($shipping?->pickup_address ?: ($settings['address_full'] ?? ($settings['address_short'] ?? ''))));
        $sellerCityStatePin = trim(implode(', ', array_filter([
            $shipping?->pickup_city,
            $order->seller_state ?: $shipping?->pickup_state,
            $shipping?->pickup_pin ? 'PIN - '.$shipping->pickup_pin : null,
        ])));
        $sellerPhone = trim((string) ($shipping?->pickup_phone ?: ($settings['phone_primary'] ?? '')));
        $sellerEmail = trim((string) ($settings['email_primary'] ?? ''));

        return Pdf::loadView('pdf.invoice', [
            'order' => $order,
            'seller' => [
                'name' => $sellerName,
                'gstin' => $sellerGst,
                'address' => $sellerAddress,
                'city_state_pin' => $sellerCityStatePin,
                'state' => $order->seller_state ?: ($shipping?->pickup_state ?? ''),
                'phone' => $sellerPhone,
                'email' => $sellerEmail,
            ],
        ])->setPaper('a4', 'portrait');
    }

    public function downloadStream(Order $order): StreamedResponse
    {
        $pdf = $this->buildPdf($order);

        return response()->streamDownload(
            fn () => print ($pdf->output()),
            "invoice-{$order->order_number}.pdf",
            ['Content-Type' => 'application/pdf']
        );
    }
}
