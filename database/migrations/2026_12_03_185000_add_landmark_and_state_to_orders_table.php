<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('orders', function (Blueprint $table) {
            if (! Schema::hasColumn('orders', 'landmark')) {
                $table->string('landmark', 255)->nullable()->after('address');
            }
            if (! Schema::hasColumn('orders', 'state')) {
                $table->string('state', 100)->nullable()->after('city');
            }
        });
    }

    public function down(): void
    {
        Schema::table('orders', function (Blueprint $table) {
            $cols = array_filter(['landmark', 'state'], fn (string $c) => Schema::hasColumn('orders', $c));
            if ($cols !== []) {
                $table->dropColumn($cols);
            }
        });
    }
};

