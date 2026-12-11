<?php

namespace Tests\Feature;

use App\Filament\Pages\DelhiverySettingsPage;
use App\Models\Order;
use App\Models\OrderStatusLog;
use App\Models\ShippingSetting;
use App\Models\ShippingSettingAuditLog;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use InvalidArgumentException;
use Livewire\Livewire;
use Tests\TestCase;

class Phase1FoundationTest extends TestCase
{
    use RefreshDatabase;

    private function makeUser(bool $isAdmin = false, bool $isSuperAdmin = false): User
    {
        $user = User::create([
            'name' => 'Test User',
            'email' => 'user-'.uniqid().'@example.com',
            'password' => bcrypt('password123'),
        ]);

        $user->forceFill([
            'is_admin' => $isAdmin,
            'is_super_admin' => $isSuperAdmin,
        ])->save();

        return $user->fresh();
    }

    private function makeOrder(User $user, array $overrides = []): Order
    {
        return Order::create(array_merge([
            'order_number' => Order::generateOrderNumber(),
            'user_id' => $user->id,
            'customer_name' => 'Aarav Patel',
            'phone' => '9876543210',
            'address' => '12 Market Road',
            'landmark' => 'Near Station',
            'city' => 'Surat',
            'state' => 'Gujarat',
            'pincode' => '395003',
            'payment_method' => 'cod',
            'payment_status' => Order::PAYMENT_STATUS_UNPAID,
            'items' => [['id' => 1, 'name' => 'Turmeric', 'unit' => '500g', 'qty' => 1, 'price' => 180]],
            'mrp_total' => 200,
            'subtotal' => 180,
            'discount_total' => 20,
            'delivery_fee' => 20,
            'total_amount' => 200,
            'status' => Order::STATUS_PENDING,
        ], $overrides));
    }

    public function test_users_have_is_super_admin_default_false_and_helper_works(): void
    {
        $regular = User::create([
            'name' => 'Regular Customer',
            'email' => 'customer@example.com',
            'password' => bcrypt('secret123'),
        ]);
        $regular->refresh();

        $this->assertFalse((bool) $regular->is_admin);
        $this->assertFalse((bool) $regular->is_super_admin);
        $this->assertFalse($regular->isSuperAdmin());

        $normalAdmin = $this->makeUser(isAdmin: true, isSuperAdmin: false);
        $this->assertFalse($normalAdmin->isSuperAdmin());

        $superAdmin = $this->makeUser(isAdmin: true, isSuperAdmin: true);
        $this->assertTrue($superAdmin->isSuperAdmin());
    }

    public function test_order_transition_to_enforces_forward_only_and_writes_audit_logs(): void
    {
        $user = $this->makeUser();
        $order = $this->makeOrder($user);

        // Same status is a no-op
        $this->assertFalse($order->transitionTo(Order::STATUS_PENDING, OrderStatusLog::SOURCE_SYSTEM));
        $this->assertSame(0, $order->statusLogs()->count());

        // Forward: pending -> confirmed -> packed -> shipped -> delivery_failed -> shipped -> delivered
        $this->assertTrue($order->transitionTo(Order::STATUS_CONFIRMED, OrderStatusLog::SOURCE_CHECKOUT, 'COD auto-confirmed'));
        $this->assertNotNull($order->confirmed_at);

        $this->assertTrue($order->transitionTo(Order::STATUS_PACKED, OrderStatusLog::SOURCE_DELHIVERY_SHIPMENT, null, ['awb' => '123456'], ['awb_number' => '123456']));
        $this->assertSame('123456', $order->awb_number);
        $this->assertNotNull($order->packed_at);

        // Backwards transition (packed -> confirmed) must be rejected
        $this->assertFalse($order->transitionTo(Order::STATUS_CONFIRMED, OrderStatusLog::SOURCE_SYSTEM));
        $this->assertSame(Order::STATUS_PACKED, $order->fresh()->status);

        $this->assertTrue($order->transitionTo(Order::STATUS_SHIPPED, OrderStatusLog::SOURCE_DELHIVERY_WEBHOOK));
        $this->assertNotNull($order->shipped_at);

        // Failed delivery attempt -> re-attempt shipped -> delivered
        $this->assertTrue($order->transitionTo(Order::STATUS_DELIVERY_FAILED, OrderStatusLog::SOURCE_DELHIVERY_WEBHOOK, 'Customer unavailable'));
        $this->assertTrue($order->transitionTo(Order::STATUS_SHIPPED, OrderStatusLog::SOURCE_DELHIVERY_SYNC));
        $this->assertTrue($order->transitionTo(Order::STATUS_DELIVERED, OrderStatusLog::SOURCE_DELHIVERY_WEBHOOK));
        $this->assertNotNull($order->delivered_at);

        // Delivered is terminal
        $this->assertFalse($order->transitionTo(Order::STATUS_RTO, OrderStatusLog::SOURCE_DELHIVERY_WEBHOOK));
        $this->assertFalse($order->transitionTo(Order::STATUS_CANCELLED, OrderStatusLog::SOURCE_SYSTEM));
        $this->assertSame(Order::STATUS_DELIVERED, $order->fresh()->status);

        $this->assertSame(6, $order->statusLogs()->count());
    }

