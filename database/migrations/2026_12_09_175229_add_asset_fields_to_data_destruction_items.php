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
        Schema::table('data_destruction_items', function (Blueprint $table) {
            if (!Schema::hasColumn('data_destruction_items', 'previous_asset_tag')) {
                $table->string('previous_asset_tag')->nullable()->after('serial_number');
            }
            if (!Schema::hasColumn('data_destruction_items', 'manufacture_serial')) {
                $table->string('manufacture_serial')->nullable()->after('previous_asset_tag');
            }
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('data_destruction_items', function (Blueprint $table) {
            if (Schema::hasColumn('data_destruction_items', 'previous_asset_tag')) {
                $table->dropColumn('previous_asset_tag');
            }
            if (Schema::hasColumn('data_destruction_items', 'manufacture_serial')) {
                $table->dropColumn('manufacture_serial');
            }
        });
    }
};
