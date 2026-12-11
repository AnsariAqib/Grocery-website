<?php

namespace Tests\Feature;

use App\Filament\Resources\Orders\Pages\ListOrders;
use App\Models\Category;
use App\Models\Order;
use App\Models\OrderStatusLog;
use App\Models\PaymentSetting;
use App\Models\Product;
use App\Models\ShippingSetting;
use App\Models\Subcategory;
use App\Models\User;
use App\Services\RazorpayService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Inertia\Testing\AssertableInertia as Assert;
use Livewire\Livewire;
use Tests\TestCase;

class Phase3OrderHooksTest extends TestCase
{
    use RefreshDatabase;

    private const RZP_KEY = 'rzp_test_1234567890abcd';
    private const RZP_SECRET = 'secret_test_top_confidential_9876';
    private const DLV_TOKEN = 'dlv_test_token_1122334455';

    private function makeUser(bool $isAdmin = false): User
    {
        $user = User::create([
            'name' => 'Phase3 User',
            'email' => 'p3-'.uniqid().'@example.com',
            'password' => bcrypt('password123'),
        ]);
        if ($isAdmin) {
            $user->forceFill(['is_admin' => true])->save();
        }

        return $user->fresh();
    }

    private function seedProduct(int $price = 200): Product
    {
        $category = Category::create([
            'name' => 'Spices',
            'slug' => 'spices-'.uniqid(),
            'is_active' => true,
        ]);

        $subcategory = Subcategory::create([
            'category_id' => $category->id,
            'name' => 'Whole Spices',
            'slug' => 'whole-'.uniqid(),
            'is_active' => true,
        ]);

        return Product::create([
            'subcategory_id' => $subcategory->id,
            'name' => 'Cumin Seeds',
            'slug' => 'cumin-'.uniqid(),
            'price' => (string) $price,
            'old_price' => (string) ($price + 30),
            'pack_size' => '500g',
            'price_on_request' => false,
            'is_active' => true,
        ]);
    }

    private function seedDelhivery(bool $active = true): ShippingSetting
    {
        return ShippingSetting::create([
            'provider' => ShippingSetting::PROVIDER_DELHIVERY,
            'api_token_encrypted' => self::DLV_TOKEN,
            'api_token_last4' => '4455',
            'mode' => ShippingSetting::MODE_STAGING,
            'pickup_location_name' => 'VIZORA_SURAT_WH',
            'pickup_pin' => '395003',
            'pickup_phone' => '9876543210',
            'pickup_address' => 'Plot 10, Surat',
            'pickup_city' => 'Surat',
            'pickup_state' => 'Gujarat',
            'seller_name' => 'VIZORA FOODS',
            'default_weight_grams' => 500,
            'webhook_token' => 'wh_token_1234567890',
            'is_active' => $active,
        ]);
    }

    private function seedRazorpay(): void
    {
        PaymentSetting::create([
            'provider' => PaymentSetting::PROVIDER_RAZORPAY,
            'key_id' => self::RZP_KEY,
            'key_secret_encrypted' => self::RZP_SECRET,
            'key_secret_last4' => substr(self::RZP_SECRET, -4),
            'mode' => PaymentSetting::MODE_TEST,
            'is_active' => true,
        ]);
    }

    private function payload(Product $product, string $payment = 'cod', string $pincode = '395003'): array
    {
        return [
            'name' => 'Aarav Patel',
            'phone' => '9876543210',
            'address' => '21 Ring Road',
            'landmark' => 'Near Tower',
            'city' => 'Surat',
            'state' => 'Gujarat',
            'pincode' => $pincode,
            'payment' => $payment,
            'items' => [['id' => $product->id, 'qty' => 1, 'unit' => '500g']],
        ];
    }

    public function test_allowed_transitions_include_skipped_and_out_of_order_courier_paths(): void
    {
        $this->assertContains(Order::STATUS_DELIVERED, Order::ALLOWED_TRANSITIONS[Order::STATUS_PACKED]);
        $this->assertContains(Order::STATUS_RTO, Order::ALLOWED_TRANSITIONS[Order::STATUS_PACKED]);
        $this->assertContains(Order::STATUS_DELIVERY_FAILED, Order::ALLOWED_TRANSITIONS[Order::STATUS_PACKED]);
        $this->assertContains(Order::STATUS_SHIPPED, Order::ALLOWED_TRANSITIONS[Order::STATUS_CONFIRMED]);

        $user = $this->makeUser();
        $order = Order::create([
            'order_number' => Order::generateOrderNumber(),
            'user_id' => $user->id,
            'customer_name' => 'Skip Test',
            'phone' => '9876543210',
            'address' => '12 Main Rd',
            'landmark' => 'Near Gate',
            'city' => 'Surat',
            'state' => 'Gujarat',
            'pincode' => '395003',
            'payment_method' => 'cod',
            'payment_status' => Order::PAYMENT_STATUS_UNPAID,
            'items' => [],
            'total_amount' => 220,
            'status' => Order::STATUS_PACKED,
        ]);

        $this->assertTrue($order->transitionTo(Order::STATUS_DELIVERED, OrderStatusLog::SOURCE_DELHIVERY_WEBHOOK));
        $this->assertSame(Order::STATUS_DELIVERED, $order->fresh()->status);
    }

