<?php

namespace Tests\Feature;

use App\Models\Order;
use App\Models\OrderStatusLog;
use App\Models\ShippingSetting;
use App\Models\User;
use App\Services\DelhiveryService;
use App\Services\DelhiveryStatusMapper;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Tests\TestCase;

class Phase2DelhiveryServiceTest extends TestCase
{
    use RefreshDatabase;

    private const TEST_TOKEN = 'dlv_super_secret_token_99887766';

    private function seedDelhiverySettings(bool $active = true): ShippingSetting
    {
        return ShippingSetting::create([
            'provider' => ShippingSetting::PROVIDER_DELHIVERY,
            'api_token_encrypted' => self::TEST_TOKEN,
            'api_token_last4' => '7766',
            'mode' => ShippingSetting::MODE_STAGING,
            'pickup_location_name' => 'VIZORA_SURAT_WH',
            'pickup_address' => 'Plot 42, GIDC Surat',
            'pickup_city' => 'Surat',
            'pickup_state' => 'Gujarat',
            'pickup_pin' => '395003',
            'pickup_phone' => '9876543210',
            'seller_name' => 'VIZORA FOODS',
            'default_weight_grams' => 500,
            'webhook_token' => 'wh_secret_1234567890',
            'is_active' => $active,
        ]);
    }

    private function makeOrder(array $overrides = []): Order
    {
        $user = User::create([
            'name' => 'Customer User',
            'email' => 'cust-'.uniqid().'@example.com',
            'password' => bcrypt('password123'),
        ]);

        return Order::create(array_merge([
            'order_number' => Order::generateOrderNumber(),
            'user_id' => $user->id,
            'customer_name' => 'Rohan Mehta',
            'phone' => '9876501234',
            'address' => '45 Ring Road',
            'landmark' => 'Near Textile Market',
            'city' => 'Surat',
            'state' => 'Gujarat',
            'pincode' => '395002',
            'payment_method' => 'cod',
            'payment_status' => Order::PAYMENT_STATUS_UNPAID,
            'items' => [
                ['id' => 1, 'name' => 'Turmeric Powder', 'unit' => '500g', 'qty' => 2, 'price' => 150],
                ['id' => 2, 'name' => 'Chilli Powder', 'unit' => '1 kg', 'qty' => 1, 'price' => 300],
            ],
            'mrp_total' => 650,
            'subtotal' => 600,
            'discount_total' => 50,
            'delivery_fee' => 20,
            'total_amount' => 620,
            'status' => Order::STATUS_CONFIRMED,
            'confirmed_at' => now(),
        ], $overrides));
    }

    public function test_allowed_transitions_include_all_required_paths(): void
    {
        $this->assertContains(Order::STATUS_RTO, Order::ALLOWED_TRANSITIONS[Order::STATUS_SHIPPED]);
        $this->assertContains(Order::STATUS_RTO, Order::ALLOWED_TRANSITIONS[Order::STATUS_DELIVERY_FAILED]);
        $this->assertContains(Order::STATUS_DELIVERED, Order::ALLOWED_TRANSITIONS[Order::STATUS_DELIVERY_FAILED]);
        $this->assertContains(Order::STATUS_CANCELLED, Order::ALLOWED_TRANSITIONS[Order::STATUS_PACKED]);
        $this->assertContains(Order::STATUS_CANCELLED, Order::ALLOWED_TRANSITIONS[Order::STATUS_CONFIRMED]);
    }

