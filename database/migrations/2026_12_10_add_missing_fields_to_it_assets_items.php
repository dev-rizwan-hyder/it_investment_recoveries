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
        if (!Schema::hasTable('it_assets_items')) {
            return;
        }

        Schema::table('it_assets_items', function (Blueprint $table) {
            // Add missing fields if they don't exist
            if (!Schema::hasColumn('it_assets_items', 'previous_asset_tag_sn')) {
                $table->string('previous_asset_tag_sn')->nullable()->after('serial_number');
            }
            if (!Schema::hasColumn('it_assets_items', 'manufacture_serial_number')) {
                $table->string('manufacture_serial_number')->nullable()->after('previous_asset_tag_sn');
            }
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        if (!Schema::hasTable('it_assets_items')) {
            return;
        }

        Schema::table('it_assets_items', function (Blueprint $table) {
            if (Schema::hasColumn('it_assets_items', 'previous_asset_tag_sn')) {
                $table->dropColumn('previous_asset_tag_sn');
            }
            if (Schema::hasColumn('it_assets_items', 'manufacture_serial_number')) {
                $table->dropColumn('manufacture_serial_number');
            }
        });
    }
};
