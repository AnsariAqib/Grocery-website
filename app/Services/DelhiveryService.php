<?php

namespace App\Services;

use App\Models\Order;
use App\Models\OrderStatusLog;
use App\Models\ShippingSetting;
use Illuminate\Http\Client\PendingRequest;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use RuntimeException;

class DelhiveryService
{
    private const TIMEOUT_SECONDS = 5;
    private const CREATE_TIMEOUT_SECONDS = 10;
    private const PINCODE_CACHE_HOURS = 24;
    private const SYNC_THROTTLE_MINUTES = 10;
    private const FAIL_THROTTLE_MINUTES = 2;

    public function __construct(
        private readonly DelhiveryStatusMapper $mapper = new DelhiveryStatusMapper(),
    ) {}

    public function getSettings(): ?ShippingSetting
    {
        return ShippingSetting::query()
            ->where('provider', ShippingSetting::PROVIDER_DELHIVERY)
            ->first();
    }

    public function isEnabled(): bool
    {
        $settings = $this->getSettings();

        return $settings !== null
            && $settings->is_active
            && $settings->hasToken()
            && filled($settings->pickup_location_name);
    }

    /**
     * Verify Delhivery API credentials via a lightweight pincode lookup.
     *
     * @return array{ok: bool, message: string}
     */
    public function testConnection(
        ?string $overrideToken = null,
        ?string $overrideMode = null,
        ?string $pincode = null
    ): array {
        $settings = $this->getSettings();
        $token = trim((string) ($overrideToken ?: $settings?->api_token_encrypted));
        $mode = trim((string) ($overrideMode ?: ($settings?->mode ?? ShippingSetting::MODE_STAGING)));

        if ($token === '') {
            return [
                'ok' => false,
                'message' => 'Delhivery API token is required to test the connection.',
            ];
        }

        $pin = trim((string) ($pincode ?: $settings?->pickup_pin));
        if (! preg_match('/^[0-9]{6}$/', $pin)) {
            $pin = '110001';
        }

        $baseUrl = $this->resolveBaseUrl($mode);

        try {
            $response = $this->client($token, $baseUrl, self::TIMEOUT_SECONDS)
                ->get('/c/api/pin-codes/json/', ['filter_codes' => $pin]);

            if ($response->successful()) {
                return [
                    'ok' => true,
                    'message' => "Authenticated with {$mode} API (checked pincode {$pin}).",
                ];
            }

            $error = $response->json('error') ?? "HTTP {$response->status()}";

            return [
                'ok' => false,
                'message' => 'Delhivery API error: '.(is_string($error) ? $error : json_encode($error)),
            ];
        } catch (\Throwable $e) {
            Log::warning('Delhivery testConnection failed', [
                'mode' => $mode,
                'error' => $this->redactToken($e->getMessage(), $token),
            ]);

            return [
                'ok' => false,
                'message' => 'Could not reach Delhivery API: '.$this->redactToken($e->getMessage(), $token),
            ];
        }
    }