    public function test_create_shipment_success_for_cod_and_idempotency(): void
    {
        $this->seedDelhiverySettings();
        $order = $this->makeOrder(['payment_method' => 'cod', 'total_amount' => 620]);

        Http::fake([
            'staging-express.delhivery.com/api/cmu/create.json' => Http::response([
                'success' => true,
                'packages' => [
                    [
                        'client' => 'VIZORA',
                        'refnum' => $order->order_number,
                        'waybill' => '1234567890123',
                        'status' => 'Success',
                        'remarks' => [],
                    ],
                ],
            ], 200),
        ]);

        $service = app(DelhiveryService::class);
        $this->assertTrue($service->createShipment($order));

        Http::assertSent(function (Request $request) use ($order): bool {
            $data = $request->data();
            $decoded = json_decode((string) ($data['data'] ?? ''), true);
            $shipment = $decoded['shipments'][0] ?? [];
            $pickup = $decoded['pickup_location'] ?? [];

            return $request->hasHeader('Authorization', 'Token '.self::TEST_TOKEN)
                && ($data['format'] ?? null) === 'json'
                && ($shipment['order'] ?? null) === $order->order_number
                && ($shipment['payment_mode'] ?? null) === 'COD'
                && (float) ($shipment['cod_amount'] ?? -1) === 620.0
                && (int) ($shipment['weight'] ?? 0) === 2000 // (500g*2) + (1kg*1)
                && ($pickup['name'] ?? null) === 'VIZORA_SURAT_WH';
        });

        $fresh = $order->fresh();
        $this->assertSame('1234567890123', $fresh->awb_number);
        $this->assertSame(Order::STATUS_PACKED, $fresh->status);
        $this->assertSame('Manifested', $fresh->delhivery_status);
        $this->assertNull($fresh->shipment_error);
        $this->assertNotNull($fresh->packed_at);

        $log = $fresh->statusLogs()->first();
        $this->assertNotNull($log);
        $this->assertSame(OrderStatusLog::SOURCE_SYSTEM, $log->source);
        $this->assertSame(Order::STATUS_PACKED, $log->to_status);

        // Idempotent second call must NOT send another HTTP request
        $this->assertTrue($service->createShipment($fresh));
        Http::assertSentCount(1);
    }

    public function test_create_shipment_uses_prepaid_payload_for_razorpay_and_default_weight_fallback(): void
    {
        $this->seedDelhiverySettings();
        $order = $this->makeOrder([
            'payment_method' => 'razorpay',
            'payment_status' => Order::PAYMENT_STATUS_PAID,
            'total_amount' => 450,
            'items' => [['id' => 1, 'name' => 'Masala Combo', 'unit' => 'Family Pack', 'qty' => 2, 'price' => 215]],
        ]);

        Http::fake([
            'staging-express.delhivery.com/api/cmu/create.json' => Http::response([
                'success' => true,
                'packages' => [['waybill' => '998877665544', 'status' => 'Success']],
            ], 200),
        ]);

        $this->assertTrue(app(DelhiveryService::class)->createShipment($order));

        Http::assertSent(function (Request $request): bool {
            $decoded = json_decode((string) ($request->data()['data'] ?? ''), true);
            $shipment = $decoded['shipments'][0] ?? [];

            return ($shipment['payment_mode'] ?? null) === 'Prepaid'
                && (float) ($shipment['cod_amount'] ?? -1) === 0.0
                && (int) ($shipment['weight'] ?? 0) === 500;
        });
    }

    public function test_create_shipment_failure_swallows_exception_saves_error_and_never_logs_token(): void
    {
        $this->seedDelhiverySettings();
        $order = $this->makeOrder();

        $loggedMessages = [];
        Log::listen(function ($event) use (&$loggedMessages): void {
            $loggedMessages[] = $event->message.' '.json_encode($event->context);
        });

        Http::fake([
            'staging-express.delhivery.com/api/cmu/create.json' => Http::response([
                'success' => false,
                'rmk' => 'Warehouse invalid for token '.self::TEST_TOKEN,
                'packages' => [['status' => 'Fail', 'remarks' => ['Pickup location not found']]],
            ], 400),
        ]);

        $ok = app(DelhiveryService::class)->createShipment($order);

        $this->assertFalse($ok);
        $fresh = $order->fresh();
        $this->assertSame(Order::STATUS_CONFIRMED, $fresh->status);
        $this->assertNull($fresh->awb_number);
        $this->assertNotNull($fresh->shipment_error);
        $this->assertStringNotContainsString(self::TEST_TOKEN, (string) $fresh->shipment_error);

        $this->assertNotEmpty($loggedMessages);
        foreach ($loggedMessages as $entry) {
            $this->assertStringNotContainsString(self::TEST_TOKEN, $entry);
        }
    }

