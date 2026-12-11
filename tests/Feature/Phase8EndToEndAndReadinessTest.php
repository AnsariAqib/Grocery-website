<?php

namespace Tests\Feature;

use App\Filament\Resources\Orders\Pages\ListOrders;
use App\Mail\OrderStatusMail;
use App\Models\Category;
use App\Models\Order;
use App\Models\Product;
use App\Models\ShippingSetting;
use App\Models\Subcategory;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Mail;
use Inertia\Testing\AssertableInertia as Assert;
use Livewire\Livewire;
use Tests\TestCase;

class Phase8EndToEndAndReadinessTest extends TestCase
{
    use RefreshDatabase;

    private const WEBHOOK_TOKEN = 'wh_phase8_e2e_token_998877';

    private function makeUser(bool $isAdmin = false, bool $isSuperAdmin = false, string $email = ''): User
    {
        $user = User::create([
            'name' => 'E2E User',
            'email' => $email !== '' ? $email : 'e2e-'.uniqid().'@example.com',
            'password' => bcrypt('password123'),
        ]);
        $user->forceFill([
            'is_admin' => $isAdmin,
            'is_super_admin' => $isSuperAdmin,
        ])->save();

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
            'name' => 'Masala',
            'slug' => 'masala-'.uniqid(),
            'is_active' => true,
        ]);

        return Product::create([
            'subcategory_id' => $subcategory->id,
            'name' => 'Garam Masala',
            'slug' => 'garam-masala-'.uniqid(),
            'price' => (string) $price,
            'old_price' => (string) ($price + 40),
            'pack_size' => '500g',
            'price_on_request' => false,
            'is_active' => true,
        ]);
    }

    private function seedDelhivery(): void
    {
        ShippingSetting::create([
            'provider' => ShippingSetting::PROVIDER_DELHIVERY,
            'api_token_encrypted' => 'dlv_e2e_secret_token_xyz',
            'api_token_last4' => '_xyz',
            'mode' => ShippingSetting::MODE_STAGING,
            'pickup_location_name' => 'VIZORA_SURAT_WH',
            'pickup_pin' => '395003',
            'pickup_phone' => '9876543210',
            'webhook_token' => self::WEBHOOK_TOKEN,
            'is_active' => true,
        ]);
    }

    public function test_full_cod_lifecycle_end_to_end_to_delivered(): void
    {
        Cache::flush();
        Mail::fake();
        $this->seedDelhivery();
        $user = $this->makeUser(email: 'cod-e2e@example.com');
        $product = $this->seedProduct(250);

        Http::fake([
            'staging-express.delhivery.com/c/api/pin-codes/json/*' => Http::response([
                'delivery_codes' => [['postal_code' => ['pin' => 395003, 'pre_paid' => 'Y', 'cash' => 'Y']]],
            ], 200),
            'staging-express.delhivery.com/api/cmu/create.json' => Http::response([
                'success' => true,
                'packages' => [['waybill' => 'AWB-E2E-001', 'status' => 'Success']],
            ], 200),
        ]);

        // 1. Place COD order -> confirmed -> packed
        $this->actingAs($user)->postJson('/checkout/order', [
            'name' => 'E2E User',
            'phone' => '9876543210',
            'address' => '100 Main Road',
            'landmark' => 'Near Garden',
            'city' => 'Surat',
            'state' => 'Gujarat',
            'pincode' => '395003',
            'payment' => 'cod',
            'items' => [['id' => $product->id, 'qty' => 1, 'unit' => '500g']],
        ])->assertStatus(201);

        $order = Order::where('user_id', $user->id)->firstOrFail();
        $this->assertSame(Order::STATUS_PACKED, $order->status);
        $this->assertSame('AWB-E2E-001', $order->awb_number);

        // 2. Webhook: Out for Delivery -> shipped
        $this->postJson('/webhooks/delhivery/'.self::WEBHOOK_TOKEN, [
            'Shipment' => [
                'AWB' => 'AWB-E2E-001',
                'Status' => ['Status' => 'Out for Delivery', 'StatusType' => 'OFD', 'StatusLocation' => 'Surat DC'],
            ],
        ])->assertStatus(200);

        // 3. Webhook: Delivered -> delivered + COD payment_status = paid
        $this->postJson('/webhooks/delhivery/'.self::WEBHOOK_TOKEN, [
            'Shipment' => [
                'AWB' => 'AWB-E2E-001',
                'Status' => ['Status' => 'Delivered', 'StatusType' => 'DL', 'StatusLocation' => 'Surat'],
            ],
        ])->assertStatus(200);

        $fresh = $order->fresh();
        $this->assertSame(Order::STATUS_DELIVERED, $fresh->status);
        $this->assertSame(Order::PAYMENT_STATUS_PAID, $fresh->payment_status);
        $this->assertNotNull($fresh->delivered_at);
        $this->assertSame(4, $fresh->statusLogs()->count());
        Mail::assertSentCount(4);
    }

    public function test_out_of_order_webhook_packed_to_delivered_and_refund_note_rules(): void
    {
        Mail::fake();
        $this->seedDelhivery();
        $user = $this->makeUser(email: 'ooo@example.com');

        // 1. Packed -> directly Delivered (skipped shipped)
        $skipped = Order::create([
            'order_number' => 'VZ-OOO-01',
            'user_id' => $user->id,
            'customer_name' => 'E2E User',
            'phone' => '9876543210',
            'address' => '100 Road',
            'landmark' => 'Near Mall',
            'city' => 'Surat',
            'state' => 'Gujarat',
            'pincode' => '395003',
            'payment_method' => 'cod',
            'payment_status' => Order::PAYMENT_STATUS_UNPAID,
            'items' => [],
            'total_amount' => 270,
            'status' => Order::STATUS_PACKED,
            'awb_number' => 'AWB-OOO-1',
            'confirmed_at' => now()->subHours(4),
            'packed_at' => now()->subHours(3),
        ]);

        $this->postJson('/webhooks/delhivery/'.self::WEBHOOK_TOKEN, [
            'Shipment' => [
                'AWB' => 'AWB-OOO-1',
                'Status' => ['Status' => 'Delivered', 'StatusType' => 'DL'],
            ],
        ])->assertStatus(200);

        $this->assertSame(Order::STATUS_DELIVERED, $skipped->fresh()->status);

        // 2. Refund note rules: Paid RTO -> note shown; Refunded RTO -> note removed; COD RTO -> no note
        $paidRto = Order::create([
            'order_number' => 'VZ-RTO-PAID',
            'user_id' => $user->id,
            'customer_name' => 'E2E User',
            'phone' => '9876543210',
            'address' => '100 Road',
            'landmark' => 'Near Mall',
            'city' => 'Surat',
            'state' => 'Gujarat',
            'pincode' => '395003',
            'payment_method' => 'razorpay',
            'payment_status' => Order::PAYMENT_STATUS_PAID,
            'items' => [],
            'total_amount' => 300,
            'status' => Order::STATUS_RTO,
        ]);

        $refundedRto = Order::create([
            'order_number' => 'VZ-RTO-REF',
            'user_id' => $user->id,
            'customer_name' => 'E2E User',
            'phone' => '9876543210',
            'address' => '100 Road',
            'landmark' => 'Near Mall',
            'city' => 'Surat',
            'state' => 'Gujarat',
            'pincode' => '395003',
            'payment_method' => 'razorpay',
            'payment_status' => Order::PAYMENT_STATUS_REFUNDED,
            'items' => [],
            'total_amount' => 300,
            'status' => Order::STATUS_RTO,
        ]);

        $codRto = Order::create([
            'order_number' => 'VZ-RTO-COD',
            'user_id' => $user->id,
            'customer_name' => 'E2E User',
            'phone' => '9876543210',
            'address' => '100 Road',
            'landmark' => 'Near Mall',
            'city' => 'Surat',
            'state' => 'Gujarat',
            'pincode' => '395003',
            'payment_method' => 'cod',
            'payment_status' => Order::PAYMENT_STATUS_UNPAID,
            'items' => [],
            'total_amount' => 300,
            'status' => Order::STATUS_RTO,
        ]);

        $this->actingAs($user)->get('/account')
            ->assertStatus(200)
            ->assertInertia(function (Assert $page): void {
                $orders = collect($page->toArray()['props']['orders'])->keyBy('order_number');
                $this->assertSame('Refund will be processed by our team.', $orders['VZ-RTO-PAID']['refund_message']);
                $this->assertNull($orders['VZ-RTO-REF']['refund_message']);
                $this->assertNull($orders['VZ-RTO-COD']['refund_message']);
                $this->assertSame(Order::STATUS_DELIVERED, $orders['VZ-OOO-01']['status']);
                $this->assertNotNull($orders['VZ-OOO-01']['delivered_at']);
            });
    }

    public function test_super_admin_reopen_then_retry_shipment_creates_fresh_awb(): void
    {
        $this->seedDelhivery();
        $superAdmin = $this->makeUser(isAdmin: true, isSuperAdmin: true);
        $customer = $this->makeUser(email: 'reopen@example.com');

        $cancelled = Order::create([
            'order_number' => 'VZ-REOPEN-1',
            'user_id' => $customer->id,
            'customer_name' => 'E2E User',
            'phone' => '9876543210',
            'address' => '100 Road',
            'landmark' => 'Near Mall',
            'city' => 'Surat',
            'state' => 'Gujarat',
            'pincode' => '395003',
            'payment_method' => 'cod',
            'payment_status' => Order::PAYMENT_STATUS_UNPAID,
            'items' => [['id' => 1, 'name' => 'Masala', 'unit' => '500g', 'qty' => 1, 'price' => 200]],
            'total_amount' => 220,
            'status' => Order::STATUS_CANCELLED,
            'awb_number' => 'AWB-OLD-DEAD',
            'cancelled_at' => now(),
        ]);
        $cancelled->delete();

        $this->actingAs($superAdmin, 'admin');

        Http::fake([
            'staging-express.delhivery.com/api/cmu/create.json' => Http::response([
                'success' => true,
                'packages' => [['waybill' => 'AWB-NEW-ALIVE', 'status' => 'Success']],
            ], 200),
            'staging-express.delhivery.com/api/v1/packages/json/*' => Http::response([
                'ShipmentData' => [],
            ], 200),
        ]);

        Livewire::test(ListOrders::class)
            ->call('openOverrideModal', $cancelled->id)
            ->set('overrideStatus', Order::STATUS_CONFIRMED)
            ->set('overrideReason', 'Reopened per customer request')
            ->call('saveOverride')
            ->call('retryShipment', $cancelled->id);

        $fresh = Order::findOrFail($cancelled->id);
        $this->assertSame(Order::STATUS_PACKED, $fresh->status);
        $this->assertSame('AWB-NEW-ALIVE', $fresh->awb_number);
    }

    public function test_missing_user_email_keeps_order_flow_safe(): void
    {
        Mail::fake();
        $user = $this->makeUser(email: 'temp@example.com');
        DB::table('users')->where('id', $user->id)->update(['email' => '']);
        $user->refresh();

        $order = Order::create([
            'order_number' => 'VZ-NOEMAIL-1',
            'user_id' => $user->id,
            'customer_name' => 'No Email User',
            'phone' => '9876543210',
            'address' => '100 Road',
            'landmark' => 'Near Mall',
            'city' => 'Surat',
            'state' => 'Gujarat',
            'pincode' => '395003',
            'payment_method' => 'cod',
            'payment_status' => Order::PAYMENT_STATUS_UNPAID,
            'items' => [],
            'total_amount' => 200,
            'status' => Order::STATUS_PENDING,
        ]);

        $this->assertTrue($order->transitionTo(Order::STATUS_CONFIRMED, 'system'));
        app()->terminate();

        $this->assertSame(Order::STATUS_CONFIRMED, $order->fresh()->status);
        Mail::assertNothingSent();
    }

    public function test_account_and_admin_handle_25_orders_cap_and_5s_timeout_without_crashing(): void
    {
        $this->seedDelhivery();
        $admin = $this->makeUser(isAdmin: true);
        $user = $this->makeUser(email: 'perf@example.com');

        for ($i = 1; $i <= 25; $i++) {
            Order::create([
                'order_number' => sprintf('VZ-PERF-%02d', $i),
                'user_id' => $user->id,
                'customer_name' => 'Perf User',
                'phone' => '9876543210',
                'address' => '100 Road',
                'landmark' => 'Near Mall',
                'city' => 'Surat',
                'state' => 'Gujarat',
                'pincode' => '395003',
                'payment_method' => 'cod',
                'payment_status' => Order::PAYMENT_STATUS_UNPAID,
                'items' => [],
                'total_amount' => 200,
                'status' => Order::STATUS_PACKED,
                'awb_number' => sprintf('AWB-PERF-%02d', $i),
                'last_tracked_at' => now()->subMinutes(20),
            ]);
        }

        $attempts = 0;
        Http::fake(function () use (&$attempts) {
            $attempts++;
            throw new ConnectionException('cURL error 28: Operation timed out after 5000 milliseconds');
        });

        // /account must return 200 and cap lazy sync at 20 orders
        $this->actingAs($user)->get('/account')->assertStatus(200);
        $this->assertSame(20, $attempts);

        // /admin/orders must return 200 even under timeout
        $this->actingAs($admin, 'admin');
        Livewire::test(ListOrders::class)->assertOk();
    }
}