    /**
     * Check pincode serviceability with 24h caching for valid responses.
     * Fail-open if Delhivery is disabled or the API is down/times out.
     *
     * @return array{serviceable: bool, cod: bool, prepaid: bool, fail_open: bool, reason?: string}
     */
    public function checkPincodeServiceability(string $pincode): array
    {
        $pin = preg_replace('/\D+/', '', trim($pincode)) ?? '';
        if (! preg_match('/^[0-9]{6}$/', $pin)) {
            return [
                'serviceable' => false,
                'cod' => false,
                'prepaid' => false,
                'fail_open' => false,
                'reason' => 'Please enter a valid 6-digit pincode.',
            ];
        }

        $settings = $this->getSettings();
        if (! $settings || ! $settings->is_active || ! $settings->hasToken()) {
            return [
                'serviceable' => true,
                'cod' => true,
                'prepaid' => true,
                'fail_open' => true,
            ];
        }

        $cacheKey = "delhivery:pincode:{$settings->mode}:{$pin}";
        $cached = Cache::get($cacheKey);
        if (is_array($cached)) {
            return $cached;
        }

        $token = (string) $settings->api_token_encrypted;

        try {
            $response = $this->client($token, $settings->baseUrl(), self::TIMEOUT_SECONDS)
                ->get('/c/api/pin-codes/json/', ['filter_codes' => $pin]);

            if (! $response->successful()) {
                Log::warning('Delhivery pincode check non-200; failing open', [
                    'pincode' => $pin,
                    'status' => $response->status(),
                ]);

                return [
                    'serviceable' => true,
                    'cod' => true,
                    'prepaid' => true,
                    'fail_open' => true,
                ];
            }

            $deliveryCodes = $response->json('delivery_codes');
            if (! is_array($deliveryCodes) || $deliveryCodes === []) {
                $result = [
                    'serviceable' => false,
                    'cod' => false,
                    'prepaid' => false,
                    'fail_open' => false,
                    'reason' => 'Delivery is currently unavailable for this pincode.',
                ];
                Cache::put($cacheKey, $result, now()->addHours(self::PINCODE_CACHE_HOURS));

                return $result;
            }

            $postal = $deliveryCodes[0]['postal_code'] ?? [];
            $isRemarksNsz = strcasecmp((string) ($postal['remarks'] ?? ''), 'NSZ') === 0;
            $prepaid = ! $isRemarksNsz && strtoupper((string) ($postal['pre_paid'] ?? 'N')) === 'Y';
            $cod = ! $isRemarksNsz && strtoupper((string) ($postal['cash'] ?? 'N')) === 'Y';
            $serviceable = $prepaid || $cod;

            $result = [
                'serviceable' => $serviceable,
                'cod' => $cod,
                'prepaid' => $prepaid,
                'fail_open' => false,
            ];

            if (! $serviceable) {
                $result['reason'] = 'Delivery is currently unavailable for this pincode.';
            }

            Cache::put($cacheKey, $result, now()->addHours(self::PINCODE_CACHE_HOURS));

            return $result;
        } catch (\Throwable $e) {
            Log::warning('Delhivery pincode check exception; failing open', [
                'pincode' => $pin,
                'error' => $this->redactToken($e->getMessage(), $token),
            ]);

            return [
                'serviceable' => true,
                'cod' => true,
                'prepaid' => true,
                'fail_open' => true,
            ];
        }
    }

    /**
     * Create a forward shipment in Delhivery (idempotent, concurrency-safe, never throws).
     * On success transitions order to `packed` via Order::transitionTo().
     * On failure stores `shipment_error` and leaves order `confirmed`.
     */
    public function createShipment(Order $order): bool
    {
        $lock = Cache::lock("delhivery:create_shipment:{$order->id}", 30);
        if (! $lock->get()) {
            return false;
        }

        try {
            $fresh = Order::withTrashed()->whereKey($order->id)->first();
            if (! $fresh || filled($fresh->awb_number)) {
                return true;
            }
            $order = $fresh;

            $settings = $this->getSettings();
            if (! $settings || ! $settings->is_active || ! $settings->hasToken() || blank($settings->pickup_location_name)) {
                $order->update([
                    'shipment_error' => 'Delhivery shipping is not active or pickup warehouse is not configured.',
                ]);

                return false;
            }

            $token = (string) $settings->api_token_encrypted;

            try {
                $payload = $this->buildCreatePayload($order, $settings);
                $encodedData = json_encode($payload, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE);

                if ($encodedData === false) {
                    throw new RuntimeException('Failed to JSON-encode Delhivery shipment payload.');
                }

                $response = $this->client($token, $settings->baseUrl(), self::CREATE_TIMEOUT_SECONDS)
                    ->asForm()
                    ->post('/api/cmu/create.json', [
                        'format' => 'json',
                        'data' => $encodedData,
                    ]);

                $body = $response->json();
                if (! is_array($body)) {
                    throw new RuntimeException("Unexpected Delhivery response (HTTP {$response->status()}).");
                }

                $package = is_array($body['packages'][0] ?? null) ? $body['packages'][0] : [];
                $waybill = trim((string) ($package['waybill'] ?? ''));
                $pkgStatus = strtolower(trim((string) ($package['status'] ?? '')));

                if (($body['success'] ?? false) === true && $pkgStatus === 'success' && $waybill !== '') {
                    $this->markOrderPacked($order, $waybill, $package);

                    return true;
                }

                $errorText = $this->extractCreateErrorMessage($body, $package, $response->status());

                // Handle duplicate order ID cleanly: recover existing waybill if already registered in Delhivery
                if ($this->isDuplicateOrderError($errorText)) {
                    $recovered = $this->recoverDuplicateOrder($order, $token, $settings);
                    if ($recovered) {
                        return true;
                    }

                    $errorText = "Duplicate order reference ({$order->order_number}) in Delhivery: {$errorText}";
                }

                $sanitizedError = $this->redactToken($errorText, $token);

                $order->update(['shipment_error' => $sanitizedError]);

                Log::error('Delhivery shipment creation failed', [
                    'order_id' => $order->id,
                    'order_number' => $order->order_number,
                    'http_status' => $response->status(),
                    'error' => $sanitizedError,
                ]);

                return false;
            } catch (\Throwable $e) {
                $sanitizedError = $this->redactToken($e->getMessage(), $token);

                $order->update(['shipment_error' => $sanitizedError]);

                Log::error('Delhivery shipment creation exception', [
                    'order_id' => $order->id,
                    'order_number' => $order->order_number,
                    'error' => $sanitizedError,
                ]);

                return false;
            }
        } finally {
            $lock->release();
        }
    }

