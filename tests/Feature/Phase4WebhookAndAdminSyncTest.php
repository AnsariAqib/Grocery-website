<?php

namespace Tests\Feature;

use App\Filament\Resources\Orders\Pages\EditOrder;
use App\Filament\Resources\Orders\Pages\ListOrders;
use App\Models\Order;
use App\Models\OrderStatusLog;
use App\Models\ShippingSetting;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Livewire\Livewire;
use Tests\TestCase;

class Phase4WebhookAndAdminSyncTest extends TestCase
{
    use RefreshDatabase;

    private const WEBHOOK_TOKEN = 'wh_super_secret_token_9988776655';

    private function seedSettings(bool $active = true): ShippingSetting
    {
        return ShippingSetting::create([
            'provider' => ShippingSetting::PROVIDER_DELHIVERY,
            'api_token_encrypted' => 'dlv_api_token_123456',
            'api_token_last4' => '3456',
            'mode' => ShippingSetting::MODE_STAGING,
            'pickup_location_name' => 'VIZORA_SURAT_WH',
            'pickup_pin' => '395003',
            'pickup_phone' => '9876543210',
            'webhook_token' => self::WEBHOOK_TOKEN,
            'is_active' => $active,
        ]);
    }

    private function makeUser(bool $isAdmin = false): User
    {
        $user = User::create([
            'name' => 'Phase4 User',
            'email' => 'p4-'.uniqid().'@example.com',
            'password' => bcrypt('password123'),
        ]);
        if ($isAdmin) {
            $user->forceFill(['is_admin' => true])->save();
        }

        return $user->fresh();
    }

    private function makeOrder(User $user, array $overrides = []): Order
    {
        return Order::create(array_merge([
            'order_number' => Order::generateOrderNumber(),
            'user_id' => $user->id,
            'customer_name' => 'Aarav Patel',
            'phone' => '9876543210',
            'address' => '21 Ring Road',
            'landmark' => 'Near Tower',
            'city' => 'Surat',
            'state' => 'Gujarat',
            'pincode' => '395003',
            'payment_method' => 'cod',
            'payment_status' => Order::PAYMENT_STATUS_UNPAID,
            'items' => [['id' => 1, 'name' => 'Turmeric', 'unit' => '500g', 'qty' => 1, 'price' => 180]],
            'total_amount' => 200,
            'status' => Order::STATUS_PACKED,
            'awb_number' => 'AWB-'.random_int(100000, 999999),
        ], $overrides));
    }

    public function test_webhook_valid_token_updates_status_saves_raw_meta_and_is_idempotent(): void
    {
        $this->seedSettings();
        $customer = $this->makeUser();
        $order = $this->makeOrder($customer, ['awb_number' => '112233445566']);

        $payload = [
            'Shipment' => [
                'AWB' => '112233445566',
                'ReferenceNo' => $order->order_number,
                'NSLCode' => 'X-PI',
                'Status' => [
                    'Status' => 'Out for Delivery',
                    'StatusType' => 'UD',
                    'StatusLocation' => 'Surat Delivery Hub',
                    'StatusDateTime' => '2026-12-11T11:30:00',
                    'Instructions' => 'Out with rider',
                ],
            ],
        ];

        $this->postJson('/webhooks/delhivery/'.self::WEBHOOK_TOKEN, $payload)
            ->assertStatus(200)
            ->assertJson(['status' => 'success']);

        $fresh = $order->fresh();
        $this->assertSame(Order::STATUS_SHIPPED, $fresh->status);
        $this->assertSame('Out for Delivery', $fresh->delhivery_status);
        $this->assertSame('Surat Delivery Hub', $fresh->delhivery_location);
        $this->assertSame(1, $fresh->statusLogs()->count());

        $log = $fresh->statusLogs()->first();
        $this->assertSame(OrderStatusLog::SOURCE_DELHIVERY_WEBHOOK, $log->source);
        $this->assertSame($payload, $log->meta['raw_payload'] ?? null);

        // Duplicate event is idempotent — no second log or status change
        $this->postJson('/webhooks/delhivery/'.self::WEBHOOK_TOKEN, $payload)
            ->assertStatus(200)
            ->assertJson(['status' => 'success']);

        $this->assertSame(1, $fresh->statusLogs()->count());
    }

    public function test_webhook_invalid_token_returns_403_and_never_logs_token(): void
    {
        $this->seedSettings();

        $logged = [];
        Log::listen(function ($event) use (&$logged): void {
            $logged[] = $event->message.' '.json_encode($event->context);
        });

        $badToken = 'wrong_secret_attempt_12345';
        $this->postJson('/webhooks/delhivery/'.$badToken, [
            'Shipment' => ['AWB' => '112233'],
        ])->assertStatus(403);

        foreach ($logged as $entry) {
            $this->assertStringNotContainsString(self::WEBHOOK_TOKEN, $entry);
            $this->assertStringNotContainsString($badToken, $entry);
        }
    }

    public function test_webhook_unknown_awb_and_malformed_payload_return_200_without_crashing(): void
    {
        $this->seedSettings();

        $this->postJson('/webhooks/delhivery/'.self::WEBHOOK_TOKEN, [
            'Shipment' => [
                'AWB' => 'UNKNOWN-AWB-999',
                'Status' => ['Status' => 'In Transit', 'StatusType' => 'UD'],
            ],
        ])->assertStatus(200)->assertJson(['status' => 'success']);

        // Malformed / empty payload
        $this->post('/webhooks/delhivery/'.self::WEBHOOK_TOKEN, [], ['CONTENT_TYPE' => 'application/json'])
            ->assertStatus(200)
            ->assertJson(['status' => 'success']);

        $this->postJson('/webhooks/delhivery/'.self::WEBHOOK_TOKEN, [
            'unexpected_key' => 'hello',
        ])->assertStatus(200)->assertJson(['status' => 'success']);
    }

