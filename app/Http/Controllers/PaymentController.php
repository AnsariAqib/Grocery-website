<?php

namespace App\Http\Controllers;

use App\Models\Payment;
use App\Services\RazorpayService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class PaymentController extends Controller
{
    public function verify(Request $request, RazorpayService $razorpay): JsonResponse
    {
        $validated = $request->validate([
            'razorpay_order_id' => ['required', 'string', 'max:100'],
            'razorpay_payment_id' => ['required', 'string', 'max:100'],
            'razorpay_signature' => ['required', 'string', 'max:255'],
            'payment_token' => ['nullable', 'string', 'max:128'],
        ]);

        $result = $razorpay->handleSignatureVerification(
            $request->user()?->id,
            $validated['razorpay_order_id'],
            $validated['razorpay_payment_id'],
            $validated['razorpay_signature'],
            $validated['payment_token'] ?? null
        );

        return response()->json($result, $result['status']);
    }

    /**
     * Record a client-side payment failure or modal dismissal while keeping
     * the order in unpaid/pending state so the user can retry without creating duplicates.
     */
    public function recordFailure(Request $request, RazorpayService $razorpay): JsonResponse
    {
        $validated = $request->validate([
            'razorpay_order_id' => ['required', 'string', 'max:100'],
            'reason' => ['nullable', 'string', 'max:500'],
            'payment_token' => ['nullable', 'string', 'max:128'],
        ]);

        $payment = Payment::query()
            ->with('order')
            ->where('razorpay_order_id', $validated['razorpay_order_id'])
            ->first();

        if (! $payment || ! $payment->order) {
            return response()->json(['message' => 'Payment record not found.'], 404);
        }

        $userId = $request->user()?->id;
        $isAuthenticatedOwner = $userId !== null
            && $payment->order->user_id !== null
            && (int) $payment->order->user_id === (int) $userId;
        $hasValidGuestToken = $razorpay->verifyPaymentToken(
            $payment->order,
            $payment,
            $validated['payment_token'] ?? null
        );

        if (! $isAuthenticatedOwner && ! $hasValidGuestToken) {
            return response()->json(['message' => 'You are not authorized to access this payment.'], 403);
        }

        if ($payment->status === Payment::STATUS_PAID) {
            return response()->json([
                'ok' => true,
                'already_paid' => true,
                'order_number' => $payment->order->order_number,
            ]);
        }

        if (filled($validated['reason'] ?? null) && $payment->status === Payment::STATUS_CREATED) {
            $payment->update([
                'failure_reason' => trim((string) $validated['reason']),
            ]);
        }

        $keyId = $razorpay->getSettings()?->key_id;

        return response()->json([
            'ok' => true,
            'can_retry' => $payment->status === Payment::STATUS_CREATED,
            'order_number' => $payment->order->order_number,
            'razorpay_order_id' => $payment->razorpay_order_id,
            'amount' => $payment->amount,
            'currency' => $payment->currency,
            'key_id' => $keyId,
        ]);
    }
}
