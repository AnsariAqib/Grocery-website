<?php

namespace Tests\Feature;

use App\Filament\Pages\DelhiverySettingsPage;
use App\Filament\Resources\Orders\OrderResource;
use App\Filament\Resources\Orders\Pages\EditOrder;
use App\Filament\Resources\Orders\Pages\ListOrders;
use App\Models\Order;
use App\Models\OrderStatusLog;
use App\Models\ShippingSetting;
use App\Models\ShippingSettingAuditLog;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Livewire\Livewire;
use Tests\TestCase;

class Phase5AdminOverhaulTest extends TestCase
{
    use RefreshDatabase;

    private function makeUser(bool $isAdmin = false, bool $isSuperAdmin = false): User
    {
        $user = User::create([
            'name' => $isSuperAdmin ? 'Super Admin' : ($isAdmin ? 'Normal Admin' : 'Customer'),
            'email' => 'p5-'.uniqid().'@example.com',
            'password' => bcrypt('password123'),
        ]);
        $user->forceFill([
            'is_admin' => $isAdmin,
            'is_super_admin' => $isSuperAdmin,
        ])->save();

        return $user->fresh();
    }

    private function seedDelhivery(): ShippingSetting
    {
        return ShippingSetting::create([
            'provider' => ShippingSetting::PROVIDER_DELHIVERY,
            'api_token_encrypted' => 'dlv_test_token_phase5',
            'api_token_last4' => 'ase5',
            'mode' => ShippingSetting::MODE_STAGING,
            'pickup_location_name' => 'VIZORA_SURAT_WH',
            'pickup_pin' => '395003',
            'pickup_phone' => '9876543210',
            'webhook_token' => 'wh_initial_token_1234567890',
            'is_active' => true,
        ]);
    }

    private function makeOrder(User $customer, array $overrides = []): Order
    {
        return Order::create(array_merge([
            'order_number' => Order::generateOrderNumber(),
            'user_id' => $customer->id,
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
            'subtotal' => 180,
            'delivery_fee' => 20,
            'total_amount' => 200,
            'status' => Order::STATUS_CONFIRMED,
        ], $overrides));
    }

    public function test_normal_admin_cannot_perform_super_admin_override_on_server(): void
    {
        $normalAdmin = $this->makeUser(isAdmin: true, isSuperAdmin: false);
        $customer = $this->makeUser();
        $order = $this->makeOrder($customer, ['status' => Order::STATUS_PACKED]);

        $this->actingAs($normalAdmin, 'admin');

        // UI must not show Override button to normal admin
        Livewire::test(ListOrders::class)
            ->assertDontSee('Override')
            ->call('openOverrideModal', $order->id)
            ->assertForbidden();

        Livewire::test(ListOrders::class)
            ->set('selectedOrderId', $order->id)
            ->set('overrideStatus', Order::STATUS_DELIVERED)
            ->set('overrideReason', 'Trying unauthorized override')
            ->call('saveOverride')
            ->assertForbidden();

        $this->assertSame(Order::STATUS_PACKED, $order->fresh()->status);
    }

