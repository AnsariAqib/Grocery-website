<?php

use App\Models\Setting;
use App\Support\Seo;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * This site was built from another client's project (Jay Tulsi Agency /
 * Vinayak Stores / Kalptaru, Surat). Their demo content was seeded into the
 * live database and several of the admin sections that hold it are switched
 * off, so it could not be removed from the panel.
 *
 * Rows are switched off (is_active = 0), not deleted, so nothing is lost if
 * one turns out to be wanted. Settings are only touched while they still hold
 * the exact value that came from the old seeder — anything the admin has
 * since typed in is left alone.
 */
return new class extends Migration
{
    /** Names and places that only ever belonged to the previous client. */
    private const PATTERNS = ['%jay tulsi%', '%vinayak%', '%kalptaru%', '%hazira%', '%icchapore%', '%kavas%', '%amns%'];

    public function up(): void
    {
        $this->deactivate('stores', ['name', 'address']);
        $this->deactivate('gallery_images', ['title', 'caption']);
        $this->deactivate('promo_popups', ['title', 'body']);
        $this->deactivate('testimonials', ['quote']);

        // The whole leadership team was the previous client's family, and the
        // section has no screen in the admin and no place on the site.
        if (Schema::hasTable('leaders')) {
            DB::table('leaders')->update(['is_active' => false]);
        }

        if (Schema::hasTable('usp_cards')) {
            DB::table('usp_cards')
                ->where('description', 'Doorstep delivery across Surat and the Hazira industrial belt.')
                ->update(['description' => 'Fast, reliable doorstep delivery.']);
        }

        if (Schema::hasTable('settings')) {
            $this->replaceSetting('business_established', '1984', '');
            $this->replaceSetting('address_full', 'GF01, AMNS Shopping Complex, AMNS Township, Hazira, Surat - 394270', '');
            $this->replaceSetting('address_footer', 'Surat, India', 'India');
            $this->replaceSetting(
                'footer_tagline',
                'Retail Supermarket & B2B Supply Company delivering quality products and reliable solutions across our stores and business network.',
                'Premium spices, masala powders and marinades — carefully selected, hygienically packed and delivered to your door.'
            );

            DB::table('settings')
                ->where('key', 'seo_default_description')
                ->where('value', 'like', '%since 1984%')
                ->update(['value' => Seo::DEFAULT_DESCRIPTION, 'updated_at' => now()]);

            Setting::forgetCache();
        }
    }

    public function down(): void
    {
        // Deliberately not reversed: the old content belongs to another
        // business. Switched-off rows can be turned back on individually.
    }

    /**
     * @param  array<int, string>  $columns
     */
    private function deactivate(string $table, array $columns): void
    {
        if (! Schema::hasTable($table)) {
            return;
        }

        $columns = array_values(array_filter($columns, fn (string $column) => Schema::hasColumn($table, $column)));

        if ($columns === []) {
            return;
        }

        DB::table($table)
            ->where(function ($query) use ($columns) {
                foreach ($columns as $column) {
                    foreach (self::PATTERNS as $pattern) {
                        $query->orWhereRaw('LOWER('.$column.') LIKE ?', [$pattern]);
                    }
                }
            })
            ->update(['is_active' => false]);
    }

    private function replaceSetting(string $key, string $old, string $new): void
    {
        DB::table('settings')
            ->where('key', $key)
            ->where('value', $old)
            ->update(['value' => $new, 'updated_at' => now()]);
    }
};
