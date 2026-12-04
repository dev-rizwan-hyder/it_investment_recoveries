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
        Schema::table('it_assets_items', function (Blueprint $table) {
            $table->index('status', 'idx_ita_items_status');
            $table->index('pallet_number', 'idx_ita_items_pallet_number');
            $table->index('category', 'idx_ita_items_category');
            $table->index('barcode', 'idx_ita_items_barcode');
            $table->index('serial_number', 'idx_ita_items_serial_number');
            $table->index('name', 'idx_ita_items_name');
            $table->index('brand', 'idx_ita_items_brand');
            $table->index('model', 'idx_ita_items_model');
            $table->index('created_at', 'idx_ita_items_created_at');
            $table->index('pallet_id', 'idx_ita_items_pallet_id');
            $table->index(['status', 'created_at'], 'idx_ita_items_status_created_at');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('it_assets_items', function (Blueprint $table) {
            $table->dropIndex('idx_ita_items_status');
            $table->dropIndex('idx_ita_items_pallet_number');
            $table->dropIndex('idx_ita_items_category');
            $table->dropIndex('idx_ita_items_barcode');
            $table->dropIndex('idx_ita_items_serial_number');
            $table->dropIndex('idx_ita_items_name');
            $table->dropIndex('idx_ita_items_brand');
            $table->dropIndex('idx_ita_items_model');
            $table->dropIndex('idx_ita_items_created_at');
            $table->dropIndex('idx_ita_items_pallet_id');
            $table->dropIndex('idx_ita_items_status_created_at');
        });
    }
};
