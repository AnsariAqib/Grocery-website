<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\Order;
use App\Models\Payment;
use App\Models\PaymentSetting;
use App\Models\Product;
use App\Models\Subcategory;
use App\Models\User;
use App\Services\PaymentEncryptionService;
use App\Services\RazorpayService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use InvalidArgumentException;
use Tests\TestCase;

class RazorpayPaymentTest extends TestCase
{
    use RefreshDatabase;

    private const TEST_KEY_ID = 'rzp_test_1234567890abcd';
    private const TEST_SECRET = 'secret_test_top_confidential_9876';

    private function seedProduct(int $price = 180): Product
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

    private function seedRazorpaySettings(bool $active = true): PaymentSetting
    {
        $encryption = app(PaymentEncryptionService::class);

        return PaymentSetting::create([
            'provider' => PaymentSetting::PROVIDER_RAZORPAY,
            'key_id' => self::TEST_KEY_ID,
            'key_secret_encrypted' => $encryption->encrypt(self::TEST_SECRET),
            'key_secret_last4' => substr(self::TEST_SECRET, -4),
            'mode' => PaymentSetting::MODE_TEST,
            'is_active' => $active,
        ]);
    }

    private function makeUser(bool $isAdmin = false): User
    {
        return User::create([
            'name' => 'Test User',
            'email' => 'user-' . uniqid() . '@example.com',
            'password' => bcrypt('password123'),
            'is_admin' => $isAdmin,
        ]);
    }

    private function checkoutPayload(Product $product, string $payment = 'cod'): array
    {
        return [
            'name' => 'Kazim Test',
            'phone' => '9876543210',
            'address' => '123 Main Market Road',
            'landmark' => 'Near Station',
            'city' => 'Surat',
            'state' => 'Gujarat',
            'pincode' => '395003',
            'payment' => $payment,
            'items' => [
                ['id' => $product->id, 'qty' => 2, 'unit' => ''],
            ],
        ];
    }

    public function test_cod_order_flow_remains_unchanged(): void
    {
        $user = $this->makeUser();
        $product = $this->seedProduct(150);

        $response = $this->actingAs($user)
            ->postJson('/checkout/order', $this->checkoutPayload($product, 'cod'));

        $response->assertStatus(201)
            ->assertJson([
                'ok' => true,
                'total_amount' => 320, // 2 * 150 + 20 delivery
            ])
            ->assertJsonMissingPath('payment_required');

        $this->assertDatabaseHas('orders', [
            'user_id' => $user->id,
            'payment_method' => 'cod',
            'total_amount' => 320,
            'status' => Order::STATUS_PENDING,
        ]);
    }

    public function test_razorpay_create_order_never_exposes_key_secret(): void
    {
        $user = $this->makeUser();
        $product = $this->seedProduct(180);
        $this->seedRazorpaySettings(true);

        Http::fake([
            'https://api.razorpay.com/v1/orders' => Http::response([
                'id' => 'order_RzpTest001',
                'amount' => 38000,
                'currency' => 'INR',
                'status' => 'created',
            ], 200),
        ]);

        $response = $this->actingAs($user)
            ->postJson('/checkout/order', $this->checkoutPayload($product, 'razorpay'));

        $response->assertStatus(201)
            ->assertJson([
                'ok' => true,
                'payment_required' => true,
                'razorpay_order_id' => 'order_RzpTest001',
                'amount' => 38000,
                'currency' => 'INR',
                'key_id' => self::TEST_KEY_ID,
            ]);

        $rawContent = $response->getContent();
        $this->assertStringNotContainsString(self::TEST_SECRET, $rawContent);
        $this->assertArrayNotHasKey('key_secret', $response->json());
    }