    public function test_super_admin_override_validates_reason_logs_audit_and_handles_reopen_and_cod_paid(): void
    {
        $superAdmin = $this->makeUser(isAdmin: true, isSuperAdmin: true);
        $customer = $this->makeUser();

        $cancelled = $this->makeOrder($customer, [
            'status' => Order::STATUS_CANCELLED,
            'awb_number' => 'AWB-OLD-CANCELLED',
            'shipment_error' => 'Old error',
            'delhivery_status' => 'Cancelled',
            'cancelled_at' => now(),
        ]);
        $cancelled->delete();

        $this->actingAs($superAdmin, 'admin');

        // Reason < 5 chars fails validation
        Livewire::test(ListOrders::class)
            ->call('openOverrideModal', $cancelled->id)
            ->set('overrideStatus', Order::STATUS_CONFIRMED)
            ->set('overrideReason', 'bad')
            ->call('saveOverride')
            ->assertHasErrors(['overrideReason']);

        // Valid reopen resets stale AWB & shipment_error, restores archive, writes super_admin_override log
        Livewire::test(ListOrders::class)
            ->call('openOverrideModal', $cancelled->id)
            ->set('overrideStatus', Order::STATUS_CONFIRMED)
            ->set('overrideReason', 'Customer requested dispatch reactivation')
            ->call('saveOverride')
            ->assertHasNoErrors();

        $reopened = Order::findOrFail($cancelled->id);
        $this->assertFalse($reopened->trashed());
        $this->assertSame(Order::STATUS_CONFIRMED, $reopened->status);
        $this->assertNull($reopened->awb_number);
        $this->assertNull($reopened->shipment_error);
        $this->assertNull($reopened->cancelled_at);

        $log = $reopened->statusLogs()->first();
        $this->assertNotNull($log);
        $this->assertSame(OrderStatusLog::SOURCE_SUPER_ADMIN_OVERRIDE, $log->source);
        $this->assertSame($superAdmin->id, $log->user_id);
        $this->assertSame('AWB-OLD-CANCELLED', $log->meta['previous_awb'] ?? null);

        // Overriding a COD order to delivered consistently marks payment_status = paid
        $codOrder = $this->makeOrder($customer, [
            'payment_method' => 'cod',
            'payment_status' => Order::PAYMENT_STATUS_UNPAID,
            'status' => Order::STATUS_SHIPPED,
        ]);

        Livewire::test(EditOrder::class, ['record' => $codOrder->getRouteKey()])
            ->callAction('superAdminOverride', data: [
                'to_status' => Order::STATUS_DELIVERED,
                'reason' => 'Confirmed delivery with customer via phone',
            ])
            ->assertHasNoErrors();

        $freshCod = $codOrder->fresh();
        $this->assertSame(Order::STATUS_DELIVERED, $freshCod->status);
        $this->assertSame(Order::PAYMENT_STATUS_PAID, $freshCod->payment_status);
    }

    public function test_retry_shipment_creates_once_and_prevents_duplicates(): void
    {
        $this->seedDelhivery();
        $admin = $this->makeUser(isAdmin: true);
        $customer = $this->makeUser();

        $failedOrder = $this->makeOrder($customer, [
            'status' => Order::STATUS_CONFIRMED,
            'awb_number' => null,
            'shipment_error' => 'Temporary 503 error',
        ]);

        Http::fake([
            'staging-express.delhivery.com/api/cmu/create.json' => Http::response([
                'success' => true,
                'packages' => [['waybill' => 'AWB-RETRY-101', 'status' => 'Success']],
            ], 200),
        ]);

        $this->actingAs($admin, 'admin');

        $component = Livewire::test(ListOrders::class)
            ->call('retryShipment', $failedOrder->id);

        $this->assertSame(Order::STATUS_PACKED, $failedOrder->fresh()->status);
        $this->assertSame('AWB-RETRY-101', $failedOrder->fresh()->awb_number);
        $this->assertNull($failedOrder->fresh()->shipment_error);

        // Second retry call must NOT make a second Delhivery create request
        $component->call('retryShipment', $failedOrder->id);
        $createCalls = collect(Http::recorded())->filter(
            fn ($pair) => str_contains($pair[0]->url(), '/api/cmu/create.json')
        );
        $this->assertCount(1, $createCalls);
    }

