<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('orders', function (Blueprint $table) {
            if (! Schema::hasColumn('orders', 'awb_number')) {
                $table->string('awb_number', 64)->nullable()->after('status')->index();
            }
            if (! Schema::hasColumn('orders', 'courier_name')) {
                $table->string('courier_name', 40)->nullable()->default('delhivery')->after('awb_number');
            }
            if (! Schema::hasColumn('orders', 'delhivery_status')) {
                $table->string('delhivery_status', 80)->nullable()->after('courier_name');
            }
            if (! Schema::hasColumn('orders', 'delhivery_status_type')) {
                $table->string('delhivery_status_type', 20)->nullable()->after('delhivery_status');
            }
            if (! Schema::hasColumn('orders', 'delhivery_location')) {
                $table->string('delhivery_location', 191)->nullable()->after('delhivery_status_type');
            }
            if (! Schema::hasColumn('orders', 'tracking_scans')) {
                $table->json('tracking_scans')->nullable()->after('delhivery_location');
            }
            if (! Schema::hasColumn('orders', 'shipment_error')) {
                $table->text('shipment_error')->nullable()->after('tracking_scans');
            }
            if (! Schema::hasColumn('orders', 'packed_at')) {
                $table->timestamp('packed_at')->nullable()->after('confirmed_at');
            }
            if (! Schema::hasColumn('orders', 'shipped_at')) {
                $table->timestamp('shipped_at')->nullable()->after('packed_at');
            }
            if (! Schema::hasColumn('orders', 'delivered_at')) {
                $table->timestamp('delivered_at')->nullable()->after('shipped_at');
            }
            if (! Schema::hasColumn('orders', 'last_tracked_at')) {
                $table->timestamp('last_tracked_at')->nullable()->after('cancelled_at')->index();
            }
        });
    }

    public function down(): void
    {
        Schema::table('orders', function (Blueprint $table) {
            $cols = array_filter([
                'awb_number',
                'courier_name',
                'delhivery_status',
                'delhivery_status_type',
                'delhivery_location',
                'tracking_scans',
                'shipment_error',
                'packed_at',
                'shipped_at',
                'delivered_at',
                'last_tracked_at',
            ], fn (string $c) => Schema::hasColumn('orders', $c));

            if ($cols !== []) {
                $table->dropColumn($cols);
            }
        });
    }
};