    /**
     * Fetch live tracking data from Delhivery by AWB (strict 5s timeout, never throws).
     *
     * @return array<string, mixed>|null
     */
    public function trackByAwb(string $awb): ?array
    {
        $awb = trim($awb);
        if ($awb === '') {
            return null;
        }

        return $this->fetchPackageTracking(['waybill' => $awb]);
    }

    /**
     * Cancel a manifested shipment in Delhivery before pickup/delivery.
     *
     * @return array{ok: bool, message: string, response: array<string, mixed>|null}
     */
    public function cancelShipment(Order $order): array
    {
        if (blank($order->awb_number)) {
            return [
                'ok' => true,
                'message' => 'No AWB assigned; local cancellation only.',
                'response' => null,
            ];
        }

        $settings = $this->getSettings();
        if (! $settings || ! $settings->hasToken()) {
            return [
                'ok' => false,
                'message' => 'Delhivery API token is not configured.',
                'response' => null,
            ];
        }

        $token = (string) $settings->api_token_encrypted;

        try {
            $response = $this->client($token, $settings->baseUrl(), self::TIMEOUT_SECONDS)
                ->asJson()
                ->post('/api/p/edit', [
                    'waybill' => $order->awb_number,
                    'cancellation' => 'true',
                ]);

            $body = $response->json();

            if ($response->successful() && (($body['status'] ?? true) !== false)) {
                return [
                    'ok' => true,
                    'message' => 'Shipment cancelled on Delhivery.',
                    'response' => is_array($body) ? $body : null,
                ];
            }

            $errMsg = (string) ($body['error'] ?? $body['message'] ?? "HTTP {$response->status()}");

            return [
                'ok' => false,
                'message' => $this->redactToken($errMsg, $token),
                'response' => is_array($body) ? $body : null,
            ];
        } catch (\Throwable $e) {
            $errMsg = $this->redactToken($e->getMessage(), $token);
            Log::warning('Delhivery cancelShipment failed', [
                'order_id' => $order->id,
                'awb' => $order->awb_number,
                'error' => $errMsg,
            ]);

            return [
                'ok' => false,
                'message' => $errMsg,
                'response' => null,
            ];
        }
    }

