<?php

use App\Models\Setting;
use App\Support\Seo;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * The storefront's admin-editable text still came from the grocery template
 * the site was built on ("Fresh from Local Farmers", "Everything Your Home
 * Needs", a "Fresh Groceries" default title). VIZORA sells spices and masalas.
 *
 * Each value is replaced only while it still holds the template's exact
 * text, so anything the admin has already rewritten is left alone.
 */
return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('settings')) {
            $settings = [
                'seo_default_title' => ['Fresh Groceries & Pure Spices | Home - VIZORA FOODS', Seo::DEFAULT_TITLE],
                'brand_tagline' => ['Fresh • Local • Organic', 'Crafted for Flavour'],
                'announcement_item_1' => ['Fresh from Local Farmers', 'Premium Quality Spices'],
                'announcement_item_2' => ['Naturally Grown', 'Hygienically Packed'],
                'announcement_item_3' => ['Farm to Home', 'Delivered to Your Door'],
            ];

            foreach ($settings as $key => [$old, $new]) {
                // Several of these were saved with a trailing space.
                DB::table('settings')
                    ->where('key', $key)
                    ->whereRaw('TRIM(value) = ?', [$old])
                    ->update(['value' => $new, 'updated_at' => now()]);
            }

            Setting::forgetCache();
        }

        if (Schema::hasTable('category_banners')) {
            DB::table('category_banners')
                ->where('type', 'store')
                ->where('subtitle', 'Groceries, fresh produce, personal care and home essentials across every aisle of our supermarkets.')
                ->update([
                    'title' => 'Masalas For',
                    'highlight' => 'Every Kitchen',
                    'subtitle' => 'Marination masalas, dehydrated vegetable powders and everyday spices — carefully selected and hygienically packed.',
                    'updated_at' => now(),
                ]);

            DB::table('category_banners')
                ->where('type', 'b2b')
                ->where('subtitle', 'Canteen, housekeeping, office and industrial consumables — quoted with GST pricing and delivered to your site.')
                ->update([
                    'badge_text' => 'Bulk Supply',
                    'subtitle' => 'Bulk marination masalas, vegetable powders and spices for restaurants, caterers and retailers — quoted with GST pricing.',
                    'updated_at' => now(),
                ]);
        }
    }

    public function down(): void
    {
        // Not reversed: the old text described a different business.
    }
};
