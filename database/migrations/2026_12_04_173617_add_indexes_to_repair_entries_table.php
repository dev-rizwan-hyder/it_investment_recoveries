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
            // Indexes that don't already exist
            $table->index('device_type', 'idx_repair_device_type');
            $table->index('serial_number', 'idx_repair_serial_number');
            $table->index('customer_name', 'idx_repair_customer_name');
            $table->index('customer_phone', 'idx_repair_customer_phone');
            $table->index('customer_email', 'idx_repair_customer_email');
            $table->index('technician', 'idx_repair_technician');
            $table->index('item_barcode', 'idx_repair_item_barcode');
            $table->index('created_at', 'idx_repair_created_at');
            $table->index(['status', 'created_at'], 'idx_repair_status_created_at');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('repair_entries', function (Blueprint $table) {
            $table->dropIndex('idx_repair_device_type');
            $table->dropIndex('idx_repair_serial_number');
            $table->dropIndex('idx_repair_customer_name');
            $table->dropIndex('idx_repair_customer_phone');
            $table->dropIndex('idx_repair_customer_email');
            $table->dropIndex('idx_repair_technician');
            $table->dropIndex('idx_repair_item_barcode');
            $table->dropIndex('idx_repair_created_at');
            $table->dropIndex('idx_repair_status_created_at');
        });
    }
};
