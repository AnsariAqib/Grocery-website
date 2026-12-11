<?php

namespace Tests\Feature;

use App\Models\Order;
use App\Models\OrderStatusLog;
use App\Models\ShippingSetting;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class Phase6AccountTrackingUiTest extends TestCase
{
    use RefreshDatabase;

    private function makeUser(string $name = 'Customer'): User
    {
        return User::create([
            'name' => $name,
            'email' => strtolower($name).'-'.uniqid().'@example.com',
            'password' => bcrypt('password123'),
        ]);
    }

    private function seedDelhivery(): void
    {
        ShippingSetting::create([
            'provider' => ShippingSetting::PROVIDER_DELHIVERY,
            'api_token_encrypted' => 'dlv_secret_phase6',
            'api_token_last4' => 'ase6',
            'mode' => ShippingSetting::MODE_STAGING,
            'pickup_location_name' => 'VIZORA_SURAT_WH',
            'pickup_pin' => '395003',
            'pickup_phone' => '9876543210',
            'webhook_token' => 'wh_secret_do_not_leak_999',
            'is_active' => true,
        ]);
    }

    public function test_account_inertia_props_include_stepper_and_scans_and_never_leak_sensitive_fields(): void
    {
        $this->seedDelhivery();
        $user = $this->makeUser('Aarav');

        $scans = [
            ['scan' => 'Manifested', 'location' => 'Surat WH', 'time' => '2026-12-11T09:00:00'],
            ['scan' => 'In Transit', 'location' => 'Vadodara Hub', 'time' => '2026-12-11T12:00:00'],
            ['scan' => 'Out for Delivery', 'location' => 'Ahmedabad DC', 'time' => '2026-12-11T15:00:00'],
        ];

        $shipped = Order::create([
            'order_number' => 'VZ-P6-001',
            'user_id' => $user->id,
            'customer_name' => 'Aarav',
            'phone' => '9876543210',
            'address' => '101 SG Highway',
            'landmark' => 'Near Mall',
            'city' => 'Ahmedabad',
            'state' => 'Gujarat',
            'pincode' => '380015',
            'payment_method' => 'cod',
            'payment_status' => Order::PAYMENT_STATUS_UNPAID,
            'items' => [['id' => 1, 'name' => 'Turmeric', 'unit' => '500g', 'qty' => 1, 'price' => 180]],
            'total_amount' => 200,
            'status' => Order::STATUS_SHIPPED,
            'awb_number' => 'AWB-P6-100',
            'courier_name' => 'delhivery',
            'delhivery_status' => 'Out for Delivery',
            'delhivery_location' => 'Ahmedabad DC',
            'tracking_scans' => $scans,
            'shipment_error' => 'INTERNAL_ERR_SECRET',
            'admin_notes' => 'INTERNAL_ADMIN_NOTE_SECRET',
            'confirmed_at' => now()->subHours(5),
            'packed_at' => now()->subHours(4),
            'shipped_at' => now()->subHours(1),
            'last_tracked_at' => now()->subMinutes(2), // within 10m throttle so no HTTP call
        ]);
        $shipped->forceFill(['created_at' => now()->subHours(5)])->saveQuietly();

        OrderStatusLog::create([
            'order_id' => $shipped->id,
            'from_status' => Order::STATUS_PACKED,
            'to_status' => Order::STATUS_SHIPPED,
            'source' => OrderStatusLog::SOURCE_DELHIVERY_WEBHOOK,
            'meta' => ['raw_payload' => ['secret_internal' => 'DO_NOT_LEAK']],
            'created_at' => now(),
        ]);

        $rtoPaid = Order::create([
            'order_number' => 'VZ-P6-002',
            'user_id' => $user->id,
            'customer_name' => 'Aarav',
            'phone' => '9876543210',
            'address' => '101 SG Highway',
            'landmark' => 'Near Mall',
            'city' => 'Ahmedabad',
            'state' => 'Gujarat',
            'pincode' => '380015',
            'payment_method' => 'razorpay',
            'payment_status' => Order::PAYMENT_STATUS_PAID,
            'items' => [],
            'total_amount' => 300,
            'status' => Order::STATUS_RTO,
            'status_reason' => 'Customer refused parcel',
        ]);

        $response = $this->actingAs($user)->get('/account');

        $response->assertStatus(200)
            ->assertInertia(fn (Assert $page) => $page
                ->component('Account')
                ->has('orders', 2)
                // Newest first: VZ-P6-002 (RTO paid -> friendly refund message, no internal flag)
                ->where('orders.0.order_number', 'VZ-P6-002')
                ->where('orders.0.refund_message', 'Refund will be processed by our team.')
                ->where('orders.0.can_cancel', false)
                ->missing('orders.0.needs_refund_review')
                ->missing('orders.0.admin_notes')
                // VZ-P6-001 (Shipped -> stepper timestamps + newest-first scans + no leaks)
                ->where('orders.1.order_number', 'VZ-P6-001')
                ->where('orders.1.courier_name', 'Delhivery')
                ->where('orders.1.awb_number', 'AWB-P6-100')
                ->where('orders.1.tracking_url', 'https://www.delhivery.com/track-v2/package/AWB-P6-100')
                ->where('orders.1.can_refresh', true)
                ->where('orders.1.can_cancel', false)
                ->where('orders.1.tracking_scans.0.scan', 'Out for Delivery')
                ->where('orders.1.tracking_scans.2.scan', 'Manifested')
                ->has('orders.1.confirmed_at')
                ->has('orders.1.packed_at')
                ->has('orders.1.shipped_at')
                ->missing('orders.1.admin_notes')
                ->missing('orders.1.shipment_error')
                ->missing('orders.1.status_logs')
            );

        $rawHtml = $response->getContent();
        $this->assertStringNotContainsString('INTERNAL_ADMIN_NOTE_SECRET', $rawHtml);
        $this->assertStringNotContainsString('INTERNAL_ERR_SECRET', $rawHtml);
        $this->assertStringNotContainsString('DO_NOT_LEAK', $rawHtml);
        $this->assertStringNotContainsString('wh_secret_do_not_leak_999', $rawHtml);
    }

    public function test_account_sync_endpoint_respects_throttle_and_enforces_ownership(): void
    {
        $this->seedDelhivery();
        $owner = $this->makeUser('Owner');
        $other = $this->makeUser('Other');

        $order = Order::create([
            'order_number' => 'VZ-SYNC-10',
            'user_id' => $owner->id,
            'customer_name' => 'Owner',
            'phone' => '9876543210',
            'address' => '12 Road',
            'landmark' => 'Near Gate',
            'city' => 'Surat',
            'state' => 'Gujarat',
            'pincode' => '395003',
            'payment_method' => 'cod',
            'payment_status' => Order::PAYMENT_STATUS_UNPAID,
            'items' => [],
            'total_amount' => 200,
            'status' => Order::STATUS_PACKED,
            'awb_number' => 'AWB-SYNC-P6',
            'admin_notes' => 'CONFIDENTIAL_NOTE',
            'last_tracked_at' => now()->subMinutes(15),
        ]);

        // Another user gets 403 on sync and cancel
        $this->actingAs($other)
            ->postJson("/account/orders/{$order->id}/sync")
            ->assertStatus(403);

        $this->actingAs($other)
            ->postJson("/account/orders/{$order->id}/cancel")
            ->assertStatus(403);

        // Non-existent / archived order returns 404 on sync
        $this->actingAs($owner)
            ->postJson('/account/orders/999999/sync')
            ->assertStatus(404);

        Http::fake([
            'staging-express.delhivery.com/api/v1/packages/json/*' => Http::response([
                'ShipmentData' => [[
                    'Shipment' => [
                        'AWB' => 'AWB-SYNC-P6',
                        'Status' => ['Status' => 'In Transit', 'StatusType' => 'UD', 'StatusLocation' => 'Bharuch'],
                    ],
                ]],
            ], 200),
        ]);

        // First sync succeeds -> 200, updates status, does not leak admin_notes
        $first = $this->actingAs($owner)->postJson("/account/orders/{$order->id}/sync");
        $first->assertStatus(200)
            ->assertJson([
                'ok' => true,
                'updated' => true,
                'order' => [
                    'status' => Order::STATUS_SHIPPED,
                    'delhivery_location' => 'Bharuch',
                ],
            ]);
        $this->assertStringNotContainsString('CONFIDENTIAL_NOTE', $first->getContent());

        // Second sync within 10 minutes -> 429 friendly throttle
        $second = $this->actingAs($owner)->postJson("/account/orders/{$order->id}/sync");
        $second->assertStatus(429)
            ->assertJson([
                'ok' => false,
                'throttled' => true,
            ]);
    }
}