    public function test_cod_checkout_auto_confirms_and_creates_delhivery_shipment_after_response(): void
    {
        Cache::flush();
        $user = $this->makeUser();
        $product = $this->seedProduct(200);
        $this->seedDelhivery();

        Http::fake([
            'staging-express.delhivery.com/c/api/pin-codes/json/*' => Http::response([
                'delivery_codes' => [['postal_code' => ['pin' => 395003, 'pre_paid' => 'Y', 'cash' => 'Y']]],
            ], 200),
            'staging-express.delhivery.com/api/cmu/create.json' => Http::response([
                'success' => true,
                'packages' => [['waybill' => 'DLV-COD-001', 'status' => 'Success']],
            ], 200),
        ]);

        $response = $this->actingAs($user)->postJson('/checkout/order', $this->payload($product, 'cod'));

        $response->assertStatus(201)->assertJson([
            'ok' => true,
            'status' => Order::STATUS_CONFIRMED,
        ]);

        $order = Order::where('user_id', $user->id)->firstOrFail();
        $this->assertSame(Order::STATUS_PACKED, $order->status);
        $this->assertSame('DLV-COD-001', $order->awb_number);
        $this->assertNull($order->shipment_error);
        $this->assertSame(2, $order->statusLogs()->count());
    }

    public function test_razorpay_verify_and_duplicate_mark_as_paid_create_only_one_shipment(): void
    {
        Cache::flush();
        $user = $this->makeUser();
        $product = $this->seedProduct(150);
        $this->seedRazorpay();
        $this->seedDelhivery();

        Http::fake([
            'staging-express.delhivery.com/c/api/pin-codes/json/*' => Http::response([
                'delivery_codes' => [['postal_code' => ['pin' => 395003, 'pre_paid' => 'Y', 'cash' => 'Y']]],
            ], 200),
            'https://api.razorpay.com/v1/orders' => Http::response([
                'id' => 'order_RzpHook01',
                'amount' => 17000,
                'currency' => 'INR',
            ], 200),
            'https://api.razorpay.com/v1/orders/order_RzpHook01/payments' => Http::response([
                'items' => [['id' => 'pay_RzpHook01', 'status' => 'captured']],
            ], 200),
            'staging-express.delhivery.com/api/cmu/create.json' => Http::response([
                'success' => true,
                'packages' => [['waybill' => 'DLV-RZP-001', 'status' => 'Success']],
            ], 200),
        ]);

        $this->actingAs($user)
            ->postJson('/checkout/order', $this->payload($product, 'razorpay'))
            ->assertStatus(201);

        $sig = hash_hmac('sha256', 'order_RzpHook01|pay_RzpHook01', self::RZP_SECRET);

        // First verify
        $this->actingAs($user)->postJson('/checkout/payment/verify', [
            'razorpay_order_id' => 'order_RzpHook01',
            'razorpay_payment_id' => 'pay_RzpHook01',
            'razorpay_signature' => $sig,
        ])->assertStatus(200);

        // Second verify + RazorpayService::syncPaymentStatus must NOT duplicate Delhivery shipment
        $this->actingAs($user)->postJson('/checkout/payment/verify', [
            'razorpay_order_id' => 'order_RzpHook01',
            'razorpay_payment_id' => 'pay_RzpHook01',
            'razorpay_signature' => $sig,
        ])->assertStatus(200);

        $order = Order::where('user_id', $user->id)->firstOrFail();
        app(RazorpayService::class)->syncPaymentStatus($order->latestPayment);

        $this->assertSame(Order::STATUS_PACKED, $order->fresh()->status);
        $this->assertSame('DLV-RZP-001', $order->fresh()->awb_number);

        $createCalls = collect(Http::recorded())->filter(
            fn ($pair) => str_contains($pair[0]->url(), '/api/cmu/create.json')
        );
        $this->assertCount(1, $createCalls);
    }

