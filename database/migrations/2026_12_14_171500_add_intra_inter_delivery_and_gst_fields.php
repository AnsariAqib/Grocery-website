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
            if (! Schema::hasColumn('shipping_settings', 'delivery_charges_enabled')) {
                $table->boolean('delivery_charges_enabled')->default(true)->after('free_shipping_threshold');
            }
            if (! Schema::hasColumn('shipping_settings', 'intra_shipping_fee')) {
                $table->unsignedInteger('intra_shipping_fee')->nullable()->after('delivery_charges_enabled');
            }
            if (! Schema::hasColumn('shipping_settings', 'intra_free_shipping_threshold')) {
                $table->unsignedInteger('intra_free_shipping_threshold')->nullable()->after('intra_shipping_fee');
            }
            if (! Schema::hasColumn('shipping_settings', 'inter_shipping_fee')) {
                $table->unsignedInteger('inter_shipping_fee')->nullable()->after('intra_free_shipping_threshold');
            }
            if (! Schema::hasColumn('shipping_settings', 'inter_free_shipping_threshold')) {
                $table->unsignedInteger('inter_free_shipping_threshold')->nullable()->after('inter_shipping_fee');
            }
        });

        $settings = [
            ['tax', 'gst_intra_enabled', '1', 'boolean', 'Enable Intra-State GST (CGST + SGST)', 'Apply CGST + SGST when customer state matches Seller State.'],
            ['tax', 'gst_inter_enabled', '1', 'boolean', 'Enable Inter-State GST (IGST)', 'Apply IGST when customer state differs from Seller State.'],
            ['tax', 'seller_state', '', 'text', 'Seller Origin State', 'Origin state used to classify Intra-State vs Inter-State orders (falls back to Delhivery Pickup State if blank).'],
        ];

        foreach ($settings as $i => [$group, $key, $value, $type, $label, $help]) {
            Setting::firstOrCreate(
                ['key' => $key],
                compact('group', 'value', 'type', 'label', 'help') + ['sort_order' => 110 + $i]
            );
        }
        Setting::forgetCache();
    }

    public function down(): void
    {
        Schema::table('shipping_settings', function (Blueprint $table) {
            $cols = array_filter([
                'delivery_charges_enabled',
                'intra_shipping_fee',
                'intra_free_shipping_threshold',
                'inter_shipping_fee',
                'inter_free_shipping_threshold',
            ], fn (string $col) => Schema::hasColumn('shipping_settings', $col));

            if ($cols !== []) {
                $table->dropColumn($cols);
            }
        });
    }
};
