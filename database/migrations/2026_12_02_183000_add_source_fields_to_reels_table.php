<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('reels', function (Blueprint $table) {
            $table->string('source_type', 20)->default('youtube')->after('title');
            $table->string('youtube_url')->nullable()->change();
            $table->string('instagram_url')->nullable()->after('youtube_url');
            $table->string('video_file')->nullable()->after('instagram_url');
        });
    }

    public function down(): void
    {
        Schema::table('reels', function (Blueprint $table) {
            $table->dropColumn(['source_type', 'instagram_url', 'video_file']);
        });
    }
};