    public function test_shipment_api_failure_keeps_cod_checkout_successful_and_order_confirmed(): void
    {
        Cache::flush();
        $user = $this->makeUser();
        $product = $this->seedProduct(200);
        $this->seedDelhivery();

        Http::fake([
            'staging-express.delhivery.com/c/api/pin-codes/json/*' => Http::response([
                'delivery_codes' => [['postal_code' => ['pin' => 395003, 'pre_paid' => 'Y', 'cash' => 'Y']]],
            ], 200),
            'staging-express.delhivery.com/api/cmu/create.json' => Http::response([
                'success' => false,
                'rmk' => 'Service temporarily unavailable',
            ], 500),
        ]);

        $this->actingAs($user)
            ->postJson('/checkout/order', $this->payload($product, 'cod'))
            ->assertStatus(201)
            ->assertJson(['ok' => true, 'status' => Order::STATUS_CONFIRMED]);

        $order = Order::where('user_id', $user->id)->firstOrFail();
        $this->assertSame(Order::STATUS_CONFIRMED, $order->status);
        $this->assertNull($order->awb_number);
        $this->assertNotNull($order->shipment_error);
    }

    public function test_unserviceable_pincode_blocks_order_creation(): void
    {
        Cache::flush();
        $user = $this->makeUser();
        $product = $this->seedProduct(200);
        $this->seedDelhivery();

        Http::fake([
            'staging-express.delhivery.com/c/api/pin-codes/json/*' => Http::response([
                'delivery_codes' => [],
            ], 200),
        ]);

        $response = $this->actingAs($user)
            ->postJson('/checkout/order', $this->payload($product, 'cod', '999999'));

        $response->assertStatus(422)
            ->assertJsonValidationErrors(['pincode']);

        $this->assertSame(0, Order::count());
    }

    public function test_customer_cancel_with_awb_handles_delhivery_accept_and_reject(): void
    {
        $user = $this->makeUser();
        $this->seedDelhivery();

        // 1. Accepted cancel on packed prepaid order -> cancelled + needs_refund_review=true
        $prepaidOrder = Order::create([
            'order_number' => Order::generateOrderNumber(),
            'user_id' => $user->id,
            'customer_name' => 'Aarav',
            'phone' => '9876543210',
            'address' => '12 Ring Road',
            'landmark' => 'Near Mall',
            'city' => 'Surat',
            'state' => 'Gujarat',
            'pincode' => '395003',
            'payment_method' => 'razorpay',
            'payment_status' => Order::PAYMENT_STATUS_PAID,
            'items' => [['id' => 1, 'name' => 'Spices', 'unit' => '500g', 'qty' => 1, 'price' => 200]],
            'total_amount' => 220,
            'status' => Order::STATUS_PACKED,
            'awb_number' => 'AWB-CANCEL-OK',
        ]);

        Http::fake([
            'staging-express.delhivery.com/api/p/edit' => Http::response(['status' => true], 200),
        ]);

        $this->actingAs($user)
            ->postJson("/account/orders/{$prepaidOrder->id}/cancel")
            ->assertStatus(200)
            ->assertJson([
                'ok' => true,
                'order' => [
                    'status' => Order::STATUS_CANCELLED,
                    'refund_message' => 'Refund will be processed by our team.',
                ],
            ]);

        $this->assertSame(Order::STATUS_CANCELLED, $prepaidOrder->fresh()->status);

        // 2. Rejected cancel from Delhivery -> order stays packed with friendly message
        Http::swap(new \Illuminate\Http\Client\Factory());
        $packedOrder2 = Order::create([
            'order_number' => Order::generateOrderNumber(),
            'user_id' => $user->id,
            'customer_name' => 'Aarav',
            'phone' => '9876543210',
            'address' => '12 Ring Road',
            'landmark' => 'Near Mall',
            'city' => 'Surat',
            'state' => 'Gujarat',
            'pincode' => '395003',
            'payment_method' => 'cod',
            'payment_status' => Order::PAYMENT_STATUS_UNPAID,
            'items' => [],
            'total_amount' => 220,
            'status' => Order::STATUS_PACKED,
            'awb_number' => 'AWB-CANCEL-FAIL',
        ]);

        Http::fake([
            'staging-express.delhivery.com/api/p/edit' => Http::response([
                'status' => false,
                'error' => 'Cannot cancel picked up shipment',
            ], 400),
        ]);

        $this->actingAs($user)
            ->postJson("/account/orders/{$packedOrder2->id}/cancel")
            ->assertStatus(422)
            ->assertJson([
                'ok' => false,
                'message' => 'Order ab dispatch ho chuka hai, cancel nahi ho sakta.',
            ]);

        $this->assertSame(Order::STATUS_PACKED, $packedOrder2->fresh()->status);
    }

