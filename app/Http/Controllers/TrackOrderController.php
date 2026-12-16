<?php

namespace App\Http\Controllers;

use App\Models\Order;
use App\Services\DelhiveryService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class TrackOrderController extends Controller
{
    public function index(): Response
    {
        return Inertia::render('TrackOrder');
    }

    public function lookup(Request $request, DelhiveryService $delhivery): JsonResponse
    {
        $validated = $request->validate([
            'query' => ['required', 'string', 'min:3', 'max:100'],
            'phone' => ['required', 'string', 'min:10', 'max:20'],
        ]);

        $term = trim($validated['query']);
        $phoneDigits = preg_replace('/\D+/', '', $validated['phone']) ?? '';

        // The full number, not just its last four digits: order numbers are
        // six random digits, and four phone digits on top of that is only a
        // few thousand guesses away from someone else's delivery details.
        if (strlen($phoneDigits) < 10) {
            return response()->json([
                'message' => 'Please enter the 10-digit mobile number used on the order.',
            ], 422);
        }

        $order = Order::query()
            ->where(function ($q) use ($term): void {
                $q->where('order_number', $term)
                    ->orWhere('awb_number', $term);
            })
            ->first();

        if (! $order) {
            return response()->json([
                'message' => 'No order found matching that Order Number / AWB and phone number.',
            ], 404);
        }

        $orderPhoneDigits = preg_replace('/\D+/', '', (string) $order->phone) ?? '';
        if (strlen($orderPhoneDigits) < 10 || ! hash_equals(substr($orderPhoneDigits, -10), substr($phoneDigits, -10))) {
            // Same answer as "no such order", so the form cannot be used to
            // confirm which order numbers exist.
            return response()->json([
                'message' => 'No order found matching that Order Number / AWB and phone number.',
            ], 404);
        }

        if (filled($order->awb_number) && in_array($order->status, [
            Order::STATUS_PACKED,
            Order::STATUS_SHIPPED,
            Order::STATUS_DELIVERY_FAILED,
        ], true)) {
            $delhivery->syncOrderResult($order, false);
            $order->refresh();
        }

        $scans = collect(is_array($order->tracking_scans) ? $order->tracking_scans : [])
            ->take(-Order::MAX_TRACKING_SCANS)
            ->reverse()
            ->values()
            ->map(fn ($scan) => is_array($scan) ? [
                'scan' => (string) ($scan['scan'] ?? ''),
                'location' => (string) ($scan['location'] ?? ''),
                'time' => (string) ($scan['time'] ?? ''),
                'instructions' => (string) ($scan['instructions'] ?? ''),
            ] : null)
            ->filter(fn ($s) => is_array($s) && ($s['scan'] !== '' || $s['time'] !== ''))
            ->values()
            ->all();

        return response()->json([
            'ok' => true,
            'order' => [
                'order_number' => $order->order_number,
                'status' => $order->status,
                'status_label' => $order->status_label,
                'status_reason' => $order->status_reason,
                'courier_name' => $order->awb_number ? ucfirst((string) ($order->courier_name ?: 'Delhivery')) : null,
                'awb_number' => $order->awb_number,
                'tracking_url' => $order->awb_number ? 'https://www.delhivery.com/track-v2/package/'.$order->awb_number : null,
                'delhivery_status' => $order->delhivery_status,
                'delhivery_location' => $order->delhivery_location,
                'city' => $order->city,
                'state' => $order->state,
                'pincode' => $order->pincode,
                'confirmed_at' => $order->confirmed_at?->format('d M Y, h:i A'),
                'packed_at' => $order->packed_at?->format('d M Y, h:i A'),
                'shipped_at' => $order->shipped_at?->format('d M Y, h:i A'),
                'delivered_at' => $order->delivered_at?->format('d M Y, h:i A'),
                'cancelled_at' => $order->cancelled_at?->format('d M Y, h:i A'),
                'tracking_scans' => $scans,
                'created_at' => $order->created_at?->format('d M Y, h:i A'),
            ],
        ]);
    }
}