    /**
     * Fetch Delhivery packing slip / shipping label JSON for an order's AWB.
     *
     * @return array<string, mixed>|null
     */
    public function getLabel(Order $order): ?array
    {
        if (blank($order->awb_number)) {
            return null;
        }

        $settings = $this->getSettings();
        if (! $settings || ! $settings->hasToken()) {
            return null;
        }

        $token = (string) $settings->api_token_encrypted;

        try {
            $response = $this->client($token, $settings->baseUrl(), self::TIMEOUT_SECONDS)
                ->get('/api/p/packing_slip', [
                    'wbns' => $order->awb_number,
                    'pdf' => 'true',
                ]);

            if (! $response->successful()) {
                Log::warning('Delhivery getLabel failed', [
                    'order_id' => $order->id,
                    'awb' => $order->awb_number,
                    'status' => $response->status(),
                ]);

                return null;
            }

            $body = $response->json();
            if (! is_array($body)) {
                return null;
            }

            return is_array($body['packages'][0] ?? null) ? $body['packages'][0] : $body;
        } catch (\Throwable $e) {
            Log::warning('Delhivery getLabel exception', [
                'order_id' => $order->id,
                'awb' => $order->awb_number,
                'error' => $this->redactToken($e->getMessage(), $token),
            ]);

            return null;
        }
    }

    /**
     * Pull latest tracking for an eligible order with 10-min normal throttle
     * and 2-min short throttle after API failures.
     */
    public function syncOrder(Order $order, bool $force = false): bool
    {
        return $this->syncOrderResult($order, $force)['updated'];
    }

    /**
     * Pull latest tracking with structured outcome for admin UI feedback.
     *
     * @return array{ok: bool, updated: bool, throttled: bool, message: string}
     */
    public function syncOrderResult(Order $order, bool $force = false): array
    {
        if (! $this->isSyncEligible($order)) {
            return [
                'ok' => false,
                'updated' => false,
                'throttled' => false,
                'message' => 'Order is not eligible for courier tracking sync.',
            ];
        }

        if (! $force) {
            if ($order->last_tracked_at !== null && $order->last_tracked_at->gt(now()->subMinutes(self::SYNC_THROTTLE_MINUTES))) {
                return [
                    'ok' => true,
                    'updated' => false,
                    'throttled' => true,
                    'message' => 'Recently synced within 10 minutes.',
                ];
            }

            if (Cache::has($this->failThrottleKey($order->id))) {
                return [
                    'ok' => false,
                    'updated' => false,
                    'throttled' => true,
                    'message' => 'Delhivery temporarily throttled after a recent error.',
                ];
            }
        }

        $shipment = $this->trackByAwb((string) $order->awb_number);

        if ($shipment === null) {
            Cache::put($this->failThrottleKey($order->id), true, now()->addMinutes(self::FAIL_THROTTLE_MINUTES));

            return [
                'ok' => false,
                'updated' => false,
                'throttled' => false,
                'message' => 'Could not fetch live tracking from Delhivery; showing last saved status.',
            ];
        }

        Cache::forget($this->failThrottleKey($order->id));

        $updated = $this->applyTrackingPayload($shipment, OrderStatusLog::SOURCE_DELHIVERY_SYNC, $order);

        return [
            'ok' => true,
            'updated' => $updated,
            'throttled' => false,
            'message' => $updated
                ? "Status updated to {$order->status_label}."
                : 'Tracking synced — status is already up to date.',
        ];
    }

    /**
     * Lazy-sync a collection of orders; isolates each order with its own try/catch.
     *
     * @param  Collection<int, Order>  $orders
     */
    public function lazySyncCollection(Collection $orders): void
    {
        if (! $this->isEnabled()) {
            return;
        }

        foreach ($orders as $order) {
            if (! $order instanceof Order || ! $this->isSyncEligible($order)) {
                continue;
            }

            try {
                $this->syncOrder($order, false);
            } catch (\Throwable $e) {
                Log::warning('Delhivery lazySyncCollection item failed', [
                    'order_id' => $order->id,
                    'error' => $e->getMessage(),
                ]);
            }
        }
    }

