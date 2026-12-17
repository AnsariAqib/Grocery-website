<?php

namespace App\Services;

use App\Models\Order;
use App\Models\OrderStatusLog;
use App\Models\Payment;
use App\Models\PaymentSetting;
use Illuminate\Http\Client\PendingRequest;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\URL;
use InvalidArgumentException;
use RuntimeException;

class RazorpayService
{
    private const BASE_URL = 'https://api.razorpay.com/v1';

    public function getSettings(): ?PaymentSetting
    {
        return PaymentSetting::query()
            ->where('provider', PaymentSetting::PROVIDER_RAZORPAY)
            ->first();
    }

    public function isEnabled(): bool
    {
        $settings = $this->getSettings();

        return $settings !== null
            && $settings->is_active
            && filled($settings->key_id)
            && $settings->hasSecret();
    }

    /**
     * Ensure key_id prefix matches the selected mode (test vs live).
     */
    public function validateKeyModeMatch(string $keyId, string $mode): void
    {
        $keyId = trim($keyId);

        if ($mode === PaymentSetting::MODE_TEST && ! str_starts_with($keyId, 'rzp_test_')) {
            throw new InvalidArgumentException('Test mode requires a Key ID starting with rzp_test_.');
        }

        if ($mode === PaymentSetting::MODE_LIVE && ! str_starts_with($keyId, 'rzp_live_')) {
            throw new InvalidArgumentException('Live mode requires a Key ID starting with rzp_live_.');
        }
    }

    /**
     * Validate Razorpay API credentials with a lightweight read call.
     *
     * @return array{ok: bool, message: string}
     */
    public function testConnection(?string $overrideKeyId = null, ?string $overrideSecret = null): array
    {
        $settings = $this->getSettings();
        $keyId = trim((string) ($overrideKeyId ?: $settings?->key_id));
        $secret = trim((string) $overrideSecret);

        if ($secret === '' && $settings?->hasSecret()) {
            $secret = (string) $settings->key_secret_encrypted;
        }

        if ($keyId === '' || $secret === '') {
            return [
                'ok' => false,
                'message' => 'Both Key ID and Key Secret are required to test the connection.',
            ];
        }

        try {
            $response = $this->client($keyId, $secret)->get('/orders', ['count' => 1]);

            if ($response->successful()) {
                return [
                    'ok' => true,
                    'message' => 'Razorpay connection verified successfully.',
                ];
            }

            $errorDesc = $response->json('error.description') ?? 'Authentication failed.';

            return [
                'ok' => false,
                'message' => "Razorpay API error ({$response->status()}): {$errorDesc}",
            ];
        } catch (\Throwable $e) {
            Log::warning('Razorpay testConnection failed', ['error' => $e->getMessage()]);

            return [
                'ok' => false,
                'message' => 'Could not reach Razorpay API: ' . $e->getMessage(),
            ];
        }
    }

    public function toPaise(float|int|string $amountInRupees): int
    {
        return (int) round(((float) $amountInRupees) * 100);
    }

    /**
     * Create a Razorpay order from a server-computed Order and persist a Payment record.
     */
    public function createOrder(Order $order): Payment
    {
        [$keyId, $secret] = $this->resolveActiveCredentials();

        $amountPaise = $this->toPaise($order->total_amount);
        if ($amountPaise <= 0) {
            throw new RuntimeException('Order amount must be greater than zero.');
        }

        $response = $this->client($keyId, $secret)->post('/orders', [
            'amount' => $amountPaise,
            'currency' => 'INR',
            'receipt' => $order->order_number,
            'notes' => [
                'order_id' => (string) $order->id,
                'order_number' => $order->order_number,
            ],
        ]);

        if (! $response->successful()) {
            $errorDesc = $response->json('error.description') ?? 'Unable to create Razorpay order.';
            Log::error('Razorpay createOrder failed', [
                'order_id' => $order->id,
                'status' => $response->status(),
                'error' => $errorDesc,
            ]);

            throw new RuntimeException("Razorpay order creation failed: {$errorDesc}");
        }

        $rzpOrderId = (string) $response->json('id');

        return Payment::create([
            'order_id' => $order->id,
            'razorpay_order_id' => $rzpOrderId,
            'amount' => $amountPaise,
            'currency' => 'INR',
            'status' => Payment::STATUS_CREATED,
        ]);
    }