    public function test_force_transition_requires_reason_and_allows_super_admin_override(): void
    {
        $customer = $this->makeUser();
        $superAdmin = $this->makeUser(isAdmin: true, isSuperAdmin: true);
        $order = $this->makeOrder($customer, ['status' => Order::STATUS_DELIVERED]);

        $this->expectException(InvalidArgumentException::class);
        $order->forceTransitionTo(Order::STATUS_RTO, $superAdmin->id, '   ');
    }

    public function test_force_transition_overrides_terminal_state_and_logs_super_admin(): void
    {
        $customer = $this->makeUser();
        $superAdmin = $this->makeUser(isAdmin: true, isSuperAdmin: true);
        $order = $this->makeOrder($customer, ['status' => Order::STATUS_DELIVERED]);

        $changed = $order->forceTransitionTo(
            Order::STATUS_RTO,
            $superAdmin->id,
            'Courier wrongly marked delivered; parcel returned.'
        );

        $this->assertTrue($changed);
        $this->assertSame(Order::STATUS_RTO, $order->fresh()->status);

        $log = $order->statusLogs()->first();
        $this->assertNotNull($log);
        $this->assertSame(OrderStatusLog::SOURCE_SUPER_ADMIN_OVERRIDE, $log->source);
        $this->assertSame($superAdmin->id, $log->user_id);
        $this->assertSame(Order::STATUS_DELIVERED, $log->from_status);
        $this->assertSame(Order::STATUS_RTO, $log->to_status);
        $this->assertSame('Courier wrongly marked delivered; parcel returned.', $log->reason);
    }

    public function test_tracking_scans_are_capped_at_latest_30_and_refund_review_flag_works(): void
    {
        $customer = $this->makeUser();
        $order = $this->makeOrder($customer, [
            'payment_method' => 'razorpay',
            'payment_status' => Order::PAYMENT_STATUS_PAID,
            'status' => Order::STATUS_SHIPPED,
        ]);

        $scans = [];
        for ($i = 1; $i <= 45; $i++) {
            $scans[] = ['scan' => "Scan {$i}", 'time' => "2026-12-11T10:00:{$i}"];
        }

        $order->recordTrackingSnapshot([
            'delhivery_status' => 'In Transit',
            'tracking_scans' => $scans,
            'last_tracked_at' => now(),
        ]);

        $fresh = $order->fresh();
        $this->assertCount(30, $fresh->tracking_scans);
        $this->assertSame('Scan 16', $fresh->tracking_scans[0]['scan']);
        $this->assertSame('Scan 45', $fresh->tracking_scans[29]['scan']);
        $this->assertFalse($fresh->needsRefundReview());

        $fresh->transitionTo(Order::STATUS_RTO, OrderStatusLog::SOURCE_DELHIVERY_WEBHOOK, 'Customer refused');
        $this->assertTrue($fresh->fresh()->needsRefundReview());

        // Once refunded, flag clears
        $fresh->update(['payment_status' => Order::PAYMENT_STATUS_REFUNDED]);
        $this->assertFalse($fresh->fresh()->needsRefundReview());
    }

    public function test_delhivery_settings_page_saves_encrypted_token_and_audit_log(): void
    {
        $admin = $this->makeUser(isAdmin: true, isSuperAdmin: false);
        $this->actingAs($admin, 'admin');

        Livewire::test(DelhiverySettingsPage::class)
            ->set('data.api_token', 'dlv_secret_token_987654321')
            ->set('data.mode', ShippingSetting::MODE_STAGING)
            ->set('data.pickup_location_name', 'VIZORA_SURAT_WH')
            ->set('data.pickup_pin', '395003')
            ->set('data.pickup_phone', '9876543210')
            ->set('data.pickup_address', 'Plot 10, Surat')
            ->set('data.pickup_city', 'Surat')
            ->set('data.pickup_state', 'Gujarat')
            ->set('data.seller_name', 'VIZORA FOODS')
            ->set('data.default_weight_grams', 500)
            ->set('data.webhook_token', 'whsec_test_token_1234567890')
            ->set('data.is_active', true)
            ->call('save')
            ->assertHasNoErrors();

        $setting = ShippingSetting::where('provider', ShippingSetting::PROVIDER_DELHIVERY)->first();
        $this->assertNotNull($setting);
        $this->assertTrue($setting->is_active);
        $this->assertSame('4321', $setting->api_token_last4);
        $this->assertSame('dlv_secret_token_987654321', $setting->api_token_encrypted);

        $rawDbValue = DB::table('shipping_settings')->where('id', $setting->id)->value('api_token_encrypted');
        $this->assertNotSame('dlv_secret_token_987654321', $rawDbValue);
        $this->assertSame(url('/webhooks/delhivery/whsec_test_token_1234567890'), $setting->webhookUrl());
        $this->assertSame(1, ShippingSettingAuditLog::count());
    }
}