    /**
     * Idempotently apply a Delhivery webhook or pull-tracking Shipment payload.
     *
     * @param  array<string, mixed>  $payload
     */
    public function applyTrackingPayload(
        array $payload,
        string $source = OrderStatusLog::SOURCE_DELHIVERY_WEBHOOK,
        ?Order $knownOrder = null
    ): bool {
        $shipment = is_array($payload['Shipment'] ?? null) ? $payload['Shipment'] : $payload;

        $awb = trim((string) ($shipment['AWB'] ?? $shipment['awb'] ?? ''));
        $referenceNo = trim((string) ($shipment['ReferenceNo'] ?? $shipment['reference_no'] ?? ''));

        $order = $knownOrder;
        if (! $order && $awb !== '') {
            $order = Order::withTrashed()->where('awb_number', $awb)->first();
        }
        if (! $order && $referenceNo !== '') {
            $order = Order::withTrashed()->where('order_number', $referenceNo)->first();
        }

        if (! $order) {
            return false;
        }

        $statusBlock = is_array($shipment['Status'] ?? null) ? $shipment['Status'] : [];
        $rawStatus = trim((string) ($statusBlock['Status'] ?? ''));
        $rawType = trim((string) ($statusBlock['StatusType'] ?? ''));
        $location = trim((string) ($statusBlock['StatusLocation'] ?? ''));
        $instructions = trim((string) ($statusBlock['Instructions'] ?? ''));
        $nslCode = trim((string) ($shipment['NSLCode'] ?? ''));

        $scans = $this->normalizeScans(is_array($shipment['Scans'] ?? null) ? $shipment['Scans'] : []);

        $snapshotAttributes = [
            'delhivery_status' => $rawStatus !== '' ? $rawStatus : $order->delhivery_status,
            'delhivery_status_type' => $rawType !== '' ? $rawType : $order->delhivery_status_type,
            'delhivery_location' => $location !== '' ? $location : $order->delhivery_location,
            'last_tracked_at' => now(),
        ];

        if ($scans !== []) {
            $snapshotAttributes['tracking_scans'] = Order::capTrackingScans($scans);
        }

        $mappedStatus = $this->mapper->map($rawStatus, $rawType, $instructions);

        // Unknown / unmapped status: store raw Delhivery fields only, do NOT touch orders.status
        if ($mappedStatus === null) {
            $order->recordTrackingSnapshot($snapshotAttributes);

            return false;
        }

        $extraAttributes = $snapshotAttributes;
        if ($mappedStatus === Order::STATUS_DELIVERED && $order->payment_method === 'cod' && $order->payment_status !== Order::PAYMENT_STATUS_PAID) {
            $extraAttributes['payment_status'] = Order::PAYMENT_STATUS_PAID;
        }

        $reason = null;
        if ($mappedStatus === Order::STATUS_RTO) {
            $reason = $instructions !== '' ? $instructions : ($rawStatus !== '' ? $rawStatus : 'Returned to Origin (RTO) by Delhivery');
        } elseif ($mappedStatus === Order::STATUS_DELIVERY_FAILED) {
            $reason = $instructions !== '' ? $instructions : ($rawStatus !== '' ? $rawStatus : 'Delivery attempt failed');
        }

        $meta = array_filter([
            'awb' => $awb !== '' ? $awb : $order->awb_number,
            'delhivery_status' => $rawStatus,
            'delhivery_status_type' => $rawType,
            'location' => $location,
            'nsl_code' => $nslCode,
            'status_datetime' => $statusBlock['StatusDateTime'] ?? $statusBlock['Date'] ?? null,
        ], fn ($v) => $v !== null && $v !== '');

        if ($source === OrderStatusLog::SOURCE_DELHIVERY_WEBHOOK) {
            $meta['raw_payload'] = $payload;
        }

        $transitioned = $order->transitionTo($mappedStatus, $source, $reason, $meta, $extraAttributes);

        if (! $transitioned) {
            $order->recordTrackingSnapshot($snapshotAttributes);
        }

        return $transitioned;
    }

    private function isSyncEligible(Order $order): bool
    {
        return filled($order->awb_number)
            && in_array($order->status, [
                Order::STATUS_PACKED,
                Order::STATUS_SHIPPED,
                Order::STATUS_DELIVERY_FAILED,
            ], true);
    }

    private function failThrottleKey(int $orderId): string
    {
        return "delhivery:sync_fail_throttle:{$orderId}";
    }