    /**
     * Verify Razorpay Checkout signature using HMAC-SHA256.
     */
    public function verifySignature(string $razorpayOrderId, string $razorpayPaymentId, string $signature): bool
    {
        [, $secret] = $this->resolveCredentials(requireActive: false);
        $expected = hash_hmac('sha256', "{$razorpayOrderId}|{$razorpayPaymentId}", $secret);

        return hash_equals($expected, $signature);
    }

    public function generatePaymentToken(Order $order, Payment $payment): string
    {
        return hash_hmac(
            'sha256',
            "{$order->id}|{$payment->razorpay_order_id}",
            (string) config('app.key')
        );
    }

    public function verifyPaymentToken(Order $order, Payment $payment, ?string $token): bool
    {
        if (! filled($token)) {
            return false;
        }

        return hash_equals($this->generatePaymentToken($order, $payment), (string) $token);
    }

    /**
     * Idempotent signature verification and order confirmation.
     * On signature mismatch: does NOT mark Payment/Order as failed; logs & returns 422.
     *
     * @return array{ok: bool, status: int, message: string, order_number?: string}
     */
    public function handleSignatureVerification(
        ?int $userId,
        string $razorpayOrderId,
        string $razorpayPaymentId,
        string $signature,
        ?string $paymentToken = null
    ): array {
        return DB::transaction(function () use ($userId, $razorpayOrderId, $razorpayPaymentId, $signature, $paymentToken): array {
            $payment = Payment::query()
                ->with('order')
                ->where('razorpay_order_id', $razorpayOrderId)
                ->lockForUpdate()
                ->first();

            if (! $payment || ! $payment->order) {
                return [
                    'ok' => false,
                    'status' => 404,
                    'message' => 'Payment record not found.',
                ];
            }

            $isAuthenticatedOwner = $userId !== null
                && $payment->order->user_id !== null
                && (int) $payment->order->user_id === $userId;
            $hasValidGuestToken = $this->verifyPaymentToken($payment->order, $payment, $paymentToken);

            if (! $isAuthenticatedOwner && ! $hasValidGuestToken) {
                return [
                    'ok' => false,
                    'status' => 403,
                    'message' => 'You are not authorized to verify this payment.',
                ];
            }

            // Idempotency guard: prevent double processing if already paid
            if ($payment->status === Payment::STATUS_PAID) {
                return [
                    'ok' => true,
                    'status' => 200,
                    'message' => 'Payment already verified.',
                    'order_number' => $payment->order->order_number,
                    'invoice_url' => URL::temporarySignedRoute('orders.invoice.signed', now()->addDays(7), ['order' => $payment->order->id]),
                ];
            }

            if (! $this->verifySignature($razorpayOrderId, $razorpayPaymentId, $signature)) {
                Log::warning('Razorpay signature mismatch', [
                    'payment_id' => $payment->id,
                    'order_id' => $payment->order_id,
                    'razorpay_order_id' => $razorpayOrderId,
                    'razorpay_payment_id' => $razorpayPaymentId,
                ]);

                return [
                    'ok' => false,
                    'status' => 422,
                    'message' => 'Payment signature verification failed.',
                ];
            }

            $this->markAsPaid($payment, $razorpayPaymentId, $signature);

            return [
                'ok' => true,
                'status' => 200,
                'message' => 'Payment verified successfully.',
                'order_number' => $payment->order->order_number,
                'invoice_url' => URL::temporarySignedRoute('orders.invoice.signed', now()->addDays(7), ['order' => $payment->order->id]),
            ];
        });
    }

