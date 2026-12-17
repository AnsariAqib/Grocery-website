<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\Coupon;
use App\Models\Order;
use App\Models\Product;
use App\Models\Setting;
use App\Models\ShippingSetting;
use App\Models\Subcategory;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ServerPricingQuoteTest extends TestCase
{
    use RefreshDatabase;

    private function seedProduct(string $price = '200', string $oldPrice = '250', float $gstRate = 12.0, bool $active = true): Product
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
            'name' => 'Premium Masala',
            'slug' => 'masala-' . uniqid(),
            'price' => $price,
            'old_price' => $oldPrice,
            'pack_size' => '250 g',
            'gst_rate' => $gstRate,
            'variants' => [
                ['size' => '250 g', 'price' => $price, 'old_price' => $oldPrice, 'is_active' => true],
                ['size' => '1 kg', 'price' => '750', 'old_price' => '900', 'is_active' => true],
            ],
            'price_on_request' => false,
            'is_active' => $active,
        ]);
    }

    private function seedPricingSettings(): void
    {
        ShippingSetting::create([
            'provider' => ShippingSetting::PROVIDER_DELHIVERY,
            'pickup_state' => 'Gujarat',
            'delivery_charges_enabled' => true,
            'intra_shipping_fee' => 30,
            'intra_free_shipping_threshold' => 500,
            'inter_shipping_fee' => 60,
            'inter_free_shipping_threshold' => 800,
            'is_active' => false,
        ]);

        Setting::updateOrCreate(['key' => 'gst_enabled'], ['value' => '1', 'group' => 'tax', 'type' => 'boolean', 'label' => 'GST']);
        Setting::updateOrCreate(['key' => 'gst_price_inclusive'], ['value' => '1', 'group' => 'tax', 'type' => 'boolean', 'label' => 'Inclusive']);
    }

    public function test_checkout_quote_computes_prices_gst_delivery_and_coupon_from_database(): void
    {
        $this->seedPricingSettings();
        $product = $this->seedProduct('200', '250', 12.0);

        Coupon::create([
            'code' => 'REAL10',
            'type' => Coupon::TYPE_PERCENT,
            'value' => 10,
            'min_order_amount' => 300,
            'is_active' => true,
        ]);

        // Intra-state quote (Gujarat == Gujarat): 2 * 200 = 400 subtotal, 10% coupon = 40 -> 360 net < 500 -> delivery 30 -> total 390
        $intraRes = $this->postJson('/checkout/quote', [
            'items' => [
                ['id' => $product->id, 'qty' => 2, 'unit' => '250 g'],
            ],
            'state' => 'Gujarat',
            'coupon_code' => 'REAL10',
        ]);

        $intraRes->assertOk()
            ->assertJson([
                'ok' => true,
                'mrp_total' => 500,
                'subtotal' => 400,
                'discount_total' => 100,
                'coupon_discount' => 40,
                'net_subtotal' => 360,
                'tax_summary' => [
                    'gstType' => 'intra',
                    'gstRate' => 12,
                    'deliveryFee' => 30,
                    'deliveryZone' => 'intra',
                    'grandTotal' => 390,
                ],
            ]);

        // Inter-state quote (Maharashtra != Gujarat): 1 kg variant = 750, 10% coupon = 75 -> 675 net < 800 -> delivery 60 -> total 735
        $interRes = $this->postJson('/checkout/quote', [
            'items' => [
                ['id' => $product->id, 'qty' => 1, 'unit' => '1 kg'],
            ],
            'state' => 'Maharashtra',
            'coupon_code' => 'REAL10',
        ]);

        $interRes->assertOk()
            ->assertJson([
                'mrp_total' => 900,
                'subtotal' => 750,
                'coupon_discount' => 75,
                'net_subtotal' => 675,
                'tax_summary' => [
                    'gstType' => 'inter',
                    'deliveryFee' => 60,
                    'deliveryZone' => 'inter',
                    'grandTotal' => 735,
                ],
            ]);
    }

    public function test_coupon_apply_ignores_tampered_client_subtotal_when_items_are_sent(): void
    {
        $product = $this->seedProduct('100', '120', 5.0);

        Coupon::create([
            'code' => 'MIN500',
            'type' => Coupon::TYPE_FIXED,
            'value' => 50,
            'min_order_amount' => 500,
            'is_active' => true,
        ]);

        // Client claims subtotal=9999, but DB product qty 1 = 100 (< 500 min order) -> MUST fail
        $this->postJson('/checkout/coupon/apply', [
            'code' => 'MIN500',
            'subtotal' => 9999,
            'items' => [
                ['id' => $product->id, 'qty' => 1, 'unit' => '250 g'],
            ],
        ])->assertStatus(422)
            ->assertJsonValidationErrors(['coupon_code']);

        // Qty 5 = 500 (>= 500) -> succeeds even if client sends subtotal=1
        $this->postJson('/checkout/coupon/apply', [
            'code' => 'MIN500',
            'subtotal' => 1,
            'items' => [
                ['id' => $product->id, 'qty' => 5, 'unit' => '250 g'],
            ],
        ])->assertOk()
            ->assertJsonPath('coupon.discount', 50);
    }

    public function test_order_store_ignores_tampered_client_totals_and_uses_database_prices(): void
    {
        $this->seedPricingSettings();
        $product = $this->seedProduct('200', '250', 12.0);

        $res = $this->postJson('/checkout/order', [
            'name' => 'Tamper Tester',
            'email' => 'tamper@example.com',
            'phone' => '9876543210',
            'address' => '100 Main St',
            'landmark' => 'Near Park',
            'city' => 'Surat',
            'state' => 'Gujarat',
            'pincode' => '395003',
            'payment' => 'cod',
            'items' => [
                ['id' => $product->id, 'qty' => 2, 'unit' => '250 g', 'price' => 1],
            ],
            'mrp_total' => 2,
            'subtotal' => 2,
            'discount_total' => 999,
            'delivery_fee' => 0,
            'total_amount' => 1,
        ]);

        $res->assertStatus(201);

        $order = Order::where('order_number', $res->json('order_number'))->firstOrFail();
        $this->assertSame(500, $order->mrp_total);
        $this->assertSame(400, $order->subtotal);
        $this->assertSame(100, $order->discount_total);
        $this->assertSame(30, $order->delivery_fee);
        $this->assertSame(430, $order->total_amount);
        $this->assertSame('intra', $order->gst_type);
        $this->assertEquals(12.0, $order->gst_rate);
    }

    public function test_quote_prunes_inactive_products_gracefully(): void
    {
        $active = $this->seedProduct('150', '180', 5.0, true);
        $inactive = $this->seedProduct('999', '999', 5.0, false);

        $res = $this->postJson('/checkout/quote', [
            'items' => [
                ['id' => $active->id, 'qty' => 1, 'unit' => '250 g'],
                ['id' => $inactive->id, 'qty' => 1, 'unit' => '250 g'],
                ['id' => 999999, 'qty' => 1, 'unit' => ''],
            ],
            'state' => 'Gujarat',
        ]);

        $res->assertOk()
            ->assertJsonPath('subtotal', 150)
            ->assertJsonPath('unavailable_ids', [$inactive->id, 999999]);
    }
}