    /**
     * @param  array<string, string>  $query
     * @return array<string, mixed>|null
     */
    private function fetchPackageTracking(array $query): ?array
    {
        $settings = $this->getSettings();
        if (! $settings || ! $settings->hasToken()) {
            return null;
        }

        $token = (string) $settings->api_token_encrypted;

        try {
            $response = $this->client($token, $settings->baseUrl(), self::TIMEOUT_SECONDS)
                ->get('/api/v1/packages/json/', $query);

            if (! $response->successful()) {
                Log::warning('Delhivery tracking API non-200', [
                    'query' => $query,
                    'status' => $response->status(),
                ]);

                return null;
            }

            $shipment = $response->json('ShipmentData.0.Shipment');

            return is_array($shipment) ? $shipment : null;
        } catch (\Throwable $e) {
            Log::warning('Delhivery tracking API exception', [
                'query' => $query,
                'error' => $this->redactToken($e->getMessage(), $token),
            ]);

            return null;
        }
    }

    /**
     * @param  array<string, mixed>  $package
     */
    private function markOrderPacked(Order $order, string $waybill, array $package = []): void
    {
        $order->transitionTo(
            Order::STATUS_PACKED,
            OrderStatusLog::SOURCE_SYSTEM,
            null,
            array_filter([
                'awb_number' => $waybill,
                'courier' => 'delhivery',
                'refnum' => $package['refnum'] ?? $order->order_number,
            ]),
            [
                'awb_number' => $waybill,
                'courier_name' => 'delhivery',
                'delhivery_status' => 'Manifested',
                'delhivery_status_type' => 'UD',
                'shipment_error' => null,
            ]
        );
    }

    private function recoverDuplicateOrder(Order $order, string $token, ShippingSetting $settings): bool
    {
        try {
            $response = $this->client($token, $settings->baseUrl(), self::TIMEOUT_SECONDS)
                ->get('/api/v1/packages/json/', ['ref_ids' => $order->order_number]);

            if (! $response->successful()) {
                return false;
            }

            $shipment = $response->json('ShipmentData.0.Shipment');
            $existingAwb = is_array($shipment) ? trim((string) ($shipment['AWB'] ?? '')) : '';

            if ($existingAwb === '') {
                return false;
            }

            $this->markOrderPacked($order, $existingAwb, ['refnum' => $order->order_number]);

            return true;
        } catch (\Throwable) {
            return false;
        }
    }

    /**
     * @return array<string, mixed>
     */
    private function buildCreatePayload(Order $order, ShippingSetting $settings): array
    {
        $items = is_array($order->items) ? $order->items : [];
        $totalQty = 0;
        $descriptions = [];

        foreach ($items as $item) {
            $qty = max(1, (int) ($item['qty'] ?? 1));
            $totalQty += $qty;
            $name = trim((string) ($item['name'] ?? 'Item'));
            $unit = trim((string) ($item['unit'] ?? $item['weight'] ?? ''));
            $descriptions[] = $unit !== '' ? "{$name} ({$unit})" : $name;
        }

        $productsDesc = mb_substr(implode(', ', $descriptions) ?: 'Grocery & Spices', 0, 250);
        $isCod = $order->payment_method === 'cod';
        $fullAddress = trim($order->address.($order->landmark ? ", Near {$order->landmark}" : ''));
        $weightGrams = $this->calculateWeightGrams($items, (int) ($settings->default_weight_grams ?: 500));

        $shipment = [
            'name' => $order->customer_name,
            'add' => $fullAddress,
            'pin' => (string) $order->pincode,
            'city' => (string) $order->city,
            'state' => (string) ($order->state ?? ''),
            'country' => 'India',
            'phone' => $this->normalizePhone((string) $order->phone),
            'order' => $order->order_number,
            'payment_mode' => $isCod ? 'COD' : 'Prepaid',
            'cod_amount' => $isCod ? (float) $order->total_amount : 0,
            'total_amount' => (float) $order->total_amount,
            'products_desc' => $productsDesc,
            'quantity' => max(1, $totalQty),
            'weight' => $weightGrams,
            'seller_name' => $settings->seller_name ?: 'VIZORA FOODS',
            'invoice_number' => $order->order_number,
            'invoice_date' => ($order->created_at ?? now())->format('Y-m-d'),
        ];

        if (filled($settings->seller_gst_tin)) {
            $shipment['seller_gst_tin'] = trim((string) $settings->seller_gst_tin);
        }

        return [
            'shipments' => [$shipment],
            'pickup_location' => [
                'name' => (string) $settings->pickup_location_name,
                'add' => (string) ($settings->pickup_address ?? ''),
                'city' => (string) ($settings->pickup_city ?? ''),
                'state' => (string) ($settings->pickup_state ?? ''),
                'pin' => (string) ($settings->pickup_pin ?? ''),
                'phone' => $this->normalizePhone((string) ($settings->pickup_phone ?? '')),
                'country' => 'India',
            ],
        ];
    }

