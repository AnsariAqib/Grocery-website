<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('products', function (Blueprint $table) {
            if (! Schema::hasColumn('products', 'old_price')) {
                $table->string('old_price')->nullable()->after('price');
            }
            if (! Schema::hasColumn('products', 'home_sections')) {
                $table->json('home_sections')->nullable()->after('is_featured');
            }
        });
    }

    public function down(): void
    {
        Schema::table('products', function (Blueprint $table) {
            $table->dropColumn(['old_price', 'home_sections']);
        });
    }
};

