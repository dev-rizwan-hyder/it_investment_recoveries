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
        Schema::table('repair_entries', function (Blueprint $table) {
            // Add the new columns if they don't exist
            if (!Schema::hasColumn('repair_entries', 'previous_asset_tag_sn')) {
                $table->string('previous_asset_tag_sn')->nullable()->after('serial_number');
            }
            if (!Schema::hasColumn('repair_entries', 'manufacture_serial_number')) {
                $table->string('manufacture_serial_number')->nullable()->after('previous_asset_tag_sn');
            }
            if (!Schema::hasColumn('repair_entries', 'transferred_quantity')) {
                $table->integer('transferred_quantity')->default(0)->after('quantity');
            }
            if (!Schema::hasColumn('repair_entries', 'transferred_weight')) {
                $table->decimal('transferred_weight', 8, 2)->default(0)->after('notes');
            }
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('repair_entries', function (Blueprint $table) {
            if (Schema::hasColumn('repair_entries', 'previous_asset_tag_sn')) {
                $table->dropColumn('previous_asset_tag_sn');
            }
            if (Schema::hasColumn('repair_entries', 'manufacture_serial_number')) {
                $table->dropColumn('manufacture_serial_number');
            }
            if (Schema::hasColumn('repair_entries', 'transferred_quantity')) {
                $table->dropColumn('transferred_quantity');
            }
            if (Schema::hasColumn('repair_entries', 'transferred_weight')) {
                $table->dropColumn('transferred_weight');
            }
        });
    }
};