    /**
     * Calculate total shipment weight in grams from item units, with fallback to default_weight_grams.
     *
     * @param  array<int, array<string, mixed>>  $items
     */
    private function calculateWeightGrams(array $items, int $defaultGrams): int
    {
        if ($items === []) {
            return max(50, $defaultGrams);
        }

        $total = 0;
        $hasParsedAny = false;

        foreach ($items as $item) {
            $qty = max(1, (int) ($item['qty'] ?? 1));
            $unit = (string) ($item['unit'] ?? $item['weight'] ?? '');
            $parsed = $this->parseUnitToGrams($unit);

            if ($parsed !== null) {
                $total += $parsed * $qty;
                $hasParsedAny = true;
            } else {
                $total += max(50, $defaultGrams) * $qty;
            }
        }

        return $hasParsedAny ? max(50, $total) : max(50, $defaultGrams);
    }

    private function parseUnitToGrams(string $unit): ?int
    {
        $clean = strtolower(trim($unit));
        if ($clean === '') {
            return null;
        }

        // Handle formats like "2x500g", "500 g", "1kg", "1.5 kg", "250gm"
        if (preg_match('/(?:(\d+)\s*[x×]\s*)?(\d+(?:\.\d+)?)\s*(kg|kilogram|g|gm|gms|gram|grams)\b/i', $clean, $m)) {
            $multiplier = ! empty($m[1]) ? (int) $m[1] : 1;
            $value = (float) $m[2];
            $unitType = strtolower($m[3]);

            $grams = str_starts_with($unitType, 'k') ? $value * 1000 : $value;

            return (int) max(1, round($grams * $multiplier));
        }

        return null;
    }

    private function normalizePhone(string $phone): string
    {
        $digits = preg_replace('/\D+/', '', $phone) ?? '';

        if (strlen($digits) > 10 && str_starts_with($digits, '91')) {
            $digits = substr($digits, -10);
        }

        return $digits !== '' ? $digits : trim($phone);
    }

    /**
     * @param  array<string, mixed>  $body
     * @param  array<string, mixed>  $package
     */
    private function extractCreateErrorMessage(array $body, array $package, int $httpStatus): string
    {
        $parts = [];

        if (! empty($package['remarks'])) {
            $remarks = is_array($package['remarks']) ? implode('; ', array_map('strval', $package['remarks'])) : (string) $package['remarks'];
            if (trim($remarks) !== '') {
                $parts[] = trim($remarks);
            }
        }

        if (! empty($body['rmk']) && is_string($body['rmk'])) {
            $parts[] = trim($body['rmk']);
        }

        if (! empty($body['error'])) {
            $err = is_array($body['error']) ? implode('; ', array_map('strval', $body['error'])) : (string) $body['error'];
            if (trim($err) !== '') {
                $parts[] = trim($err);
            }
        }

        if (! empty($body['message']) && is_string($body['message']) && $parts === []) {
            $parts[] = trim($body['message']);
        }

        return $parts !== [] ? implode(' | ', array_unique($parts)) : "Delhivery rejected shipment (HTTP {$httpStatus}).";
    }

    private function isDuplicateOrderError(string $errorText): bool
    {
        $lower = strtolower($errorText);

        return str_contains($lower, 'duplicate')
            || str_contains($lower, 'already exists')
            || str_contains($lower, 'order id exists');
    }

