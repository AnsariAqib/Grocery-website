<?php

namespace App\Http\Controllers;

use App\Models\Order;
use App\Models\OrderStatusLog;
use App\Services\DelhiveryService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response;

class AccountController extends Controller
{
    public function index(Request $request, DelhiveryService $delhivery): Response
    {
        $user = $request->user();

        $rawOrders = $user->orders()->withTrashed()->latest()->get();
        $eligible = $rawOrders
            ->filter(fn (Order $order) => ! $order->trashed()
                && filled($order->awb_number)
                && in_array($order->status, [
                    Order::STATUS_PACKED,
                    Order::STATUS_SHIPPED,
                    Order::STATUS_DELIVERY_FAILED,
                ], true))
            ->take(20);

        if ($eligible->isNotEmpty()) {
            $delhivery->lazySyncCollection($eligible);
            $rawOrders = $user->orders()->withTrashed()->latest()->get();
        }

        $orders = $rawOrders
            ->map(fn (Order $order) => $this->serializeOrder($order))
            ->values();

        $stats = [
            'total_orders' => $orders->count(),
            'pending_orders' => $orders->whereIn('status', [
                Order::STATUS_PENDING,
                Order::STATUS_CONFIRMED,
                Order::STATUS_PACKED,
                Order::STATUS_SHIPPED,
                Order::STATUS_DELIVERY_FAILED,
            ])->count(),
            'delivered_orders' => $orders->where('status', Order::STATUS_DELIVERED)->count(),
            'total_spent' => (int) $orders
                ->whereNotIn('status', [Order::STATUS_CANCELLED, Order::STATUS_RTO])
                ->sum('total_amount'),
        ];

        return Inertia::render('Account', [
            'user' => [
                'id' => $user->id,
                'name' => $user->name,
                'email' => $user->email,
                'joined_at' => $user->created_at?->format('M Y'),
            ],
            'orders' => $orders,
            'stats' => $stats,
        ]);
    }

    public function updateProfile(Request $request): JsonResponse
    {
        $user = $request->user();

        $validated = $request->validate([
            'name' => ['required', 'string', 'min:2', 'max:120'],
            'email' => [
                'required',
                'string',
                'email',
                'max:255',
                Rule::unique('users', 'email')->ignore($user->id),
            ],
            'current_password' => ['nullable', 'string', 'max:255'],
        ]);

        $newEmail = strtolower(trim($validated['email']));
        $emailChanged = $newEmail !== strtolower((string) $user->email);

        // The email is the login and where reset codes go. Whoever holds a
        // stolen session must not be able to point it at their own inbox and
        // then reset the password, so a change needs the current password.
        if ($emailChanged && ! Hash::check((string) ($validated['current_password'] ?? ''), $user->password)) {
            throw ValidationException::withMessages([
                'current_password' => ['Please enter your current password to change your login email.'],
            ]);
        }

        $user->update([
            'name' => trim($validated['name']),
            'email' => $newEmail,
        ]);

        return response()->json([
            'ok' => true,
            'message' => 'Profile updated successfully.',
            'user' => [
                'id' => $user->id,
                'name' => $user->name,
                'email' => $user->email,
            ],
        ]);
    }