    public function test_valid_signature_marks_paid_and_invalid_signature_returns_422_without_marking_failed(): void
    {
        $user = $this->makeUser();
        $product = $this->seedProduct(100);
        $this->seedRazorpaySettings(true);

        Http::fake([
            'https://api.razorpay.com/v1/orders' => Http::response([
                'id' => 'order_RzpSig001',
                'amount' => 22000,
                'currency' => 'INR',
            ], 200),
        ]);

        $this->actingAs($user)
            ->postJson('/checkout/order', $this->checkoutPayload($product, 'razorpay'))
            ->assertStatus(201);

        // 1. Invalid signature -> 422, status remains created/pending (NOT failed)
        $badVerify = $this->actingAs($user)->postJson('/checkout/payment/verify', [
            'razorpay_order_id' => 'order_RzpSig001',
            'razorpay_payment_id' => 'pay_RzpSig001',
            'razorpay_signature' => 'invalid_signature_value',
        ]);

        $badVerify->assertStatus(422);
        $this->assertDatabaseHas('payments', [
            'razorpay_order_id' => 'order_RzpSig001',
            'status' => Payment::STATUS_CREATED,
        ]);
        $this->assertDatabaseHas('orders', [
            'user_id' => $user->id,
            'payment_status' => Order::PAYMENT_STATUS_UNPAID,
            'status' => Order::STATUS_PENDING,
        ]);

        // 2. Valid signature -> 200, marked paid/confirmed
        $validSig = hash_hmac('sha256', 'order_RzpSig001|pay_RzpSig001', self::TEST_SECRET);
        $goodVerify = $this->actingAs($user)->postJson('/checkout/payment/verify', [
            'razorpay_order_id' => 'order_RzpSig001',
            'razorpay_payment_id' => 'pay_RzpSig001',
            'razorpay_signature' => $validSig,
        ]);

        $goodVerify->assertStatus(200)->assertJson(['ok' => true]);
        $this->assertDatabaseHas('payments', [
            'razorpay_order_id' => 'order_RzpSig001',
            'razorpay_payment_id' => 'pay_RzpSig001',
            'status' => Payment::STATUS_PAID,
        ]);
        $this->assertDatabaseHas('orders', [
            'user_id' => $user->id,
            'payment_status' => Order::PAYMENT_STATUS_PAID,
            'status' => Order::STATUS_CONFIRMED,
        ]);
    }

    public function test_duplicate_verify_is_idempotent_and_other_user_gets_403(): void
    {
        $owner = $this->makeUser();
        $otherUser = $this->makeUser();
        $product = $this->seedProduct(100);
        $this->seedRazorpaySettings(true);

        Http::fake([
            'https://api.razorpay.com/v1/orders' => Http::response([
                'id' => 'order_RzpIdem001',
                'amount' => 22000,
                'currency' => 'INR',
            ], 200),
        ]);

        $this->actingAs($owner)
            ->postJson('/checkout/order', $this->checkoutPayload($product, 'razorpay'))
            ->assertStatus(201);

        $sig = hash_hmac('sha256', 'order_RzpIdem001|pay_RzpIdem001', self::TEST_SECRET);

        // Another user cannot verify
        $this->actingAs($otherUser)->postJson('/checkout/payment/verify', [
            'razorpay_order_id' => 'order_RzpIdem001',
            'razorpay_payment_id' => 'pay_RzpIdem001',
            'razorpay_signature' => $sig,
        ])->assertStatus(403);

        // First verify succeeds
        $this->actingAs($owner)->postJson('/checkout/payment/verify', [
            'razorpay_order_id' => 'order_RzpIdem001',
            'razorpay_payment_id' => 'pay_RzpIdem001',
            'razorpay_signature' => $sig,
        ])->assertStatus(200);

        // Second verify with same payload is idempotent
        $this->actingAs($owner)->postJson('/checkout/payment/verify', [
            'razorpay_order_id' => 'order_RzpIdem001',
            'razorpay_payment_id' => 'pay_RzpIdem001',
            'razorpay_signature' => $sig,
        ])->assertStatus(200)->assertJson([
            'ok' => true,
            'message' => 'Payment already verified.',
        ]);
    }

    public function test_amount_rounding_to_paise_handles_decimals_accurately(): void
    {
        $service = app(RazorpayService::class);
        $this->assertSame(19999, $service->toPaise(199.99));
        $this->assertSame(19999, $service->toPaise('199.99'));
        $this->assertSame(100, $service->toPaise(1));
    }

