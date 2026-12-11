<?php

namespace Tests\Feature;

use App\Filament\Resources\Orders\Pages\EditOrder;
use App\Mail\OrderStatusMail;
use App\Models\Category;
use App\Models\Order;
use App\Models\OrderStatusLog;
use App\Models\Product;
use App\Models\ShippingSetting;
use App\Models\Subcategory;
use App\Models\User;
use App\Services\OrderNotificationService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Mail;
use Livewire\Livewire;
use RuntimeException;
use Tests\TestCase;

class Phase7EmailNotificationsTest extends TestCase
{
    use RefreshDatabase;

    private const WEBHOOK_TOKEN = 'wh_phase7_secret_token_123456';

    private function makeUser(bool $isAdmin = false, bool $isSuperAdmin = false, string $email = ''): User
    {
        $user = User::create([
            'name' => 'Aarav Patel',
            'email' => $email !== '' ? $email : 'p7-'.uniqid().'@example.com',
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
            'name' => 'Whole Spices',
            'slug' => 'whole-'.uniqid(),
            'is_active' => true,
        ]);

        return Product::create([
            'subcategory_id' => $subcategory->id,
            'name' => 'Turmeric Gold',
            'slug' => 'turmeric-'.uniqid(),
            'price' => (string) $price,
            'old_price' => (string) ($price + 30),
            'pack_size' => '500g',
            'price_on_request' => false,
            'is_active' => true,
        ]);
    }