    public function updatePassword(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'current_password' => ['required', 'current_password'],
            'password' => ['required', 'string', 'max:255', 'confirmed', AuthController::passwordRule()],
        ]);

        $request->user()->forceFill([
            'password' => Hash::make($validated['password']),
            // Signs out "remember me" on every other device.
            'remember_token' => Str::random(60),
        ])->save();

        return response()->json([
            'ok' => true,
            'message' => 'Password updated successfully.',
        ]);
    }

    public function syncOrder(Request $request, Order $order, DelhiveryService $delhivery): JsonResponse
    {
        if ((int) $order->user_id !== (int) $request->user()->id) {
            abort(403, 'You are not allowed to refresh tracking for this order.');
        }

        if (blank($order->awb_number) || ! in_array($order->status, [
            Order::STATUS_PACKED,
            Order::STATUS_SHIPPED,
            Order::STATUS_DELIVERY_FAILED,
        ], true)) {
            return response()->json([
                'ok' => true,
                'updated' => false,
                'message' => 'Order tracking is already up to date.',
                'order' => $this->serializeOrder($order),
            ]);
        }

        $result = $delhivery->syncOrderResult($order, false);
        $order->refresh();

        if ($result['throttled']) {
            return response()->json([
                'ok' => false,
                'throttled' => true,
                'message' => 'Tracking was checked recently. Please try again after a few minutes.',
                'order' => $this->serializeOrder($order),
            ], 429);
        }

        return response()->json([
            'ok' => $result['ok'],
            'updated' => $result['updated'],
            'message' => $result['ok']
                ? ($result['updated'] ? 'Live tracking updated!' : 'Tracking is already up to date.')
                : 'Courier tracking is temporarily unavailable. Showing last known status.',
            'order' => $this->serializeOrder($order),
        ]);
    }

    /**
     * Whitelist-only customer-safe representation of an Order.
     * Never exposes admin_notes, shipment_error, webhook tokens, or raw log metadata.
     *
     * @return array<string, mixed>
     */
    private function serializeOrder(Order $order): array
    {
        $hasAwb = filled($order->awb_number);
        $paymentStatus = (string) ($order->payment_status ?: Order::PAYMENT_STATUS_UNPAID);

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
            ->filter(fn ($scan) => is_array($scan) && ($scan['scan'] !== '' || $scan['time'] !== ''))
            ->values()
            ->all();

        return [
            'id' => $order->id,
            'order_number' => $order->order_number,
            'customer_name' => $order->customer_name,
            'phone' => $order->phone,
            'address' => $order->address,
            'landmark' => $order->landmark,
            'city' => $order->city,
            'state' => $order->state,
            'pincode' => $order->pincode,
            'payment_method' => $order->payment_method,
            'payment_label' => $order->payment_label,
            'payment_status' => $paymentStatus,
            'payment_status_label' => ucfirst($paymentStatus),
            'refund_message' => $order->needsRefundReview()
                ? 'Refund will be processed by our team.'
                : null,
            'items' => $order->items ?? [],
            'mrp_total' => (int) $order->mrp_total,
            'subtotal' => (int) $order->subtotal,
            'discount_total' => (int) $order->discount_total,
            'coupon_code' => $order->coupon_code,
            'coupon_discount' => (int) $order->coupon_discount,
            'gst_type' => $order->gst_type,
            'gst_rate' => (float) $order->gst_rate,
            'taxable_amount' => (float) $order->taxable_amount,
            'cgst_amount' => (float) $order->cgst_amount,
            'sgst_amount' => (float) $order->sgst_amount,
            'igst_amount' => (float) $order->igst_amount,
            'gst_total' => (float) $order->gst_total,
            'delivery_fee' => (int) $order->delivery_fee,
            'total_amount' => (int) $order->total_amount,
            'invoice_url' => route('account.orders.invoice', ['order' => $order->id]),
            'status' => $order->status,
            'status_label' => $order->status_label,
            'status_reason' => $order->status_reason,
            'courier_name' => $hasAwb ? ucfirst((string) ($order->courier_name ?: 'Delhivery')) : null,
            'awb_number' => $order->awb_number,
            'tracking_url' => $hasAwb ? 'https://www.delhivery.com/track-v2/package/'.$order->awb_number : null,
            'delhivery_status' => $order->delhivery_status,
            'delhivery_location' => $order->delhivery_location,
            'last_tracked_at' => $order->last_tracked_at?->diffForHumans(),
            'last_tracked_formatted' => $order->last_tracked_at?->format('d M Y, h:i A'),
            'tracking_scans' => $scans,
            'confirmed_at' => $order->confirmed_at?->format('d M Y, h:i A'),
            'packed_at' => $order->packed_at?->format('d M Y, h:i A'),
            'shipped_at' => $order->shipped_at?->format('d M Y, h:i A'),
            'delivered_at' => $order->delivered_at?->format('d M Y, h:i A'),
            'cancelled_at' => $order->cancelled_at?->format('d M Y, h:i A'),
            'is_archived' => $order->trashed(),
            'can_refresh' => ! $order->trashed()
                && $hasAwb
                && in_array($order->status, [
                    Order::STATUS_PACKED,
                    Order::STATUS_SHIPPED,
                    Order::STATUS_DELIVERY_FAILED,
                ], true),
            'created_at' => $order->created_at?->format('d M Y, h:i A'),
            'created_human' => $order->created_at?->diffForHumans(),
        ];
    }
}
