<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('payment_settings')) {
            Schema::create('payment_settings', function (Blueprint $table) {
                $table->id();
                $table->string('provider', 50)->unique()->default('razorpay');
                $table->string('key_id', 100)->nullable();
                $table->text('key_secret_encrypted')->nullable();
                $table->string('key_secret_last4', 8)->nullable();
                $table->string('mode', 10)->default('test'); // test | live
                $table->boolean('is_active')->default(false);
                $table->foreignId('updated_by')->nullable()->constrained('users')->nullOnDelete();
                $table->timestamps();
            });
        }

        if (! Schema::hasTable('payment_setting_audit_logs')) {
            Schema::create('payment_setting_audit_logs', function (Blueprint $table) {
                $table->id();
                $table->foreignId('user_id')->nullable()->constrained('users')->nullOnDelete();
                $table->string('provider', 50)->default('razorpay');
                $table->string('action', 50); // updated | test_connection
                $table->json('changes')->nullable();
                $table->string('ip_address', 45)->nullable();
                $table->text('user_agent')->nullable();
                $table->timestamp('created_at')->useCurrent();
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('payment_setting_audit_logs');
        Schema::dropIfExists('payment_settings');
    }
};