    private function seedDelhivery(): void
    {
        ShippingSetting::create([
            'provider' => ShippingSetting::PROVIDER_DELHIVERY,
            'api_token_encrypted' => 'dlv_phase7_token',
            'api_token_last4' => 'oken',
            'mode' => ShippingSetting::MODE_STAGING,
            'pickup_location_name' => 'VIZORA_SURAT_WH',
            'pickup_pin' => '395003',
            'pickup_phone' => '9876543210',
            'webhook_token' => self::WEBHOOK_TOKEN,
            'is_active' => true,
        ]);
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
            'items' => [['id' => 1, 'name' => 'Turmeric Gold', 'unit' => '500g', 'qty' => 2, 'price' => 200]],
            'subtotal' => 400,
            'delivery_fee' => 20,
            'total_amount' => 420,
            'status' => Order::STATUS_PENDING,
            'admin_notes' => 'SECRET_ADMIN_NOTE_DO_NOT_EMAIL',
            'shipment_error' => 'SECRET_SHIPMENT_ERR_DO_NOT_EMAIL',
        ], $overrides));
    }

    public function test_emails_are_sent_for_every_notifiable_status_and_never_leak_internal_fields(): void
    {
        Mail::fake();
        $this->seedDelhivery();
        $user = $this->makeUser(email: 'customer@example.com');
        $product = $this->seedProduct(200);

        Http::fake([
            'staging-express.delhivery.com/c/api/pin-codes/json/*' => Http::response([
                'delivery_codes' => [['postal_code' => ['pin' => 395003, 'pre_paid' => 'Y', 'cash' => 'Y']]],
            ], 200),
            'staging-express.delhivery.com/api/cmu/create.json' => Http::response([
                'success' => true,
                'packages' => [['waybill' => 'AWB-MAIL-777', 'status' => 'Success']],
            ], 200),
        ]);

        // 1. COD Checkout -> confirmed + afterResponse shipment -> packed (2 emails: confirmed + packed)
        $this->actingAs($user)->postJson('/checkout/order', [
            'name' => 'Aarav Patel',
            'phone' => '9876543210',
            'address' => '21 Ring Road',
            'landmark' => 'Near Tower',
            'city' => 'Surat',
            'state' => 'Gujarat',
            'pincode' => '395003',
            'payment' => 'cod',
            'items' => [['id' => $product->id, 'qty' => 1, 'unit' => '500g']],
        ])->assertStatus(201);

        $order = Order::where('user_id', $user->id)->firstOrFail();
        $order->update(['admin_notes' => 'SECRET_ADMIN_NOTE', 'shipment_error' => 'SECRET_SHIP_ERR']);

        Mail::assertSent(OrderStatusMail::class, function (OrderStatusMail $mail) use ($user): bool {
            $html = $mail->render();

            return $mail->hasTo($user->email)
                && str_contains($mail->emailData['subject'], 'Order Confirmed')
                && str_contains($html, 'Turmeric Gold')
                && str_contains($html, '21 Ring Road')
                && ! str_contains($html, 'SECRET_ADMIN_NOTE');
        });

        Mail::assertSent(OrderStatusMail::class, function (OrderStatusMail $mail) use ($user): bool {
            $html = $mail->render();

            return $mail->hasTo($user->email)
                && str_contains($mail->emailData['subject'], 'Order Packed')
                && str_contains($html, 'AWB-MAIL-777')
                && str_contains($html, 'delhivery.com/track-v2/package/AWB-MAIL-777');
        });

        // 2. Webhook: Out for Delivery -> Delivery Failed -> Delivered
        $this->postJson('/webhooks/delhivery/'.self::WEBHOOK_TOKEN, [
            'Shipment' => [
                'AWB' => 'AWB-MAIL-777',
                'Status' => ['Status' => 'Out for Delivery', 'StatusType' => 'OFD', 'StatusLocation' => 'Surat Hub'],
            ],
        ])->assertStatus(200);

        $this->postJson('/webhooks/delhivery/'.self::WEBHOOK_TOKEN, [
            'Shipment' => [
                'AWB' => 'AWB-MAIL-777',
                'Status' => ['Status' => 'Undelivered', 'StatusType' => 'UD', 'Instructions' => 'Customer unreachable'],
            ],
        ])->assertStatus(200);

        $this->postJson('/webhooks/delhivery/'.self::WEBHOOK_TOKEN, [
            'Shipment' => [
                'AWB' => 'AWB-MAIL-777',
                'Status' => ['Status' => 'Delivered', 'StatusType' => 'DL', 'StatusLocation' => 'Surat'],
            ],
        ])->assertStatus(200);

        Mail::assertSentCount(5);

        Mail::assertSent(OrderStatusMail::class, fn (OrderStatusMail $m) => str_contains($m->emailData['subject'], 'Out for Delivery'));
        Mail::assertSent(OrderStatusMail::class, fn (OrderStatusMail $m) => str_contains($m->emailData['subject'], 'Delivery Attempt Unsuccessful'));
        Mail::assertSent(OrderStatusMail::class, fn (OrderStatusMail $m) => str_contains($m->emailData['subject'], 'Order Delivered'));

        // 3. Prepaid Cancelled & Prepaid RTO include refund message and never leak internal fields
        $prepaidCancel = $this->makeOrder($user, [
            'payment_method' => 'razorpay',
            'payment_status' => Order::PAYMENT_STATUS_PAID,
            'status' => Order::STATUS_CONFIRMED,
        ]);
        $prepaidCancel->transitionTo(Order::STATUS_CANCELLED, OrderStatusLog::SOURCE_CUSTOMER_CANCEL, 'Cancelled by customer');

        $prepaidRto = $this->makeOrder($user, [
            'payment_method' => 'razorpay',
            'payment_status' => Order::PAYMENT_STATUS_PAID,
            'status' => Order::STATUS_SHIPPED,
            'awb_number' => 'AWB-RTO-MAIL',
        ]);
        $this->postJson('/webhooks/delhivery/'.self::WEBHOOK_TOKEN, [
            'Shipment' => [
                'AWB' => 'AWB-RTO-MAIL',
                'Status' => ['Status' => 'RTO Initiated', 'StatusType' => 'RT', 'Instructions' => 'Refused'],
            ],
        ])->assertStatus(200);

        app()->terminate();

        Mail::assertSent(OrderStatusMail::class, function (OrderStatusMail $mail): bool {
            $html = $mail->render();

            return str_contains($mail->emailData['subject'], 'Order Cancelled')
                && str_contains($html, 'refund will be processed by our team')
                && ! str_contains($html, 'SECRET_ADMIN_NOTE_DO_NOT_EMAIL')
                && ! str_contains($html, 'SECRET_SHIPMENT_ERR_DO_NOT_EMAIL');
        });

        Mail::assertSent(OrderStatusMail::class, function (OrderStatusMail $mail): bool {
            $html = $mail->render();

            return str_contains($mail->emailData['subject'], 'Shipment Returning to Origin')
                && str_contains($html, 'refund will be processed by our team');
        });
    }

    public function test_duplicate_webhook_or_noop_sends_only_one_email(): void
    {
        Mail::fake();
        $this->seedDelhivery();
        $user = $this->makeUser(email: 'dedupe@example.com');
        $order = $this->makeOrder($user, [
            'status' => Order::STATUS_PACKED,
            'awb_number' => 'AWB-DEDUPE-1',
        ]);

        $payload = [
            'Shipment' => [
                'AWB' => 'AWB-DEDUPE-1',
                'Status' => ['Status' => 'Out for Delivery', 'StatusType' => 'OFD'],
            ],
        ];

        $this->postJson('/webhooks/delhivery/'.self::WEBHOOK_TOKEN, $payload)->assertStatus(200);
        $this->postJson('/webhooks/delhivery/'.self::WEBHOOK_TOKEN, $payload)->assertStatus(200);

        // Same status no-op transition
        $this->assertFalse($order->fresh()->transitionTo(Order::STATUS_SHIPPED, OrderStatusLog::SOURCE_DELHIVERY_SYNC));
        app()->terminate();

        Mail::assertSentCount(1);
        $log = $order->statusLogs()->firstOrFail();
        $this->assertNotNull($log->email_notified_at);
    }

    public function test_super_admin_override_and_reopen_do_not_send_emails(): void
    {
        Mail::fake();
        $superAdmin = $this->makeUser(isAdmin: true, isSuperAdmin: true);
        $customer = $this->makeUser(email: 'override-cust@example.com');

        $order = $this->makeOrder($customer, [
            'status' => Order::STATUS_PACKED,
            'awb_number' => 'AWB-OVR-1',
        ]);

        $order->forceTransitionTo(Order::STATUS_DELIVERED, $superAdmin->id, 'Manual super admin override');
        $order->forceTransitionTo(Order::STATUS_CONFIRMED, $superAdmin->id, 'Reopened for replacement');
        app()->terminate();

        Mail::assertNothingSent();
    }

    public function test_mail_failure_does_not_crash_webhook_or_order_transition(): void
    {
        $this->seedDelhivery();
        $user = $this->makeUser(email: 'failmail@example.com');
        $order = $this->makeOrder($user, [
            'status' => Order::STATUS_PACKED,
            'awb_number' => 'AWB-MAILFAIL-1',
        ]);

        Mail::shouldReceive('getFacadeRoot')->andReturn(app('mail.manager'));
        Mail::shouldReceive('purge')->with('smtp')->andReturnNull();
        Mail::shouldReceive('to')->andThrow(new RuntimeException('SMTP connection timed out'));

        $this->postJson('/webhooks/delhivery/'.self::WEBHOOK_TOKEN, [
            'Shipment' => [
                'AWB' => 'AWB-MAILFAIL-1',
                'Status' => ['Status' => 'Delivered', 'StatusType' => 'DL'],
            ],
        ])->assertStatus(200)->assertJson(['status' => 'success']);

        $fresh = $order->fresh();
        $this->assertSame(Order::STATUS_DELIVERED, $fresh->status);
        $log = $fresh->statusLogs()->firstOrFail();
        $this->assertNull($log->email_notified_at);
    }

    public function test_unconfigured_smtp_silently_skips_email(): void
    {
        Mail::fake();
        config([
            'mail.default' => 'smtp',
            'mail.mailers.smtp.host' => '',
            'mail.from.address' => '',
        ]);

        $this->seedDelhivery();
        $user = $this->makeUser(email: 'nosmtp@example.com');
        $order = $this->makeOrder($user, [
            'status' => Order::STATUS_PACKED,
            'awb_number' => 'AWB-NOSMTP-1',
        ]);

        $this->postJson('/webhooks/delhivery/'.self::WEBHOOK_TOKEN, [
            'Shipment' => [
                'AWB' => 'AWB-NOSMTP-1',
                'Status' => ['Status' => 'Delivered', 'StatusType' => 'DL'],
            ],
        ])->assertStatus(200);

        $this->assertSame(Order::STATUS_DELIVERED, $order->fresh()->status);
        Mail::assertNothingSent();
    }

    public function test_admin_resend_email_action_and_timeline_email_sent_badge(): void
    {
        Mail::fake();
        $admin = $this->makeUser(isAdmin: true, email: 'admin-p7@example.com');
        $customer = $this->makeUser(email: 'resend@example.com');

        $order = $this->makeOrder($customer, [
            'status' => Order::STATUS_PACKED,
            'awb_number' => 'AWB-RESEND-1',
        ]);

        OrderStatusLog::create([
            'order_id' => $order->id,
            'from_status' => Order::STATUS_CONFIRMED,
            'to_status' => Order::STATUS_PACKED,
            'source' => OrderStatusLog::SOURCE_SYSTEM,
            'created_at' => now(),
        ]);

        $this->actingAs($admin, 'admin');

        $component = Livewire::test(EditOrder::class, ['record' => $order->getRouteKey()])
            ->callAction('resendLastEmail');

        Mail::assertSent(OrderStatusMail::class, fn (OrderStatusMail $m) => $m->hasTo('resend@example.com'));
        $this->assertNotNull($order->statusLogs()->firstOrFail()->email_notified_at);

        // Timeline shows "Email sent" note
        Livewire::test(EditOrder::class, ['record' => $order->getRouteKey()])
            ->assertSee('Email sent');
    }
}