    public function test_webhook_does_not_override_terminal_order_status_and_saves_delhivery_status(): void
    {
        $this->seedSettings();
        $customer = $this->makeUser();

        $cancelled = $this->makeOrder($customer, [
            'status' => Order::STATUS_CANCELLED,
            'awb_number' => 'AWB-TERM-1',
        ]);
        $cancelled->delete(); // soft-deleted as well

        $this->postJson('/webhooks/delhivery/'.self::WEBHOOK_TOKEN, [
            'Shipment' => [
                'AWB' => 'AWB-TERM-1',
                'Status' => [
                    'Status' => 'Delivered',
                    'StatusType' => 'DL',
                    'StatusLocation' => 'Surat',
                ],
            ],
        ])->assertStatus(200)->assertJson(['status' => 'success']);

        $fresh = Order::withTrashed()->findOrFail($cancelled->id);
        $this->assertSame(Order::STATUS_CANCELLED, $fresh->status);
        $this->assertSame('Delivered', $fresh->delhivery_status);
        $this->assertSame(0, $fresh->statusLogs()->count());
    }

    public function test_admin_list_orders_lazy_sync_throttle_and_sync_now_and_bulk_sync(): void
    {
        $this->seedSettings();
        $admin = $this->makeUser(isAdmin: true);
        $customer = $this->makeUser();

        $staleOrder = $this->makeOrder($customer, [
            'order_number' => 'VZ-500001',
            'status' => Order::STATUS_PACKED,
            'awb_number' => 'AWB-STALE-1',
            'last_tracked_at' => now()->subMinutes(15),
        ]);

        $freshOrder = $this->makeOrder($customer, [
            'order_number' => 'VZ-500002',
            'status' => Order::STATUS_PACKED,
            'awb_number' => 'AWB-FRESH-2',
            'last_tracked_at' => now()->subMinutes(2),
        ]);

        Http::fake([
            'staging-express.delhivery.com/api/v1/packages/json/?waybill=AWB-STALE-1' => Http::response([
                'ShipmentData' => [[
                    'Shipment' => [
                        'AWB' => 'AWB-STALE-1',
                        'Status' => ['Status' => 'In Transit', 'StatusType' => 'UD', 'StatusLocation' => 'Navsari'],
                    ],
                ]],
            ], 200),
            'staging-express.delhivery.com/api/v1/packages/json/?waybill=AWB-FRESH-2' => Http::response([
                'ShipmentData' => [[
                    'Shipment' => [
                        'AWB' => 'AWB-FRESH-2',
                        'Status' => ['Status' => 'Out for Delivery', 'StatusType' => 'OFD', 'StatusLocation' => 'Surat'],
                    ],
                ]],
            ], 200),
        ]);

        $this->actingAs($admin, 'admin');

        // 1. Page load lazy-syncs ONLY staleOrder (15m > 10m), skips freshOrder (2m < 10m)
        Livewire::test(ListOrders::class)
            ->assertOk();

        $this->assertSame(Order::STATUS_SHIPPED, $staleOrder->fresh()->status);
        $this->assertSame(Order::STATUS_PACKED, $freshOrder->fresh()->status);
        Http::assertSentCount(1);

        // 2. Force "Sync Now" bypasses 10-min throttle on freshOrder
        Livewire::test(ListOrders::class)
            ->call('syncOrderNow', $freshOrder->id);

        $this->assertSame(Order::STATUS_SHIPPED, $freshOrder->fresh()->status);

        // 3. "Sync All Visible" handles API outage softly without crashing
        Http::swap(new \Illuminate\Http\Client\Factory());
        Http::fake([
            'staging-express.delhivery.com/api/v1/packages/json/*' => Http::response([], 503),
        ]);

        Livewire::test(ListOrders::class)
            ->call('syncVisibleOrders')
            ->assertOk();
    }

    public function test_admin_edit_order_syncs_on_open_throttled_and_has_sync_now_action(): void
    {
        $this->seedSettings();
        $admin = $this->makeUser(isAdmin: true);
        $customer = $this->makeUser();

        $order = $this->makeOrder($customer, [
            'status' => Order::STATUS_PACKED,
            'awb_number' => 'AWB-EDIT-1',
            'last_tracked_at' => now()->subMinutes(15),
        ]);

        Http::fake([
            'staging-express.delhivery.com/api/v1/packages/json/*' => Http::sequence()
                ->push([
                    'ShipmentData' => [[
                        'Shipment' => [
                            'AWB' => 'AWB-EDIT-1',
                            'Status' => ['Status' => 'In Transit', 'StatusType' => 'UD', 'StatusLocation' => 'Vadodara'],
                        ],
                    ]],
                ], 200)
                ->push([
                    'ShipmentData' => [[
                        'Shipment' => [
                            'AWB' => 'AWB-EDIT-1',
                            'Status' => ['Status' => 'Delivered', 'StatusType' => 'DL', 'StatusLocation' => 'Surat'],
                        ],
                    ]],
                ], 200),
        ]);

        $this->actingAs($admin, 'admin');

        $component = Livewire::test(EditOrder::class, ['record' => $order->getRouteKey()])
            ->assertOk();

        // Synced on open from packed -> shipped
        $this->assertSame(Order::STATUS_SHIPPED, $order->fresh()->status);

        // Clicking header "Sync Now" forces sync -> delivered
        $component->callAction('syncNow');

        $this->assertSame(Order::STATUS_DELIVERED, $order->fresh()->status);
        Http::assertSentCount(2);
    }
}

