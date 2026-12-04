<?php

namespace App\Http\Controllers;

use App\Models\Order;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response;

class AccountController extends Controller
{
    public function index(Request $request): Response
    {
        $user = $request->user();

        $orders = $user->orders()
            ->latest()
            ->get()
            ->map(fn (Order $order) => [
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
                'items' => $order->items ?? [],
                'mrp_total' => (int) $order->mrp_total,
                'subtotal' => (int) $order->subtotal,
                'discount_total' => (int) $order->discount_total,
                'delivery_fee' => (int) $order->delivery_fee,
                'total_amount' => (int) $order->total_amount,
                'status' => $order->status,
                'status_label' => $order->status_label,
                'status_reason' => $order->status_reason,
                'can_cancel' => $order->status === Order::STATUS_PENDING,
                'created_at' => $order->created_at?->format('d M Y, h:i A'),
                'created_human' => $order->created_at?->diffForHumans(),
            ])
            ->values();

        $stats = [
            'total_orders' => $orders->count(),
            'pending_orders' => $orders->where('status', Order::STATUS_PENDING)->count(),
            'delivered_orders' => $orders->where('status', Order::STATUS_DELIVERED)->count(),
            'total_spent' => (int) $orders
                ->where('status', '!=', Order::STATUS_CANCELLED)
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
        ]);

        $user->update([
            'name' => trim($validated['name']),
            'email' => strtolower(trim($validated['email'])),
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
            'password' => ['required', 'string', 'min:6', 'confirmed'],
        ]);

        $request->user()->update([
            'password' => Hash::make($validated['password']),
        ]);

        return response()->json([
            'ok' => true,
            'message' => 'Password updated successfully.',
        ]);
    }

    public function cancelOrder(Request $request, Order $order): JsonResponse
    {
        if ((int) $order->user_id !== (int) $request->user()->id) {
            abort(403, 'You are not allowed to cancel this order.');
        }

        if ($order->status !== Order::STATUS_PENDING) {
            return response()->json([
                'ok' => false,
                'message' => 'Only pending orders can be cancelled. This order has already been processed.',
            ], 422);
        }

        $order->update([
            'status' => Order::STATUS_CANCELLED,
            'status_reason' => 'Cancelled by customer',
            'cancelled_at' => now(),
        ]);

        return response()->json([
            'ok' => true,
            'message' => 'Order cancelled successfully.',
            'status' => $order->status,
            'status_label' => $order->status_label,
            'status_reason' => $order->status_reason,
        ]);
    }
}

