<?php

namespace App\Http\Controllers;

use App\Models\Order;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class OrderController extends Controller
{
    public function store(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:120'],
            'phone' => ['required', 'string', 'max:30'],
            'address' => ['required', 'string', 'max:500'],
            'city' => ['required', 'string', 'max:100'],
            'pincode' => ['required', 'string', 'max:20'],
            'payment' => ['required', 'string', 'in:cod,upi,card'],
            'items' => ['required', 'array', 'min:1'],
            'items.*.name' => ['required', 'string', 'max:255'],
            'items.*.qty' => ['required', 'integer', 'min:1'],
            'items.*.price' => ['required', 'numeric', 'min:0'],
            'mrp_total' => ['nullable', 'numeric', 'min:0'],
            'subtotal' => ['required', 'numeric', 'min:0'],
            'discount_total' => ['nullable', 'numeric', 'min:0'],
            'delivery_fee' => ['nullable', 'numeric', 'min:0'],
            'total_amount' => ['required', 'numeric', 'min:0'],
        ]);

        $items = collect($validated['items'])->map(function (array $item) {
            return [
                'id' => $item['id'] ?? null,
                'name' => (string) $item['name'],
                'unit' => (string) ($item['unit'] ?? ''),
                'qty' => (int) $item['qty'],
                'price' => (int) round((float) $item['price']),
                'image' => (string) ($item['image'] ?? ''),
            ];
        })->values()->all();

        $order = Order::create([
            'order_number' => Order::generateOrderNumber(),
            'customer_name' => trim($validated['name']),
            'phone' => trim($validated['phone']),
            'address' => trim($validated['address']),
            'city' => trim($validated['city']),
            'pincode' => trim($validated['pincode']),
            'payment_method' => $validated['payment'],
            'items' => $items,
            'mrp_total' => (int) round((float) ($validated['mrp_total'] ?? $validated['subtotal'])),
            'subtotal' => (int) round((float) $validated['subtotal']),
            'discount_total' => (int) round((float) ($validated['discount_total'] ?? 0)),
            'delivery_fee' => (int) round((float) ($validated['delivery_fee'] ?? 0)),
            'total_amount' => (int) round((float) $validated['total_amount']),
            'status' => Order::STATUS_PENDING,
        ]);

        return response()->json([
            'ok' => true,
            'order_number' => $order->order_number,
        ], 201);
    }
}

