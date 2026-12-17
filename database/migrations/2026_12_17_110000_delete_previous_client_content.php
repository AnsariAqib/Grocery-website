<?php

use App\Models\Setting;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Permanently deletes the content this site inherited from the project it
 * was copied from (Jay Tulsi Agency / Vinayak Stores / Kalptaru, Surat):
 * their stores, leadership team, gallery, client and FMCG brand logos,
 * distributor certificates, stats, USP cards, supermarket promotions and
 * popups, and the home category panels.
 *
 * Rows are deleted by id, as found in the production database on
 * 2026-12-16, so anything added since is left alone. The 2026_12_16_110000
 * migration had only switched these rows off.
 *
 * Also blanks the contact settings that still held that business's phone
 * numbers and email. Until VIZORA's own are entered under Site Settings,
 * inquiries are saved without opening WhatsApp.
 */
return new class extends Migration
{
    private const ROWS = [
        'stores' => [1, 2, 3, 4, 5, 6],
        'leaders' => [1, 2, 3, 4, 5, 6, 7, 8, 9, 10, 11, 12],
        'gallery_images' => [1, 2, 3, 4],
        'logos' => [1, 2, 3, 4, 5, 6, 7, 8, 9, 10, 11, 12, 13, 14],
        'certificates' => [1, 2, 3, 4, 5],
        'stats' => [1, 2, 3, 4, 5],
        'usp_cards' => [1, 2, 3, 4, 5, 6],
        'promotions' => [1, 2, 3, 4, 5, 6, 7, 8, 9, 10, 11, 12, 13, 14, 15, 16],
        'promo_popups' => [1, 2, 3],
        'category_panels' => [1, 2],
    ];

    /** Setting => the old business's value; cleared only while it still holds it. */
    private const SETTINGS = [
        'phone_primary' => '9879197739',
        'phone_secondary' => '9090081417',
        'email_secondary' => 'navdeepk97@gmail.com',
    ];

    public function up(): void
    {
        foreach (self::ROWS as $table => $ids) {
            if (Schema::hasTable($table)) {
                DB::table($table)->whereIn('id', $ids)->delete();
            }
        }

        if (Schema::hasTable('settings')) {
            foreach (self::SETTINGS as $key => $old) {
                DB::table('settings')
                    ->where('key', $key)
                    ->whereRaw('TRIM(value) = ?', [$old])
                    ->update(['value' => '', 'updated_at' => now()]);
            }

            Setting::forgetCache();
        }
    }

    public function down(): void
    {
        // A deletion cannot be undone here; restore from a database backup.
    }
};