    /**
     * @param  array<int, mixed>  $rawScans
     * @return array<int, array<string, mixed>>
     */
    private function normalizeScans(array $rawScans): array
    {
        $normalized = [];

        foreach ($rawScans as $entry) {
            if (! is_array($entry)) {
                continue;
            }

            $detail = is_array($entry['ScanDetail'] ?? null) ? $entry['ScanDetail'] : $entry;
            $scan = trim((string) ($detail['Scan'] ?? $detail['scan'] ?? ''));
            $time = trim((string) ($detail['ScanDateTime'] ?? $detail['ScanTime'] ?? $detail['time'] ?? ''));
            $location = trim((string) ($detail['ScannedLocation'] ?? $detail['Location'] ?? $detail['location'] ?? ''));
            $instructions = trim((string) ($detail['Instructions'] ?? $detail['instructions'] ?? ''));
            $type = trim((string) ($detail['ScanType'] ?? $detail['type'] ?? ''));

            if ($scan === '' && $time === '') {
                continue;
            }

            $normalized[] = array_filter([
                'scan' => $scan,
                'type' => $type,
                'time' => $time,
                'location' => $location,
                'instructions' => $instructions,
            ], fn ($v) => $v !== '');
        }

        return $normalized;
    }

    private function resolveBaseUrl(string $mode): string
    {
        return $mode === ShippingSetting::MODE_PRODUCTION
            ? 'https://track.delhivery.com'
            : 'https://staging-express.delhivery.com';
    }

    private function redactToken(string $message, string $token): string
    {
        if ($token === '') {
            return $message;
        }

        return str_replace($token, '[REDACTED]', $message);
    }

    private function client(string $token, string $baseUrl, int $timeoutSeconds): PendingRequest
    {
        $request = Http::baseUrl($baseUrl)
            ->withHeaders([
                'Authorization' => 'Token '.$token,
            ])
            ->acceptJson()
            ->timeout($timeoutSeconds);

        if (app()->isLocal()) {
            $request->withoutVerifying();
        }

        return $request;
    }

    /**
     * Request a courier pickup from Delhivery for the configured warehouse.
     *
     * @return array{ok: bool, message: string, pickup_id?: string|int|null}
     */
    public function requestPickup(string $pickupDate, string $pickupTime, int $expectedPackageCount): array
    {
        $settings = $this->getSettings();
        if (! $this->isEnabled() || ! $settings) {
            return [
                'ok' => false,
                'message' => 'Delhivery shipping is not enabled or warehouse is not configured.',
            ];
        }

        $token = (string) $settings->api_token_encrypted;
        $baseUrl = $settings->baseUrl();

        try {
            $response = $this->client($token, $baseUrl, self::CREATE_TIMEOUT_SECONDS)
                ->asJson()
                ->post('/fm/request/new/', [
                    'pickup_time' => $pickupTime,
                    'pickup_date' => $pickupDate,
                    'pickup_location' => $settings->pickup_location_name,
                    'expected_package_count' => max(1, $expectedPackageCount),
                ]);

            $body = $response->json();
            if ($response->successful() && is_array($body) && ! isset($body['error'])) {
                return [
                    'ok' => true,
                    'pickup_id' => $body['pickup_id'] ?? null,
                    'message' => 'Pickup scheduled successfully'.(isset($body['pickup_id']) ? " (ID: {$body['pickup_id']})." : '.'),
                ];
            }

            $err = is_array($body)
                ? ($body['error'] ?? $body['message'] ?? $response->body())
                : $response->body();

            return [
                'ok' => false,
                'message' => 'Delhivery pickup failed: '.mb_strimwidth((string) (is_string($err) ? $err : json_encode($err)), 0, 220, '...'),
            ];
        } catch (\Throwable $e) {
            Log::warning('Delhivery requestPickup failed', [
                'error' => $this->redactToken($e->getMessage(), $token),
            ]);

            return [
                'ok' => false,
                'message' => 'Could not reach Delhivery API: '.$this->redactToken($e->getMessage(), $token),
            ];
        }
    }
}

