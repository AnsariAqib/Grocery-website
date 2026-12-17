<?php

namespace Tests\Feature;

use App\Mail\OrderStatusMail;
use App\Models\Category;
use App\Models\Coupon;
use App\Models\CouponUsage;
use App\Models\EmailOtp;
use App\Models\Order;
use App\Models\Payment;
use App\Models\PaymentSetting;
use App\Models\Product;
use App\Models\ShippingSetting;
use App\Models\Subcategory;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Mail;
use Tests\TestCase;

class GuestCheckoutTest extends TestCase
{
    use RefreshDatabase;

    private const TEST_KEY_ID = 'rzp_test_guest_123456';
    private const TEST_SECRET = 'secret_guest_top_confidential_9876';

    private function seedProduct(int $price = 150): Product
    {
        $category = Category::create([
            'name' => 'Spices',
            'slug' => 'spices-' . uniqid(),
            'is_active' => true,
        ]);

        $subcategory = Subcategory::create([
            'category_id' => $category->id,
            'name' => 'Masala',
            'slug' => 'masala-' . uniqid(),
            'is_active' => true,
        ]);

        return Product::create([
            'subcategory_id' => $subcategory->id,
            'name' => 'Turmeric Powder',
            'slug' => 'turmeric-' . uniqid(),
            'price' => (string) $price,
            'old_price' => (string) ($price + 20),
            'price_on_request' => false,
            'is_active' => true,
        ]);
    }

    private function payload(Product $product, ?string $email, string $payment = 'cod', ?string $couponCode = null): array
    {
        $data = [
            'name' => 'Guest Buyer',
            'phone' => '9876543210',
            'address' => '123 Market Street',
            'landmark' => 'Near Temple',
            'city' => 'Surat',
            'state' => 'Gujarat',
            'pincode' => '395003',
            'payment' => $payment,
            'coupon_code' => $couponCode,
            'items' => [
                ['id' => $product->id, 'qty' => 2, 'unit' => ''],
            ],
        ];

        if ($email !== null) {
            $data['email'] = $email;
        }

        return $data;
    }

    public function test_guest_checkout_requires_valid_email(): void
    {
        $product = $this->seedProduct(150);

        $this->postJson('/checkout/order', $this->payload($product, null))
            ->assertStatus(422)
            ->assertJsonValidationErrors(['email']);

        $this->postJson('/checkout/order', $this->payload($product, 'not-an-email'))
            ->assertStatus(422)
            ->assertJsonValidationErrors(['email']);
    }

    public function test_guest_cod_order_with_registered_email_links_to_existing_user_without_logging_in(): void
    {
        $existingUser = User::create([
            'name' => 'Registered User',
            'email' => 'rahul@example.com',
            'password' => bcrypt('password123'),
        ]);
        $product = $this->seedProduct(150);

        $response = $this->postJson('/checkout/order', $this->payload($product, 'Rahul@Example.com'));

        $response->assertStatus(201)->assertJson([
            'ok' => true,
            'status' => Order::STATUS_CONFIRMED,
        ]);

        // Guest browser remains unauthenticated
        $this->assertGuest();

        // Order is linked directly to the registered user's account
        $this->assertDatabaseHas('orders', [
            'order_number' => $response->json('order_number'),
            'user_id' => $existingUser->id,
            'customer_email' => 'rahul@example.com',
            'status' => Order::STATUS_CONFIRMED,
        ]);

        // Registered user sees the order in /account (My Orders)
        $this->actingAs($existingUser)
            ->get('/account')
            ->assertOk()
            ->assertSee($response->json('order_number'));
    }

    public function test_guest_orders_are_claimed_only_for_matching_email_on_otp_registration(): void
    {
        Mail::fake();
        $product = $this->seedProduct(150);
        $coupon = Coupon::create([
            'code' => 'GUEST10',
            'type' => 'fixed',
            'value' => 30,
            'min_order_amount' => 100,
            'is_active' => true,
        ]);

        // 1. Target guest places two orders (different casing)
        $order1Res = $this->postJson('/checkout/order', $this->payload($product, 'newuser@example.com', 'cod', 'GUEST10'))
            ->assertStatus(201);
        $order2Res = $this->postJson('/checkout/order', $this->payload($product, 'NewUser@Example.com'))
            ->assertStatus(201);

        // 2. Another guest places an order with a different email
        $otherEmailRes = $this->postJson('/checkout/order', $this->payload($product, 'other@example.com'))
            ->assertStatus(201);

        // 3. Legacy unlinked order with NULL customer_email
        $nullEmailOrder = Order::create([
            'order_number' => 'VZ-NULL01',
            'user_id' => null,
            'customer_name' => 'Legacy Guest',
            'customer_email' => null,
            'phone' => '9876500000',
            'address' => 'Old Road',
            'landmark' => 'Old Square',
            'city' => 'Surat',
            'state' => 'Gujarat',
            'pincode' => '395003',
            'payment_method' => 'cod',
            'payment_status' => Order::PAYMENT_STATUS_UNPAID,
            'items' => [],
            'total_amount' => 200,
            'status' => Order::STATUS_CONFIRMED,
        ]);

        // Seed OTP for registration as newuser@example.com
        EmailOtp::create([
            'email' => 'newuser@example.com',
            'otp_hash' => Hash::make('123456'),
            'attempts' => 0,
            'expires_at' => now()->addMinutes(10),
        ]);

        $registerRes = $this->postJson('/auth/register', [
            'name' => 'New User',
            'email' => 'newuser@example.com',
            'password' => 'secret123',
            'otp' => '123456',
        ]);

        $registerRes->assertStatus(201);
        $newUser = User::where('email', 'newuser@example.com')->firstOrFail();

        // Both orders for newuser@example.com are linked (plus coupon usage)
        $this->assertDatabaseHas('orders', [
            'order_number' => $order1Res->json('order_number'),
            'user_id' => $newUser->id,
        ]);
        $this->assertDatabaseHas('orders', [
            'order_number' => $order2Res->json('order_number'),
            'user_id' => $newUser->id,
        ]);
        $order1 = Order::where('order_number', $order1Res->json('order_number'))->firstOrFail();
        $this->assertDatabaseHas('coupon_usages', [
            'coupon_id' => $coupon->id,
            'order_id' => $order1->id,
            'user_id' => $newUser->id,
        ]);

        // Other email order and NULL email order remain unlinked!
        $this->assertDatabaseHas('orders', [
            'order_number' => $otherEmailRes->json('order_number'),
            'user_id' => null,
        ]);
        $this->assertDatabaseHas('orders', [
            'id' => $nullEmailOrder->id,
            'user_id' => null,
        ]);

        // My Orders shows the newly linked orders and NOT the unrelated ones
        $this->actingAs($newUser)
            ->get('/account')
            ->assertOk()
            ->assertSee($order1Res->json('order_number'))
            ->assertSee($order2Res->json('order_number'))
            ->assertDontSee($otherEmailRes->json('order_number'))
            ->assertDontSee('VZ-NULL01');
    }

