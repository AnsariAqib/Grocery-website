<?php

namespace Tests\Feature;

use App\Filament\Pages\DeliveryChargesPage;
use App\Filament\Pages\GstReportPage;
use App\Filament\Pages\GstSettingsPage;
use App\Filament\Resources\Users\UserResource;
use App\Models\Category;
use App\Models\Coupon;
use App\Models\Order;
use App\Models\Product;
use App\Models\Setting;
use App\Models\ShippingSetting;
use App\Models\Subcategory;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class RequirementsVerificationTest extends TestCase
{
    use RefreshDatabase;

    private function seedCatalogueProduct(): Product
    {
        $cat = Category::create([
            'name' => 'Spices',
            'slug' => 'spices',
            'type' => Category::TYPE_STORE,
            'is_active' => true,
        ]);

        $sub = Subcategory::create([
            'category_id' => $cat->id,
            'name' => 'Whole Spices',
            'slug' => 'whole-spices',
            'is_active' => true,
        ]);

        return Product::create([
            'subcategory_id' => $sub->id,
            'name' => 'Garam Masala',
            'slug' => 'garam-masala',
            'price' => '100',
            'old_price' => '120',
            'pack_size' => '100 g',
            'gst_rate' => 5.0,
            'variants' => [
                ['size' => '100 g', 'price' => '100', 'old_price' => '120', 'is_active' => true],
                ['size' => '500 g', 'price' => '450', 'old_price' => '520', 'is_active' => true],
            ],
            'is_active' => true,
        ]);
    }

    public function test_variant_pricing_coupon_gst_intra_inter_and_free_shipping(): void
    {
        $product = $this->seedCatalogueProduct();
        $user = User::create([
            'name' => 'Customer One',
            'email' => 'customer1@example.com',
            'password' => Hash::make('password'),
        ]);

        ShippingSetting::create([
            'provider' => ShippingSetting::PROVIDER_DELHIVERY,
            'pickup_state' => 'Gujarat',
            'shipping_fee' => 30,
            'free_shipping_threshold' => 400,
            'is_active' => false,
        ]);

        Setting::updateOrCreate(['key' => 'gst_enabled'], ['value' => '1', 'group' => 'tax', 'type' => 'boolean', 'label' => 'GST']);
        Setting::updateOrCreate(['key' => 'gst_default_rate'], ['value' => '5', 'group' => 'tax', 'type' => 'text', 'label' => 'Rate']);
        Setting::updateOrCreate(['key' => 'gst_price_inclusive'], ['value' => '1', 'group' => 'tax', 'type' => 'boolean', 'label' => 'Inclusive']);

        Coupon::create([
            'code' => 'SAVE50',
            'type' => Coupon::TYPE_FIXED,
            'value' => 50,
            'min_order_amount' => 200,
            'usage_limit' => 2,
            'per_user_limit' => 1,
            'is_active' => true,
        ]);

        // 1. Apply coupon
        $this->actingAs($user)
            ->postJson('/checkout/coupon/apply', [
                'code' => 'save50',
                'subtotal' => 450,
            ])
            ->assertOk()
            ->assertJsonPath('coupon.code', 'SAVE50')
            ->assertJsonPath('coupon.discount', 50);

        // 2. Intra-state order (Gujarat == Gujarat), 500g variant (₹450 - ₹50 = ₹400 >= ₹400 free shipping)
        $resIntra = $this->actingAs($user)->postJson('/checkout/order', [
            'name' => 'Customer One',
            'phone' => '9876543210',
            'address' => '10 Main Road',
            'landmark' => 'Near Temple',
            'city' => 'Surat',
            'state' => 'Gujarat',
            'pincode' => '395003',
            'payment' => 'cod',
            'coupon_code' => 'SAVE50',
            'items' => [
                ['id' => $product->id, 'qty' => 1, 'unit' => '500 g'],
            ],
        ]);

        $resIntra->assertStatus(201)->assertJsonStructure(['order_number', 'invoice_url']);
        $intraOrder = Order::where('order_number', $resIntra->json('order_number'))->firstOrFail();

        $this->assertSame(520, $intraOrder->mrp_total);
        $this->assertSame(450, $intraOrder->subtotal);
        $this->assertSame(70, $intraOrder->discount_total);
        $this->assertSame('SAVE50', $intraOrder->coupon_code);
        $this->assertSame(50, $intraOrder->coupon_discount);
        $this->assertSame(0, $intraOrder->delivery_fee);
        $this->assertSame(400, $intraOrder->total_amount);
        $this->assertSame('intra', $intraOrder->gst_type);
        $this->assertGreaterThan(0, $intraOrder->cgst_amount);
        $this->assertGreaterThan(0, $intraOrder->sgst_amount);
        $this->assertSame(0.0, (float) $intraOrder->igst_amount);

        // 3. Same user cannot exceed per_user_limit = 1
        $this->actingAs($user)
            ->postJson('/checkout/order', [
                'name' => 'Customer One',
                'phone' => '9876543210',
                'address' => '10 Main Road',
                'landmark' => 'Near Temple',
                'city' => 'Jaipur',
                'state' => 'Rajasthan',
                'pincode' => '302001',
                'payment' => 'cod',
                'coupon_code' => 'SAVE50',
                'items' => [
                    ['id' => $product->id, 'qty' => 1, 'unit' => '500 g'],
                ],
            ])
            ->assertStatus(422)
            ->assertJsonValidationErrors(['coupon_code']);

        // 4. Inter-state order (Rajasthan != Gujarat), 100g variant (₹100 < ₹400 => ₹30 delivery fee)
        $resInter = $this->actingAs($user)->postJson('/checkout/order', [
            'name' => 'Customer One',
            'phone' => '9876543210',
            'address' => '10 Main Road',
            'landmark' => 'Near Temple',
            'city' => 'Jaipur',
            'state' => 'Rajasthan',
            'pincode' => '302001',
            'payment' => 'cod',
            'items' => [
                ['id' => $product->id, 'qty' => 1, 'unit' => '100 g'],
            ],
        ]);

        $resInter->assertStatus(201);
        $interOrder = Order::where('order_number', $resInter->json('order_number'))->firstOrFail();

        $this->assertSame(100, $interOrder->subtotal);
        $this->assertSame(30, $interOrder->delivery_fee);
        $this->assertSame(130, $interOrder->total_amount);
        $this->assertSame('inter', $interOrder->gst_type);
        $this->assertSame(0.0, (float) $interOrder->cgst_amount);
        $this->assertSame(0.0, (float) $interOrder->sgst_amount);
        $this->assertGreaterThan(0, $interOrder->igst_amount);

        // 5. Invoice PDF downloads for owner and signed checkout URL, blocked for other user
        $other = User::create([
            'name' => 'Other User',
            'email' => 'other@example.com',
            'password' => Hash::make('password'),
        ]);

        $this->actingAs($user)
            ->get("/account/orders/{$intraOrder->id}/invoice")
            ->assertOk()
            ->assertHeader('content-type', 'application/pdf');

        $this->actingAs($other)
            ->get("/account/orders/{$intraOrder->id}/invoice")
            ->assertStatus(403);

        $this->get($resIntra->json('invoice_url'))
            ->assertOk()
            ->assertHeader('content-type', 'application/pdf');
    }

    public function test_admin_user_resource_excludes_admin_accounts(): void
    {
        $admin = User::create([
            'name' => 'Admin',
            'email' => 'admin@example.com',
            'password' => Hash::make('password'),
        ]);
        $admin->is_admin = true;
        $admin->is_super_admin = true;
        $admin->save();

        User::create([
            'name' => 'Store Customer',
            'email' => 'cust@example.com',
            'password' => Hash::make('password'),
        ]);

        $this->assertSame(1, UserResource::getEloquentQuery()->count());
        $this->assertSame('1', UserResource::getNavigationBadge());
    }

    public function test_admin_can_manage_intra_inter_gst_and_delivery_charges(): void
    {
        $product = $this->seedCatalogueProduct();

        $admin = User::create([
            'name' => 'Admin',
            'email' => 'admin2@example.com',
            'password' => Hash::make('password'),
        ]);
        $admin->is_admin = true;
        $admin->save();

        $customer = User::create([
            'name' => 'Buyer',
            'email' => 'buyer@example.com',
            'password' => Hash::make('password'),
        ]);

        $this->actingAs($admin, 'admin');

        \Livewire\Livewire::test(GstSettingsPage::class)
            ->set('data.gst_price_inclusive', '0')
            ->set('data.seller_state', 'Maharashtra')
            ->set('data.seller_gst_tin', '27ABCDE1234F1Z5')
            ->set('data.gst_igst_rate', '12')
            ->set('data.gst_cgst_rate', '6')
            ->set('data.gst_sgst_rate', '6')
            ->set('data.gst_enabled', true)
            ->set('data.gst_intra_enabled', true)
            ->set('data.gst_inter_enabled', true)
            ->call('save')
            ->assertHasNoErrors();

        \Livewire\Livewire::test(DeliveryChargesPage::class)
            ->set('data.delivery_charges_enabled', true)
            ->set('data.intra_shipping_fee', 25)
            ->set('data.intra_free_shipping_threshold', 400)
            ->set('data.inter_shipping_fee', 80)
            ->set('data.inter_free_shipping_threshold', 1000)
            ->call('save')
            ->assertHasNoErrors();

        $shipping = ShippingSetting::where('provider', ShippingSetting::PROVIDER_DELHIVERY)->firstOrFail();
        $this->assertTrue($shipping->delivery_charges_enabled);
        $this->assertSame('27ABCDE1234F1Z5', $shipping->seller_gst_tin);
        $this->assertSame(25, $shipping->intra_shipping_fee);
        $this->assertSame(400, $shipping->intra_free_shipping_threshold);
        $this->assertSame(80, $shipping->inter_shipping_fee);
        $this->assertSame(1000, $shipping->inter_free_shipping_threshold);
        $this->assertSame('Maharashtra', Setting::val('seller_state'));
        $this->assertSame('12', Setting::val('gst_igst_rate'));
        $this->assertSame('6', Setting::val('gst_cgst_rate'));
        $this->assertSame('6', Setting::val('gst_sgst_rate'));
        $this->assertSame('0', Setting::val('gst_price_inclusive'));

        // Also test a product with null gst_rate so global IGST (12%) / CGST (6%) + SGST (6%) apply directly
        $fallbackProduct = Product::create([
            'subcategory_id' => $product->subcategory_id,
            'name' => 'Toor Dal',
            'slug' => 'toor-dal',
            'price' => '200',
            'old_price' => '220',
            'pack_size' => '1 kg',
            'gst_rate' => null,
            'is_active' => true,
        ]);

        // Intra-state order using store CGST 6% + SGST 6% on ₹200 (delivery ₹25) => CGST 12, SGST 12, total 200+24+25 = 249
        $resGlobalIntra = $this->actingAs($customer)->postJson('/checkout/order', [
            'name' => 'Buyer',
            'phone' => '9876543210',
            'address' => '10 Marine Drive',
            'landmark' => 'Near Station',
            'city' => 'Mumbai',
            'state' => 'Maharashtra',
            'pincode' => '400001',
            'payment' => 'cod',
            'items' => [
                ['id' => $fallbackProduct->id, 'qty' => 1, 'unit' => '1 kg'],
            ],
        ])->assertStatus(201);

        $globalIntra = Order::where('order_number', $resGlobalIntra->json('order_number'))->firstOrFail();
        $this->assertSame('intra', $globalIntra->gst_type);
        $this->assertSame(12.0, (float) $globalIntra->cgst_amount);
        $this->assertSame(12.0, (float) $globalIntra->sgst_amount);
        $this->assertSame(25, $globalIntra->delivery_fee);
        $this->assertSame(249, $globalIntra->total_amount);

        // Intra-state order (Maharashtra): subtotal ₹450 >= 400 => ₹0 delivery; GST 5% exclusive on ₹450 => ₹22.50 CGST+SGST => total ₹473
        $resIntra = $this->actingAs($customer)->postJson('/checkout/order', [
            'name' => 'Buyer',
            'phone' => '9876543210',
            'address' => '10 Marine Drive',
            'landmark' => 'Near Station',
            'city' => 'Mumbai',
            'state' => 'Maharashtra',
            'pincode' => '400001',
            'payment' => 'cod',
            'items' => [
                ['id' => $product->id, 'qty' => 1, 'unit' => '500 g'],
            ],
        ])->assertStatus(201);

        $intra = Order::where('order_number', $resIntra->json('order_number'))->firstOrFail();
        $this->assertSame('intra', $intra->gst_type);
        $this->assertSame(0, $intra->delivery_fee);
        $this->assertSame(22.5, (float) $intra->gst_total);
        $this->assertSame(473, $intra->total_amount);

        // Inter-state order (Gujarat != Maharashtra): subtotal ₹450 < 1000 => ₹80 inter-state delivery fee; IGST ₹22.50 => total ₹553
        $resInter = $this->actingAs($customer)->postJson('/checkout/order', [
            'name' => 'Buyer',
            'phone' => '9876543210',
            'address' => '10 Ring Road',
            'landmark' => 'Near Gate',
            'city' => 'Surat',
            'state' => 'Gujarat',
            'pincode' => '395003',
            'payment' => 'cod',
            'items' => [
                ['id' => $product->id, 'qty' => 1, 'unit' => '500 g'],
            ],
        ])->assertStatus(201);

        $inter = Order::where('order_number', $resInter->json('order_number'))->firstOrFail();
        $this->assertSame('inter', $inter->gst_type);
        $this->assertSame(80, $inter->delivery_fee);
        $this->assertSame(22.5, (float) $inter->igst_amount);
        $this->assertSame(553, $inter->total_amount);

        // Verify GST Report page renders intra & inter totals cleanly
        $this->actingAs($admin, 'admin');
        \Livewire\Livewire::test(GstReportPage::class)
            ->assertSee($intra->order_number)
            ->assertSee($inter->order_number)
            ->set('gstFilter', 'intra')
            ->assertSee($intra->order_number)
            ->assertDontSee($inter->order_number);
    }

    public function test_products_page_supports_home_section_view_all_filtering(): void
    {
        $cat = Category::create([
            'name' => 'Masala & Spices',
            'slug' => 'masala-and-spices',
            'type' => Category::TYPE_STORE,
            'is_active' => true,
        ]);

        $sub = Subcategory::create([
            'category_id' => $cat->id,
            'name' => 'Masala & Spices',
            'slug' => 'masala-and-spices',
            'is_active' => true,
        ]);

        $marination = Product::create([
            'subcategory_id' => $sub->id,
            'name' => 'Chicken Marination Masala',
            'slug' => 'chicken-marination-masala',
            'price' => '120',
            'home_sections' => ['marination'],
            'is_active' => true,
        ]);

        $dehydrated = Product::create([
            'subcategory_id' => $sub->id,
            'name' => 'Dehydrated Onion Powder',
            'slug' => 'dehydrated-onion-powder',
            'price' => '150',
            'home_sections' => ['dehydrated'],
            'is_active' => true,
        ]);

        $bestSpices = Product::create([
            'subcategory_id' => $sub->id,
            'name' => 'Kashmiri Red Chilli Powder',
            'slug' => 'kashmiri-red-chilli-powder',
            'price' => '180',
            'home_sections' => ['best_spices'],
            'is_active' => true,
        ]);

        foreach (['marination', 'dehydrated', 'best_spices'] as $sectionKey) {
            $res = $this->get("/products?section={$sectionKey}")
                ->assertOk()
                ->assertInertia(fn ($page) => $page
                    ->component('Products')
                    ->where('initialSection', $sectionKey)
                    ->where('homeSections', Product::HOME_SECTIONS)
                    ->has('products', 3)
                );
        }

        $this->assertSame(['marination'], $marination->toCardArray()['homeSections']);
        $this->assertSame(['dehydrated'], $dehydrated->toCardArray()['homeSections']);
        $this->assertSame(['best_spices'], $bestSpices->toCardArray()['homeSections']);
    }
}
