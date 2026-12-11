<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('shipping_settings')) {
            Schema::create('shipping_settings', function (Blueprint $table) {
                $table->id();
                $table->string('provider', 50)->unique()->default('delhivery');
                $table->text('api_token_encrypted')->nullable();
                $table->string('api_token_last4', 8)->nullable();
                $table->string('mode', 20)->default('staging'); // staging | production
                $table->string('pickup_location_name', 120)->nullable();
                $table->text('pickup_address')->nullable();
                $table->string('pickup_city', 100)->nullable();
                $table->string('pickup_state', 100)->nullable();
                $table->string('pickup_pin', 20)->nullable();
                $table->string('pickup_phone', 30)->nullable();
                $table->string('seller_name', 120)->nullable();
                $table->string('seller_gst_tin', 30)->nullable();
                $table->unsignedInteger('default_weight_grams')->default(500);
                $table->string('webhook_token', 100)->nullable();
                $table->boolean('is_active')->default(false);
                $table->foreignId('updated_by')->nullable()->constrained('users')->nullOnDelete();
                $table->timestamps();
            });
        }

        if (! Schema::hasTable('shipping_setting_audit_logs')) {
            Schema::create('shipping_setting_audit_logs', function (Blueprint $table) {
                $table->id();
                $table->foreignId('user_id')->nullable()->constrained('users')->nullOnDelete();
                $table->string('provider', 50)->default('delhivery');
                $table->string('action', 50);
                $table->json('changes')->nullable();
                $table->string('ip_address', 45)->nullable();
                $table->text('user_agent')->nullable();
                $table->timestamp('created_at')->useCurrent();
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('shipping_setting_audit_logs');
        Schema::dropIfExists('shipping_settings');
    }
};

