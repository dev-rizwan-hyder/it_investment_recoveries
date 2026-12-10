<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::table('refurbishing_items', function (Blueprint $table) {
            $table->text('ebay_link')->nullable()->after('photos_paths');
            $table->text('website_link')->nullable()->after('ebay_link');
            $table->text('social_media_1')->nullable()->after('website_link');
            $table->text('social_media_2')->nullable()->after('social_media_1');
            $table->text('social_media_3')->nullable()->after('social_media_2');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('refurbishing_items', function (Blueprint $table) {
            $table->dropColumn(['ebay_link', 'website_link', 'social_media_1', 'social_media_2', 'social_media_3']);
        });
    }
};