    public function test_create_shipment_recovers_waybill_on_duplicate_order_id_or_saves_clean_error(): void
    {
        $this->seedDelhiverySettings();

        // Case A: Duplicate order error recovers existing waybill via ref_ids lookup
        $orderA = $this->makeOrder();
        Http::fake([
            'staging-express.delhivery.com/api/cmu/create.json' => Http::response([
                'success' => false,
                'packages' => [['status' => 'Fail', 'remarks' => ['Duplicate order id']]],
            ], 200),
            'staging-express.delhivery.com/api/v1/packages/json/*' => Http::response([
                'ShipmentData' => [
                    ['Shipment' => ['AWB' => '555444333222', 'ReferenceNo' => $orderA->order_number]],
                ],
            ], 200),
        ]);

        $service = app(DelhiveryService::class);
        $this->assertTrue($service->createShipment($orderA));
        $this->assertSame('555444333222', $orderA->fresh()->awb_number);
        $this->assertSame(Order::STATUS_PACKED, $orderA->fresh()->status);

        // Case B: Duplicate order error with no matching active AWB records clean error
        Http::swap(new \Illuminate\Http\Client\Factory());
        $orderB = $this->makeOrder();
        Http::fake([
            'staging-express.delhivery.com/api/cmu/create.json' => Http::response([
                'success' => false,
                'packages' => [['status' => 'Fail', 'remarks' => ['Duplicate order reference']]],
            ], 200),
            'staging-express.delhivery.com/api/v1/packages/json/*' => Http::response([
                'ShipmentData' => [],
            ], 200),
        ]);

        $this->assertFalse($service->createShipment($orderB));
        $this->assertSame(Order::STATUS_CONFIRMED, $orderB->fresh()->status);
        $this->assertStringContainsString('Duplicate order reference', (string) $orderB->fresh()->shipment_error);
    }

    public function test_delhivery_status_mapper_covers_all_status_text_and_type_cases(): void
    {
        $mapper = new DelhiveryStatusMapper();

        $this->assertSame(Order::STATUS_PACKED, $mapper->map('Manifested', 'UD'));
        $this->assertSame(Order::STATUS_SHIPPED, $mapper->map('In Transit', 'UD'));
        $this->assertSame(Order::STATUS_SHIPPED, $mapper->map('Dispatched', 'UD'));
        $this->assertSame(Order::STATUS_SHIPPED, $mapper->map('Pending', 'UD'));
        $this->assertSame(Order::STATUS_SHIPPED, $mapper->map('Out for Delivery', 'UD'));
        $this->assertSame(Order::STATUS_SHIPPED, $mapper->map('Reached Hub', 'OFD'));

        $this->assertSame(Order::STATUS_DELIVERED, $mapper->map('Delivered', 'DL'));
        $this->assertSame(Order::STATUS_DELIVERED, $mapper->map('Completed', 'DL'));

        $this->assertSame(Order::STATUS_DELIVERY_FAILED, $mapper->map('Undelivered', 'UD'));
        $this->assertSame(Order::STATUS_DELIVERY_FAILED, $mapper->map('Not Delivered', 'UD'));
        $this->assertSame(Order::STATUS_DELIVERY_FAILED, $mapper->map('Delivery Attempt Failed', 'UD'));
        $this->assertSame(Order::STATUS_DELIVERY_FAILED, $mapper->map('Pending', 'UD', 'Undelivered - customer unavailable'));

        $this->assertSame(Order::STATUS_RTO, $mapper->map('RTO', 'RT'));
        $this->assertSame(Order::STATUS_RTO, $mapper->map('RTO Initiated', 'UD'));
        $this->assertSame(Order::STATUS_RTO, $mapper->map('Returned', 'RT'));
        $this->assertSame(Order::STATUS_RTO, $mapper->map('RTO Delivered', 'DL'));

        $this->assertNull($mapper->map('Custom Hold Inspection', 'UD'));
        $this->assertNull($mapper->map('', ''));
    }

