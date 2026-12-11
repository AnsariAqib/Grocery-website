<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasColumn('order_status_logs', 'email_notified_at')) {
            return;
        }

        Schema::table('order_status_logs', function (Blueprint $table) {
            $table->timestamp('email_notified_at')->nullable()->after('meta');
        });
    }

    public function down(): void
    {
        if (Schema::hasColumn('order_status_logs', 'email_notified_at')) {
            Schema::table('order_status_logs', function (Blueprint $table) {
                $table->dropColumn('email_notified_at');
            });
        }
    }
};

