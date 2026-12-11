<?php

namespace App\Http\Controllers;

use App\Models\Order;
use App\Models\OrderStatusLog;
use App\Models\ShippingSetting;
use App\Services\DelhiveryService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;

class DelhiveryWebhookController extends Controller
{
    public function handle(Request $request, string $token, DelhiveryService $delhivery): JsonResponse
    {
        $setting = ShippingSetting::query()
            ->where('provider', ShippingSetting::PROVIDER_DELHIVERY)
            ->first();

        $expectedToken = (string) ($setting?->webhook_token ?? '');
        if ($expectedToken === '' || trim($token) === '' || ! hash_equals($expectedToken, $token)) {
            return response()->json(['message' => 'Forbidden'], 403);
        }

        $payload = $request->json()->all();
        if (! is_array($payload) || $payload === []) {
            $payload = $request->all();
        }

        if (! is_array($payload) || $payload === []) {
            Log::error('Delhivery webhook received malformed or empty payload');

            return response()->json(['status' => 'success']);
        }

        $shipment = is_array($payload['Shipment'] ?? null) ? $payload['Shipment'] : $payload;
        $awb = trim((string) ($shipment['AWB'] ?? $shipment['awb'] ?? ''));
        $referenceNo = trim((string) ($shipment['ReferenceNo'] ?? $shipment['reference_no'] ?? ''));

        if ($awb === '' && $referenceNo === '') {
            Log::error('Delhivery webhook payload missing AWB and ReferenceNo', [
                'payload_keys' => array_keys($payload),
            ]);

            return response()->json(['status' => 'success']);
        }

        $order = null;
        if ($awb !== '') {
            $order = Order::withTrashed()->where('awb_number', $awb)->first();
        }
        if (! $order && $referenceNo !== '') {
            $order = Order::withTrashed()->where('order_number', $referenceNo)->first();
        }

        if (! $order) {
            Log::warning('Delhivery webhook order not found for AWB/ReferenceNo', [
                'awb' => $awb,
                'reference_no' => $referenceNo,
            ]);

            return response()->json(['status' => 'success']);
        }

        try {
            $delhivery->applyTrackingPayload(
                $payload,
                OrderStatusLog::SOURCE_DELHIVERY_WEBHOOK,
                $order
            );
        } catch (\Throwable $e) {
            Log::error('Delhivery webhook processing failed', [
                'order_id' => $order->id,
                'order_number' => $order->order_number,
                'error' => $e->getMessage(),
            ]);
        }

        return response()->json(['status' => 'success']);
    }
}