    public function test_apply_tracking_payload_handles_unknown_idempotency_cod_paid_and_rto_refund_review(): void
    {
        $this->seedDelhiverySettings();
        $service = app(DelhiveryService::class);

        // 1. Unknown status updates raw delhivery_status only, keeps order.status unchanged
        $codOrder = $this->makeOrder([
            'status' => Order::STATUS_PACKED,
            'awb_number' => 'AWB-COD-1',
            'payment_method' => 'cod',
            'payment_status' => Order::PAYMENT_STATUS_UNPAID,
        ]);

        $changed = $service->applyTrackingPayload([
            'Shipment' => [
                'AWB' => 'AWB-COD-1',
                'Status' => [
                    'Status' => 'Mystery Scan Event',
                    'StatusType' => 'UD',
                    'StatusLocation' => 'Ahmedabad Hub',
                ],
            ],
        ]);

        $this->assertFalse($changed);
        $this->assertSame(Order::STATUS_PACKED, $codOrder->fresh()->status);
        $this->assertSame('Mystery Scan Event', $codOrder->fresh()->delhivery_status);
        $this->assertSame(0, $codOrder->statusLogs()->count());

        // 2. Delivered webhook transitions COD order -> delivered & payment_status -> paid; duplicate is idempotent
        $deliveredPayload = [
            'Shipment' => [
                'AWB' => 'AWB-COD-1',
                'Status' => [
                    'Status' => 'Delivered',
                    'StatusType' => 'DL',
                    'StatusLocation' => 'Surat DC',
                ],
                'Scans' => array_map(
                    fn ($i) => ['ScanDetail' => ['Scan' => "S{$i}", 'ScanTime' => "2026-12-11T10:00:{$i}"]],
                    range(1, 35)
                ),
            ],
        ];

        $this->assertTrue($service->applyTrackingPayload($deliveredPayload));
        $this->assertFalse($service->applyTrackingPayload($deliveredPayload)); // duplicate idempotent

        $freshCod = $codOrder->fresh();
        $this->assertSame(Order::STATUS_DELIVERED, $freshCod->status);
        $this->assertSame(Order::PAYMENT_STATUS_PAID, $freshCod->payment_status);
        $this->assertCount(30, $freshCod->tracking_scans);
        $this->assertSame(1, $freshCod->statusLogs()->count());

        // 3. Prepaid RTO flags needsRefundReview() without auto-refunding
        $prepaidOrder = $this->makeOrder([
            'status' => Order::STATUS_SHIPPED,
            'awb_number' => 'AWB-PRE-2',
            'payment_method' => 'razorpay',
            'payment_status' => Order::PAYMENT_STATUS_PAID,
        ]);

        $this->assertTrue($service->applyTrackingPayload([
            'Shipment' => [
                'AWB' => 'AWB-PRE-2',
                'Status' => [
                    'Status' => 'RTO Initiated',
                    'StatusType' => 'RT',
                    'Instructions' => 'Customer refused parcel',
                ],
            ],
        ]));

        $freshPrepaid = $prepaidOrder->fresh();
        $this->assertSame(Order::STATUS_RTO, $freshPrepaid->status);
        $this->assertSame(Order::PAYMENT_STATUS_PAID, $freshPrepaid->payment_status);
        $this->assertTrue($freshPrepaid->needsRefundReview());
    }

