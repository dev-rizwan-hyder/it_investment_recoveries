<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        $entryTables = ['data_destruction_items', 'it_assets_items', 'universal_waste_items'];
        foreach ($entryTables as $t) {
            Schema::table($t, function (Blueprint $table) use ($t) {
                $table->index('created_at', "idx_{$t}_created_at");
                $table->index('status', "idx_{$t}_status");
                $table->index('category', "idx_{$t}_category");
                $table->index('barcode', "idx_{$t}_barcode");
            });
        }

        Schema::table('shipment_intakes', function (Blueprint $table) {
            $table->index('created_at', 'idx_shipment_intakes_created_at');
            $table->index('status', 'idx_shipment_intakes_status');
            $table->index('barcode_number', 'idx_shipment_intakes_barcode_number');
            $table->index('pallet_number', 'idx_shipment_intakes_pallet_number');
        });
    }

    public function down(): void
    {
        $entryTables = ['data_destruction_items', 'it_assets_items', 'universal_waste_items'];
        foreach ($entryTables as $t) {
            Schema::table($t, function (Blueprint $table) use ($t) {
                $table->dropIndex("idx_{$t}_created_at");
                $table->dropIndex("idx_{$t}_status");
                $table->dropIndex("idx_{$t}_category");
                $table->dropIndex("idx_{$t}_barcode");
            });
        }

        Schema::table('shipment_intakes', function (Blueprint $table) {
            $table->dropIndex('idx_shipment_intakes_created_at');
            $table->dropIndex('idx_shipment_intakes_status');
            $table->dropIndex('idx_shipment_intakes_barcode_number');
            $table->dropIndex('idx_shipment_intakes_pallet_number');
        });
    }
};