    /**
     * Fetch payment status from Razorpay Orders API (no-webhook backup).
     * Assumes Razorpay auto-capture is enabled.
     */
    public function syncPaymentStatus(Payment $payment): Payment
    {
        [$keyId, $secret] = $this->resolveCredentials(requireActive: false);

        $response = $this->client($keyId, $secret)
            ->get("/orders/{$payment->razorpay_order_id}/payments");

        if (! $response->successful()) {
            $errorDesc = $response->json('error.description') ?? 'Failed to fetch payment status.';
            throw new RuntimeException("Razorpay sync error ({$response->status()}): {$errorDesc}");
        }

        $items = $response->json('items', []);

        return DB::transaction(function () use ($payment, $items): Payment {
            $locked = Payment::query()
                ->with('order')
                ->whereKey($payment->id)
                ->lockForUpdate()
                ->firstOrFail();

            if ($locked->status === Payment::STATUS_PAID || $locked->status === Payment::STATUS_REFUNDED) {
                return $locked;
            }

            $captured = collect($items)->firstWhere('status', 'captured');
            if (is_array($captured) && ! empty($captured['id'])) {
                $this->markAsPaid($locked, (string) $captured['id'], $locked->signature);

                return $locked->fresh();
            }

            $failed = collect($items)->firstWhere('status', 'failed');
            if (is_array($failed) && count($items) > 0 && ! collect($items)->contains(fn ($item) => in_array($item['status'] ?? '', ['created', 'authorized', 'captured'], true))) {
                $reason = (string) ($failed['error_description'] ?? $failed['error_reason'] ?? 'Payment failed on Razorpay.');
                $locked->update([
                    'razorpay_payment_id' => $failed['id'] ?? $locked->razorpay_payment_id,
                    'status' => Payment::STATUS_FAILED,
                    'failure_reason' => $reason,
                ]);
                $locked->order?->update([
                    'payment_status' => Order::PAYMENT_STATUS_FAILED,
                ]);

                return $locked->fresh();
            }

            return $locked;
        });
    }

    /**
     * Expire/cancel 'created' payments older than the given hours (default 24h).
     * Always performs one final Razorpay API status check before expiring so late-captured payments become 'paid'.
     */
    public function expireStalePayments(int $hours = 24): int
    {
        $cutoff = now()->subHours($hours);
        $count = 0;

        Payment::query()
            ->where('status', Payment::STATUS_CREATED)
            ->where('created_at', '<=', $cutoff)
            ->chunkById(50, function ($payments) use (&$count): void {
                foreach ($payments as $payment) {
                    try {
                        $synced = $this->syncPaymentStatus($payment);
                        if ($synced->status !== Payment::STATUS_CREATED) {
                            continue;
                        }
                    } catch (\Throwable $e) {
                        Log::warning('Pre-expiry Razorpay sync failed', [
                            'payment_id' => $payment->id,
                            'razorpay_order_id' => $payment->razorpay_order_id,
                            'error' => $e->getMessage(),
                        ]);
                        continue;
                    }

                    DB::transaction(function () use ($payment, &$count): void {
                        $locked = Payment::query()
                            ->with('order')
                            ->whereKey($payment->id)
                            ->lockForUpdate()
                            ->first();

                        if (! $locked || $locked->status !== Payment::STATUS_CREATED) {
                            return;
                        }

                        $locked->update([
                            'status' => Payment::STATUS_EXPIRED,
                            'failure_reason' => 'Payment expired after 24 hours without completion.',
                        ]);

                        if ($locked->order && $locked->order->payment_status === Order::PAYMENT_STATUS_UNPAID) {
                            $locked->order->update([
                                'payment_status' => Order::PAYMENT_STATUS_EXPIRED,
                            ]);
                            $locked->order->transitionTo(
                                Order::STATUS_CANCELLED,
                                OrderStatusLog::SOURCE_RAZORPAY,
                                'Online payment expired after 24 hours.'
                            );
                        }

                        $count++;
                    });
                }
            });

        return $count;
    }

