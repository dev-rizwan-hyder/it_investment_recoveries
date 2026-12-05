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
        $tableName = 'it_assets_items';
        $singleIndexes = [
            'status' => ['name' => 'idx_ita_items_status', 'prefix' => 191],
            'pallet_number' => ['name' => 'idx_ita_items_pallet_number', 'prefix' => 191],
            'category' => ['name' => 'idx_ita_items_category', 'prefix' => 191],
            'barcode' => ['name' => 'idx_ita_items_barcode', 'prefix' => 191],
            'serial_number' => ['name' => 'idx_ita_items_serial_number', 'prefix' => 191],
            'name' => ['name' => 'idx_ita_items_name', 'prefix' => 191],
            'brand' => ['name' => 'idx_ita_items_brand', 'prefix' => 191],
            'model' => ['name' => 'idx_ita_items_model', 'prefix' => 191],
            'created_at' => ['name' => 'idx_ita_items_created_at', 'prefix' => null],
            'pallet_id' => ['name' => 'idx_ita_items_pallet_id', 'prefix' => null],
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

        if (!$this->indexExists($tableName, 'idx_ita_items_status_created_at')) {
            Schema::table($tableName, function (Blueprint $table) {
                $table->index(['status', 'created_at'], 'idx_ita_items_status_created_at');
            });
        }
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
