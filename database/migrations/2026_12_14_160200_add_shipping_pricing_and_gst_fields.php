<?php

use App\Models\Setting;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('shipping_settings', function (Blueprint $table) {
            $table->unsignedInteger('shipping_fee')->default(20)->after('default_weight_grams');
            $table->unsignedInteger('free_shipping_threshold')->nullable()->default(499)->after('shipping_fee');
        });

        Schema::table('products', function (Blueprint $table) {
            $table->decimal('gst_rate', 5, 2)->nullable()->after('price_on_request');
        });

        Schema::table('orders', function (Blueprint $table) {
            $table->string('seller_state', 100)->nullable()->after('state');
            $table->string('gst_type', 10)->default('none')->after('coupon_discount'); // intra | inter | none
            $table->decimal('gst_rate', 5, 2)->default(0)->after('gst_type');
            $table->decimal('taxable_amount', 10, 2)->default(0)->after('gst_rate');
            $table->decimal('cgst_amount', 10, 2)->default(0)->after('taxable_amount');
            $table->decimal('sgst_amount', 10, 2)->default(0)->after('cgst_amount');
            $table->decimal('igst_amount', 10, 2)->default(0)->after('sgst_amount');
            $table->decimal('gst_total', 10, 2)->default(0)->after('igst_amount');
        });

        $taxSettings = [
            ['tax', 'gst_enabled', '1', 'boolean', 'Enable GST Calculation', 'Calculate CGST/SGST (intra-state) and IGST (inter-state) on orders and invoices.'],
            ['tax', 'gst_default_rate', '5', 'text', 'Default GST Rate (%)', 'Default GST percentage applied to products without a product-level GST rate (e.g. 5, 12, 18).'],
            ['tax', 'gst_price_inclusive', '1', 'boolean', 'Prices Include GST', 'If enabled, product prices already include GST (extracted on invoice). If disabled, GST is added on top at checkout.'],
        ];

        foreach ($taxSettings as $i => [$group, $key, $value, $type, $label, $help]) {
            Setting::updateOrCreate(
                ['key' => $key],
                compact('group', 'value', 'type', 'label', 'help') + ['sort_order' => 100 + $i]
            );
        }
        Setting::forgetCache();
    }

    public function down(): void
    {
        Schema::table('orders', function (Blueprint $table) {
            $table->dropColumn([
                'seller_state',
                'gst_type',
                'gst_rate',
                'taxable_amount',
                'cgst_amount',
                'sgst_amount',
                'igst_amount',
                'gst_total',
            ]);
        });

        Schema::table('products', function (Blueprint $table) {
            $table->dropColumn('gst_rate');
        });

        Schema::table('shipping_settings', function (Blueprint $table) {
            $table->dropColumn(['shipping_fee', 'free_shipping_threshold']);
        });
    }
};