    /**
     * Issue a full or partial refund for a paid Razorpay payment (idempotent).
     */
    public function refundPayment(Payment $payment, ?int $amountPaise = null, ?string $notes = null): Payment
    {
        $fresh = Payment::query()->with('order')->whereKey($payment->id)->firstOrFail();

        // Idempotency guard: already refunded -> return without calling Razorpay API again
        if ($fresh->status === Payment::STATUS_REFUNDED) {
            return $fresh;
        }

        if ($fresh->status !== Payment::STATUS_PAID || empty($fresh->razorpay_payment_id)) {
            throw new RuntimeException('Only paid Razorpay payments with a payment ID can be refunded.');
        }

        if ($amountPaise !== null) {
            if ($amountPaise <= 0 || $amountPaise > $fresh->amount) {
                throw new InvalidArgumentException('Refund amount must be between 1 paisa and the paid amount.');
            }
        }

        [$keyId, $secret] = $this->resolveCredentials(requireActive: false);

        $payload = [];
        if ($amountPaise !== null) {
            $payload['amount'] = $amountPaise;
        }
        if (filled($notes)) {
            $payload['notes'] = ['reason' => $notes];
        }

        $response = $this->client($keyId, $secret)
            ->post("/payments/{$fresh->razorpay_payment_id}/refund", $payload);

        if (! $response->successful()) {
            $errorDesc = $response->json('error.description') ?? 'Refund request failed.';
            throw new RuntimeException("Razorpay refund error ({$response->status()}): {$errorDesc}");
        }

        $refundId = (string) $response->json('id');
        $isFullRefund = $amountPaise === null || $amountPaise >= $fresh->amount;

        return DB::transaction(function () use ($fresh, $refundId, $isFullRefund, $notes): Payment {
            $locked = Payment::query()->with('order')->whereKey($fresh->id)->lockForUpdate()->firstOrFail();

            if ($locked->status === Payment::STATUS_REFUNDED) {
                return $locked;
            }

            $locked->update([
                'status' => Payment::STATUS_REFUNDED,
                'refund_id' => $refundId,
                'refunded_at' => now(),
            ]);

            $locked->order?->update([
                'payment_status' => Order::PAYMENT_STATUS_REFUNDED,
            ]);

            // A fully refunded order must not go on to be packed and shipped.
            // transitionTo() refuses once the order has shipped, so a refund
            // after dispatch leaves the status for the admin to settle.
            if ($isFullRefund && $locked->order) {
                $locked->order->transitionTo(
                    Order::STATUS_CANCELLED,
                    OrderStatusLog::SOURCE_RAZORPAY,
                    'Payment fully refunded'.(filled($notes) ? ': '.trim((string) $notes) : '.'),
                    actorUserId: auth('admin')->id(),
                );
            }

            return $locked->fresh();
        });
    }

    /**
     * @return array{0: string, 1: string}
     */
    public function resolveActiveCredentials(): array
    {
        return $this->resolveCredentials(requireActive: true);
    }

    /**
     * @return array{0: string, 1: string}
     */
    private function resolveCredentials(bool $requireActive): array
    {
        $settings = $this->getSettings();
        if (! $settings || ($requireActive && ! $settings->is_active)) {
            throw new RuntimeException('Razorpay payment gateway is currently disabled.');
        }

        if (blank($settings->key_id) || ! $settings->hasSecret()) {
            throw new RuntimeException('Razorpay API credentials are not configured.');
        }

        $secret = (string) $settings->key_secret_encrypted;

        return [(string) $settings->key_id, $secret];
    }

    private function markAsPaid(Payment $payment, string $razorpayPaymentId, ?string $signature): void
    {
        $payment->update([
            'razorpay_payment_id' => $razorpayPaymentId,
            'signature' => $signature,
            'status' => Payment::STATUS_PAID,
            'failure_reason' => null,
        ]);

        if ($payment->order) {
            $order = $payment->order;
            $order->update([
                'payment_status' => Order::PAYMENT_STATUS_PAID,
            ]);

            $order->transitionTo(
                Order::STATUS_CONFIRMED,
                OrderStatusLog::SOURCE_RAZORPAY,
                'Online payment verified'
            );

            $orderId = $order->id;
            DB::afterCommit(function () use ($orderId): void {
                $delhivery = app(DelhiveryService::class);
                if (! $delhivery->isEnabled()) {
                    return;
                }

                $runner = function () use ($orderId): void {
                    $freshOrder = Order::find($orderId);
                    if ($freshOrder && blank($freshOrder->awb_number) && $freshOrder->status === Order::STATUS_CONFIRMED) {
                        app(DelhiveryService::class)->createShipment($freshOrder);
                    }
                };

                if (app()->runningInConsole() && ! app()->runningUnitTests()) {
                    $runner();
                } else {
                    dispatch($runner)->afterResponse();
                }
            });
        }
    }

    private function client(string $keyId, string $secret): PendingRequest
    {
        $request = Http::baseUrl(self::BASE_URL)
            ->withBasicAuth($keyId, $secret)
            ->acceptJson()
            ->asJson()
            ->timeout(15);

        // Local Windows/WAMP setups often lack curl.cainfo or intercept HTTPS via antivirus/proxy.
        if (app()->isLocal()) {
            $request->withoutVerifying();
        }

        return $request;
    }
}
