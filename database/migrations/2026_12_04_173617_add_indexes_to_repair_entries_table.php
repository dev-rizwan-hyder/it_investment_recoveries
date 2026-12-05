<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    private function indexExists(string $table, string $indexName): bool
    {
        if (DB::getDriverName() !== 'mysql') {
            return false;
        }

        return !empty(DB::select("SHOW INDEX FROM `{$table}` WHERE Key_name = ?", [$indexName]));
    }

    /**
     * Run the migrations.
     */
    public function up(): void
    {
        $tableName = 'repair_entries';
        $singleIndexes = [
            'device_type' => ['name' => 'idx_repair_device_type', 'prefix' => 191],
            'serial_number' => ['name' => 'idx_repair_serial_number', 'prefix' => 191],
            'customer_name' => ['name' => 'idx_repair_customer_name', 'prefix' => 191],
            'customer_phone' => ['name' => 'idx_repair_customer_phone', 'prefix' => 191],
            'customer_email' => ['name' => 'idx_repair_customer_email', 'prefix' => 191],
            'technician' => ['name' => 'idx_repair_technician', 'prefix' => 191],
            'item_barcode' => ['name' => 'idx_repair_item_barcode', 'prefix' => 191],
            'created_at' => ['name' => 'idx_repair_created_at', 'prefix' => null],
        ];

        foreach ($singleIndexes as $column => $meta) {
            $indexName = $meta['name'];
            $prefix = $meta['prefix'];
            if (!$this->indexExists($tableName, $indexName)) {
                if ($prefix !== null && DB::getDriverName() === 'mysql') {
                    DB::statement("ALTER TABLE `{$tableName}` ADD INDEX `{$indexName}` (`{$column}`({$prefix}))");
                } else {
                    Schema::table($tableName, function (Blueprint $table) use ($column, $indexName) {
                        $table->index($column, $indexName);
                    });
                }
            }
        }

        if (!$this->indexExists($tableName, 'idx_repair_status_created_at')) {
            Schema::table($tableName, function (Blueprint $table) {
                $table->index(['status', 'created_at'], 'idx_repair_status_created_at');
            });
        }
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
