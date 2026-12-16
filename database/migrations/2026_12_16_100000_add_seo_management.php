<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Everything the admin needs to run the site's SEO without a developer:
 *
 *  - seo_pages: the title, description, keywords, share image and indexing
 *    switch of every public page, editable under SEO -> Page SEO. Blank
 *    fields fall back to the text the site already ships with, so running
 *    this migration changes nothing a visitor or crawler sees.
 *  - seo_redirects: 301/302 redirects for old or renamed URLs.
 *  - products.meta_title / meta_description: a search-result title and
 *    snippet per product, separate from the name and the on-page text.
 */
return new class extends Migration
{
    /** Public pages, in the order the admin list shows them. */
    private const PAGES = [
        ['home', 'Home', '/', 'Home'],
        ['about', 'About Us', '/about', 'About'],
        ['categories', 'Store Categories', '/categories', 'Categories'],
        ['b2b-categories', 'B2B Categories', '/b2b-categories', 'B2bCategories'],
        ['products', 'All Products', '/products', 'Products'],
        ['stores', 'Our Stores', '/stores', 'Stores'],
        ['contact', 'Contact Us', '/contact', 'Contact'],
        ['track-order', 'Track Order', '/track-order', 'TrackOrder'],
        ['privacy-policy', 'Privacy Policy', '/privacy-policy', 'PrivacyPolicy'],
        ['terms-and-conditions', 'Terms & Conditions', '/terms-and-conditions', 'TermsAndConditions'],
        ['return-refund-policy', 'Return & Refund Policy', '/return-refund-policy', 'ReturnRefundPolicy'],
    ];

    public function up(): void
    {
        if (! Schema::hasTable('seo_pages')) {
            Schema::create('seo_pages', function (Blueprint $table) {
                $table->id();
                $table->string('page_key')->unique();
                $table->string('component');
                $table->string('label');
                $table->string('path');
                $table->string('meta_title')->nullable();
                $table->string('meta_description', 500)->nullable();
                $table->string('meta_keywords', 500)->nullable();
                $table->string('og_image')->nullable();
                $table->boolean('noindex')->default(false);
                $table->unsignedInteger('sort_order')->default(0);
                $table->timestamps();
            });
        }

        $now = now();
        foreach (self::PAGES as $index => [$key, $label, $path, $component]) {
            if (DB::table('seo_pages')->where('page_key', $key)->exists()) {
                continue;
            }

            DB::table('seo_pages')->insert([
                'page_key' => $key,
                'component' => $component,
                'label' => $label,
                'path' => $path,
                'noindex' => false,
                'sort_order' => $index,
                'created_at' => $now,
                'updated_at' => $now,
            ]);
        }

        if (! Schema::hasTable('seo_redirects')) {
            Schema::create('seo_redirects', function (Blueprint $table) {
                $table->id();
                $table->string('from_path')->unique();
                $table->string('to_url', 500);
                $table->unsignedSmallInteger('status_code')->default(301);
                $table->boolean('is_active')->default(true);
                $table->unsignedInteger('hits')->default(0);
                $table->timestamp('last_hit_at')->nullable();
                $table->string('note')->nullable();
                $table->timestamps();
            });
        }

        Schema::table('products', function (Blueprint $table) {
            if (! Schema::hasColumn('products', 'meta_title')) {
                $table->string('meta_title')->nullable()->after('slug');
            }
            if (! Schema::hasColumn('products', 'meta_description')) {
                $table->string('meta_description', 500)->nullable()->after('meta_title');
            }
        });
    }

    public function down(): void
    {
        Schema::table('products', function (Blueprint $table) {
            foreach (['meta_title', 'meta_description'] as $column) {
                if (Schema::hasColumn('products', $column)) {
                    $table->dropColumn($column);
                }
            }
        });

        Schema::dropIfExists('seo_redirects');
        Schema::dropIfExists('seo_pages');
    }
};