    public function test_sync_order_and_lazy_sync_respect_10m_and_2m_throttles_and_timeout_safety(): void
    {
        $this->seedDelhiverySettings();
        $service = app(DelhiveryService::class);

        $packed = $this->makeOrder([
            'status' => Order::STATUS_PACKED,
            'awb_number' => 'AWB-SYNC-1',
            'last_tracked_at' => now()->subMinutes(5), // within 10-min throttle
        ]);

        Http::fake([
            'staging-express.delhivery.com/api/v1/packages/json/*' => Http::response([
                'ShipmentData' => [[
                    'Shipment' => [
                        'AWB' => 'AWB-SYNC-1',
                        'Status' => ['Status' => 'In Transit', 'StatusType' => 'UD', 'StatusLocation' => 'Vadodara'],
                    ],
                ]],
            ], 200),
        ]);

        // Skipped due to 10-min throttle
        $this->assertFalse($service->syncOrder($packed, false));
        Http::assertNothingSent();

        // Force=true bypasses 10-min throttle
        $this->assertTrue($service->syncOrder($packed, true));
        $this->assertSame(Order::STATUS_SHIPPED, $packed->fresh()->status);

        // API timeout does NOT crash, keeps old status, and enables 2-min fail throttle
        Http::swap(new \Illuminate\Http\Client\Factory());
        $failingOrder = $this->makeOrder([
            'status' => Order::STATUS_SHIPPED,
            'awb_number' => 'AWB-TIMEOUT-2',
            'last_tracked_at' => now()->subMinutes(20),
        ]);

        $attempts = 0;
        Http::fake(function () use (&$attempts) {
            $attempts++;
            throw new ConnectionException('cURL error 28: Operation timed out after 5000 milliseconds');
        });

        $this->assertFalse($service->syncOrder($failingOrder, false));
        $this->assertSame(Order::STATUS_SHIPPED, $failingOrder->fresh()->status);
        $this->assertSame(1, $attempts);

        // Second call within 2 minutes is throttled (no HTTP call)
        $this->assertFalse($service->syncOrder($failingOrder, false));
        $this->assertSame(1, $attempts);

        // Travel past 2 minutes -> allowed to retry
        Carbon::setTestNow(now()->addMinutes(3));
        $this->assertFalse($service->syncOrder($failingOrder, false));
        $this->assertSame(2, $attempts);
        Carbon::setTestNow();
    }

    public function test_pincode_serviceability_caches_24h_and_fails_open_on_outage(): void
    {
        $this->seedDelhiverySettings();
        $service = app(DelhiveryService::class);
        Cache::flush();

        Http::fake([
            'staging-express.delhivery.com/c/api/pin-codes/json/*' => Http::response([
                'delivery_codes' => [[
                    'postal_code' => ['pin' => 395002, 'pre_paid' => 'Y', 'cash' => 'Y'],
                ]],
            ], 200),
        ]);

        $first = $service->checkPincodeServiceability('395002');
        $second = $service->checkPincodeServiceability('395002');

        $this->assertTrue($first['serviceable']);
        $this->assertTrue($first['cod']);
        $this->assertFalse($first['fail_open']);
        $this->assertSame($first, $second);
        Http::assertSentCount(1); // 24h cache hit

        // API outage on an uncached pincode must fail-open and NOT cache failure
        Http::swap(new \Illuminate\Http\Client\Factory());
        Http::fake([
            'staging-express.delhivery.com/c/api/pin-codes/json/*' => Http::response([], 503),
        ]);

        $outage = $service->checkPincodeServiceability('380001');
        $this->assertTrue($outage['serviceable']);
        $this->assertTrue($outage['fail_open']);
        $this->assertNull(Cache::get('delhivery:pincode:staging:380001'));
    }

    public function test_cancel_shipment_and_get_label_work_with_delhivery_endpoints(): void
    {
        $this->seedDelhiverySettings();
        $order = $this->makeOrder([
            'status' => Order::STATUS_PACKED,
            'awb_number' => '112233445566',
        ]);

        Http::fake([
            'staging-express.delhivery.com/api/p/packing_slip*' => Http::response([
                'packages' => [[
                    'wbn' => '112233445566',
                    'barcode' => 'data:image/png;base64,ABC',
                ]],
            ], 200),
            'staging-express.delhivery.com/api/p/edit' => Http::response([
                'status' => true,
                'waybill' => '112233445566',
            ], 200),
        ]);

        $service = app(DelhiveryService::class);
        $label = $service->getLabel($order);
        $this->assertSame('112233445566', $label['wbn'] ?? null);

        $cancel = $service->cancelShipment($order);
        $this->assertTrue($cancel['ok']);
    }
}