    public function test_account_page_shows_trashed_orders_runs_lazy_sync_and_hides_admin_notes(): void
    {
        $user = $this->makeUser();
        $this->seedDelhivery();

        $packed = Order::create([
            'order_number' => 'VZ-900001',
            'user_id' => $user->id,
            'customer_name' => 'Aarav',
            'phone' => '9876543210',
            'address' => '12 Ring Road',
            'landmark' => 'Near Mall',
            'city' => 'Surat',
            'state' => 'Gujarat',
            'pincode' => '395003',
            'payment_method' => 'cod',
            'payment_status' => Order::PAYMENT_STATUS_UNPAID,
            'items' => [['id' => 1, 'name' => 'Cumin', 'unit' => '500g', 'qty' => 1, 'price' => 200]],
            'total_amount' => 220,
            'status' => Order::STATUS_PACKED,
            'awb_number' => 'AWB-ACC-1',
            'admin_notes' => 'SECRET STAFF NOTE',
            'last_tracked_at' => now()->subMinutes(15),
        ]);
        $packed->forceFill(['created_at' => now()->subHour()])->saveQuietly();

        $archived = Order::create([
            'order_number' => 'VZ-900002',
            'user_id' => $user->id,
            'customer_name' => 'Aarav',
            'phone' => '9876543210',
            'address' => '12 Ring Road',
            'landmark' => 'Near Mall',
            'city' => 'Surat',
            'state' => 'Gujarat',
            'pincode' => '395003',
            'payment_method' => 'cod',
            'payment_status' => Order::PAYMENT_STATUS_UNPAID,
            'items' => [],
            'total_amount' => 150,
            'status' => Order::STATUS_CANCELLED,
            'status_reason' => 'Stock unavailable',
            'admin_notes' => 'INTERNAL ONLY',
        ]);
        $archived->delete();

        Http::fake([
            'staging-express.delhivery.com/api/v1/packages/json/*' => Http::response([
                'ShipmentData' => [[
                    'Shipment' => [
                        'AWB' => 'AWB-ACC-1',
                        'Status' => ['Status' => 'In Transit', 'StatusType' => 'UD', 'StatusLocation' => 'Bharuch Hub'],
                    ],
                ]],
            ], 200),
        ]);

        $response = $this->actingAs($user)->get('/account');

        $response->assertStatus(200)
            ->assertInertia(fn (Assert $page) => $page
                ->component('Account')
                ->has('orders', 2)
                ->where('orders.0.order_number', 'VZ-900002')
                ->where('orders.0.is_archived', true)
                ->missing('orders.0.admin_notes')
                ->where('orders.1.order_number', 'VZ-900001')
                ->where('orders.1.status', Order::STATUS_SHIPPED)
                ->where('orders.1.delhivery_location', 'Bharuch Hub')
                ->missing('orders.1.admin_notes')
            );

        $this->assertSame(Order::STATUS_SHIPPED, $packed->fresh()->status);
    }

    public function test_admin_cancel_and_restore_use_transition_to_and_preserve_terminal_status(): void
    {
        $admin = $this->makeUser(isAdmin: true);
        $customer = $this->makeUser();
        $this->seedDelhivery();

        $order = Order::create([
            'order_number' => 'VZ-900010',
            'user_id' => $customer->id,
            'customer_name' => 'Aarav',
            'phone' => '9876543210',
            'address' => '12 Ring Road',
            'landmark' => 'Near Mall',
            'city' => 'Surat',
            'state' => 'Gujarat',
            'pincode' => '395003',
            'payment_method' => 'cod',
            'payment_status' => Order::PAYMENT_STATUS_UNPAID,
            'items' => [],
            'total_amount' => 220,
            'status' => Order::STATUS_PACKED,
            'awb_number' => 'AWB-ADM-1',
        ]);

        Http::fake([
            'staging-express.delhivery.com/api/p/edit' => Http::response(['status' => true], 200),
        ]);

        $this->actingAs($admin, 'admin');

        Livewire::test(ListOrders::class)
            ->call('openDeleteModal', $order->id)
            ->set('deleteReason', 'Duplicate customer booking')
            ->call('confirmDelete')
            ->assertHasNoErrors();

        $trashed = Order::withTrashed()->findOrFail($order->id);
        $this->assertTrue($trashed->trashed());
        $this->assertSame(Order::STATUS_CANCELLED, $trashed->status);
        $this->assertSame(1, $trashed->statusLogs()->count());

        // Restore un-archives without forcing status back to pending
        Livewire::test(ListOrders::class)->call('restoreOrder', $order->id);
        $restored = Order::findOrFail($order->id);
        $this->assertFalse($restored->trashed());
        $this->assertSame(Order::STATUS_CANCELLED, $restored->status);
    }
}
