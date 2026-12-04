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
        Schema::table('universal_waste_items', function (Blueprint $table) {
            $table->index('status', 'idx_uwi_items_status');
            $table->index('pallet_number', 'idx_uwi_items_pallet_number');
            $table->index('category', 'idx_uwi_items_category');
            $table->index('barcode', 'idx_uwi_items_barcode');
            $table->index('name', 'idx_uwi_items_name');
            $table->index('created_at', 'idx_uwi_items_created_at');
            $table->index('pallet_id', 'idx_uwi_items_pallet_id');
            $table->index(['status', 'created_at'], 'idx_uwi_items_status_created_at');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('universal_waste_items', function (Blueprint $table) {
            $table->dropIndex('idx_uwi_items_status');
            $table->dropIndex('idx_uwi_items_pallet_number');
            $table->dropIndex('idx_uwi_items_category');
            $table->dropIndex('idx_uwi_items_barcode');
            $table->dropIndex('idx_uwi_items_name');
            $table->dropIndex('idx_uwi_items_created_at');
            $table->dropIndex('idx_uwi_items_pallet_id');
            $table->dropIndex('idx_uwi_items_status_created_at');
        });
    }
};
