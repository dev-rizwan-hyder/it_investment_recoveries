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

    private function addIndexIfMissing(string $table, string $column, string $indexName, ?int $prefixLength = null): void
    {
        if ($this->indexExists($table, $indexName)) {
            return;
        }

        if ($prefixLength !== null && DB::getDriverName() === 'mysql') {
            DB::statement("ALTER TABLE `{$table}` ADD INDEX `{$indexName}` (`{$column}`({$prefixLength}))");
            return;
        }

        Schema::table($table, function (Blueprint $tableBlueprint) use ($column, $indexName) {
            $tableBlueprint->index($column, $indexName);
        });
    }

    public function up(): void
    {
        $entryTables = ['data_destruction_items', 'it_assets_items', 'universal_waste_items'];
        foreach ($entryTables as $t) {
            foreach (['created_at', 'status', 'category', 'barcode'] as $col) {
                $prefix = $col === 'created_at' ? null : 191;
                $this->addIndexIfMissing($t, $col, "idx_{$t}_{$col}", $prefix);
            }
        }

        $this->addIndexIfMissing('shipment_intakes', 'created_at', 'idx_shipment_intakes_created_at');
        $this->addIndexIfMissing('shipment_intakes', 'status', 'idx_shipment_intakes_status', 191);
        $this->addIndexIfMissing('shipment_intakes', 'barcode_number', 'idx_shipment_intakes_barcode_number', 191);
        $this->addIndexIfMissing('shipment_intakes', 'pallet_number', 'idx_shipment_intakes_pallet_number', 191);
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