    public function test_shipment_failed_tab_sidebar_badge_awb_search_and_refund_pending(): void
    {
        $admin = $this->makeUser(isAdmin: true);
        $customer = $this->makeUser();

        $failed1 = $this->makeOrder($customer, [
            'order_number' => 'VZ-FAIL-01',
            'status' => Order::STATUS_CONFIRMED,
            'awb_number' => null,
            'shipment_error' => 'Pincode issue',
        ]);
        $confirmedNoError = $this->makeOrder($customer, [
            'order_number' => 'VZ-CONF-02',
            'status' => Order::STATUS_CONFIRMED,
            'awb_number' => null,
            'shipment_error' => null,
        ]);
        $rtoPaid = $this->makeOrder($customer, [
            'order_number' => 'VZ-RTO-03',
            'payment_method' => 'razorpay',
            'payment_status' => Order::PAYMENT_STATUS_PAID,
            'status' => Order::STATUS_RTO,
            'awb_number' => 'AWB-SEARCH-999',
        ]);
        $deliveryFailed = $this->makeOrder($customer, [
            'order_number' => 'VZ-DF-04',
            'status' => Order::STATUS_DELIVERY_FAILED,
            'awb_number' => 'AWB-DF-444',
        ]);

        $this->assertSame('1', OrderResource::getNavigationBadge());

        $this->actingAs($admin, 'admin');

        $list = Livewire::test(ListOrders::class)
            ->assertSee('Refund Pending');

        $counts = $list->get('counts');
        $this->assertSame(1, $counts['shipment_failed']);
        $this->assertSame(1, $counts['rto']);
        $this->assertSame(1, $counts['delivery_failed']);

        // Search by AWB
        $list->set('searchInput', 'AWB-SEARCH-999')
            ->call('applySearch')
            ->assertSee('VZ-RTO-03')
            ->assertDontSee('VZ-FAIL-01');

        // Shipment Failed tab shows only confirmed + no AWB + shipment_error
        $list->call('clearSearch')
            ->call('setTab', 'shipment_failed')
            ->assertSee('VZ-FAIL-01')
            ->assertDontSee('VZ-CONF-02');

        // Once refunded, Refund Pending flag disappears
        $rtoPaid->update(['payment_status' => Order::PAYMENT_STATUS_REFUNDED]);
        Livewire::test(ListOrders::class)->assertDontSee('Refund Pending');
    }

    public function test_normal_edit_order_save_cannot_modify_status_and_timeline_renders(): void
    {
        $admin = $this->makeUser(isAdmin: true, isSuperAdmin: false);
        $customer = $this->makeUser();

        $order = $this->makeOrder($customer, [
            'status' => Order::STATUS_PACKED,
            'awb_number' => 'AWB-LOCKED-1',
        ]);
        $order->transitionTo(Order::STATUS_SHIPPED, OrderStatusLog::SOURCE_DELHIVERY_WEBHOOK, 'Dispatched from hub', ['location' => 'Surat Hub']);

        $this->actingAs($admin, 'admin');

        // Attempting to tamper data.status during normal EditOrder save must NOT change status
        Livewire::test(EditOrder::class, ['record' => $order->getRouteKey()])
            ->assertSee('Order Status Timeline')
            ->assertSee('Surat Hub')
            ->set('data.status', Order::STATUS_DELIVERED)
            ->set('data.admin_notes', 'Staff verified address')
            ->call('save')
            ->assertHasNoErrors();

        $fresh = $order->fresh();
        $this->assertSame(Order::STATUS_SHIPPED, $fresh->status);
        $this->assertSame('Staff verified address', $fresh->admin_notes);
    }

    public function test_download_label_and_webhook_token_regeneration_audit_log(): void
    {
        $this->seedDelhivery();
        $admin = $this->makeUser(isAdmin: true);
        $customer = $this->makeUser();

        $order = $this->makeOrder($customer, [
            'status' => Order::STATUS_PACKED,
            'awb_number' => 'AWB-LBL-123',
        ]);

        Http::fake([
            'staging-express.delhivery.com/api/p/packing_slip*' => Http::response([
                'packages' => [['wbn' => 'AWB-LBL-123', 'sort_code' => 'ST/SUR']],
            ], 200),
        ]);

        $this->actingAs($admin, 'admin');

        Livewire::test(ListOrders::class)
            ->call('downloadLabel', $order->id)
            ->assertFileDownloaded("label-{$order->order_number}.pdf");

        // Regenerate webhook token updates DB and writes audit log
        Livewire::test(DelhiverySettingsPage::class)
            ->call('regenerateWebhookToken')
            ->assertOk();

        $updated = ShippingSetting::where('provider', ShippingSetting::PROVIDER_DELHIVERY)->firstOrFail();
        $this->assertNotSame('wh_initial_token_1234567890', $updated->webhook_token);
        $this->assertSame(1, ShippingSettingAuditLog::where('action', 'webhook_token_regenerated')->count());
    }
}