    public function test_key_prefix_and_mode_mismatch_is_rejected(): void
    {
        $service = app(RazorpayService::class);

        $this->expectException(InvalidArgumentException::class);
        $service->validateKeyModeMatch('rzp_test_abc123', PaymentSetting::MODE_LIVE);
    }

    public function test_late_captured_payment_is_marked_paid_before_expiry(): void
    {
        $user = $this->makeUser();
        $this->seedRazorpaySettings(true);

        $order = Order::create([
            'order_number' => 'VZ-888001',
            'user_id' => $user->id,
            'customer_name' => 'Late Capture User',
            'phone' => '9876543210',
            'address' => 'Test Address',
            'landmark' => 'Test',
            'city' => 'Surat',
            'state' => 'Gujarat',
            'pincode' => '395003',
            'payment_method' => 'razorpay',
            'payment_status' => Order::PAYMENT_STATUS_UNPAID,
            'items' => [],
            'total_amount' => 250,
            'status' => Order::STATUS_PENDING,
        ]);

        $payment = Payment::create([
            'order_id' => $order->id,
            'razorpay_order_id' => 'order_LateCap001',
            'amount' => 25000,
            'currency' => 'INR',
            'status' => Payment::STATUS_CREATED,
        ]);
        $payment->forceFill(['created_at' => now()->subHours(26)])->saveQuietly();

        Http::fake([
            'https://api.razorpay.com/v1/orders/order_LateCap001/payments' => Http::response([
                'items' => [
                    ['id' => 'pay_LateCap001', 'status' => 'captured'],
                ],
            ], 200),
        ]);

        $expiredCount = app(RazorpayService::class)->expireStalePayments(24);

        $this->assertSame(0, $expiredCount);
        $this->assertDatabaseHas('payments', [
            'id' => $payment->id,
            'status' => Payment::STATUS_PAID,
            'razorpay_payment_id' => 'pay_LateCap001',
        ]);
        $this->assertDatabaseHas('orders', [
            'id' => $order->id,
            'payment_status' => Order::PAYMENT_STATUS_PAID,
            'status' => Order::STATUS_CONFIRMED,
        ]);
    }

    public function test_refund_is_idempotent_and_rejects_excess_amount(): void
    {
        $user = $this->makeUser();
        $this->seedRazorpaySettings(true);

        $order = Order::create([
            'order_number' => 'VZ-777001',
            'user_id' => $user->id,
            'customer_name' => 'Refund User',
            'phone' => '9876543210',
            'address' => 'Test Address',
            'landmark' => 'Test',
            'city' => 'Surat',
            'state' => 'Gujarat',
            'pincode' => '395003',
            'payment_method' => 'razorpay',
            'payment_status' => Order::PAYMENT_STATUS_PAID,
            'items' => [],
            'total_amount' => 500,
            'status' => Order::STATUS_CONFIRMED,
        ]);

        $payment = Payment::create([
            'order_id' => $order->id,
            'razorpay_order_id' => 'order_Ref001',
            'razorpay_payment_id' => 'pay_Ref001',
            'amount' => 50000,
            'currency' => 'INR',
            'status' => Payment::STATUS_PAID,
        ]);

        Http::fake([
            'https://api.razorpay.com/v1/payments/pay_Ref001/refund' => Http::response([
                'id' => 'rfnd_Test001',
                'amount' => 50000,
            ], 200),
        ]);

        $service = app(RazorpayService::class);

        // 1. Excess amount throws InvalidArgumentException
        try {
            $service->refundPayment($payment, 60000);
            $this->fail('Expected InvalidArgumentException for excess refund amount.');
        } catch (InvalidArgumentException) {
            $this->assertTrue(true);
        }

        // 2. First refund calls Razorpay API once
        $refunded = $service->refundPayment($payment);
        $this->assertSame(Payment::STATUS_REFUNDED, $refunded->status);
        $this->assertSame('rfnd_Test001', $refunded->refund_id);

        // 3. Second refund is idempotent and does NOT call Razorpay API again
        $second = $service->refundPayment($refunded);
        $this->assertSame(Payment::STATUS_REFUNDED, $second->status);
        Http::assertSentCount(1);
    }
}