    public function test_guest_razorpay_order_verifies_with_payment_token_and_rejects_without_token(): void
    {
        $product = $this->seedProduct(120);
        PaymentSetting::create([
            'provider' => PaymentSetting::PROVIDER_RAZORPAY,
            'key_id' => self::TEST_KEY_ID,
            'key_secret_encrypted' => self::TEST_SECRET,
            'key_secret_last4' => substr(self::TEST_SECRET, -4),
            'mode' => PaymentSetting::MODE_TEST,
            'is_active' => true,
        ]);

        Http::fake([
            'https://api.razorpay.com/v1/orders' => Http::response([
                'id' => 'order_GuestRzp01',
                'amount' => 26000,
                'currency' => 'INR',
                'status' => 'created',
            ], 200),
        ]);

        $orderRes = $this->postJson('/checkout/order', $this->payload($product, 'guestpay@example.com', 'razorpay'));
        $orderRes->assertStatus(201)->assertJson([
            'ok' => true,
            'payment_required' => true,
            'razorpay_order_id' => 'order_GuestRzp01',
        ]);

        $token = $orderRes->json('payment_token');
        $this->assertNotEmpty($token);

        $sig = hash_hmac('sha256', 'order_GuestRzp01|pay_GuestRzp01', self::TEST_SECRET);

        // Without token -> 403
        $this->postJson('/checkout/payment/verify', [
            'razorpay_order_id' => 'order_GuestRzp01',
            'razorpay_payment_id' => 'pay_GuestRzp01',
            'razorpay_signature' => $sig,
        ])->assertStatus(403);

        $this->postJson('/checkout/payment/failed', [
            'razorpay_order_id' => 'order_GuestRzp01',
            'reason' => 'Tamper attempt',
        ])->assertStatus(403);

        // With valid token -> 200
        $this->postJson('/checkout/payment/verify', [
            'razorpay_order_id' => 'order_GuestRzp01',
            'razorpay_payment_id' => 'pay_GuestRzp01',
            'razorpay_signature' => $sig,
            'payment_token' => $token,
        ])->assertStatus(200)->assertJson(['ok' => true]);

        $this->assertDatabaseHas('payments', [
            'razorpay_order_id' => 'order_GuestRzp01',
            'status' => Payment::STATUS_PAID,
        ]);
        $this->assertDatabaseHas('orders', [
            'order_number' => $orderRes->json('order_number'),
            'customer_email' => 'guestpay@example.com',
            'payment_status' => Order::PAYMENT_STATUS_PAID,
            'status' => Order::STATUS_CONFIRMED,
        ]);
    }

    public function test_guest_order_sends_status_notification_to_customer_email(): void
    {
        Mail::fake();

        $product = $this->seedProduct(150);

        $this->postJson('/checkout/order', $this->payload($product, 'notifyguest@example.com'))
            ->assertStatus(201);

        Mail::assertSent(OrderStatusMail::class, function (OrderStatusMail $mail): bool {
            return $mail->hasTo('notifyguest@example.com');
        });
    }

    public function test_guest_checkout_fails_open_when_shipping_token_mac_is_invalid(): void
    {
        $product = $this->seedProduct(150);

        DB::table('shipping_settings')->insert([
            'provider' => ShippingSetting::PROVIDER_DELHIVERY,
            'api_token_encrypted' => 'eyJpdiI6ImludmFsaWRpdiIsInZhbHVlIjoiaW52YWxpZCIsIm1hYyI6ImludmFsaWQiLCJ0YWciOiIifQ==',
            'mode' => ShippingSetting::MODE_STAGING,
            'is_active' => true,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $this->postJson('/checkout/order', $this->payload($product, 'macsafe@example.com'))
            ->assertStatus(201)
            ->assertJson([
                'ok' => true,
                'status' => Order::STATUS_CONFIRMED,
            ]);
    }
}
