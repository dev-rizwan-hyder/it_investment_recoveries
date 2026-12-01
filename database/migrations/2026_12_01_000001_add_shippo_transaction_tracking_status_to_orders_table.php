<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Add Shippo transaction & tracking status columns to orders table.
     *
     * Existing columns are reused:
     *   shippo_transaction_id, label_url, tracking_number, carrier
     *
     * Only missing columns are added to avoid duplicate column errors
     * on databases where they were already added manually.
     */
    public function up(): void
    {
        if (! Schema::hasTable('orders')) {
            return;
        }

        Schema::table('orders', function (Blueprint $table) {
            if (! Schema::hasColumn('orders', 'shippo_transaction_status')) {
                $table->string('shippo_transaction_status')->nullable()
                    ->after('shippo_transaction_id');
            }
            if (! Schema::hasColumn('orders', 'shippo_tracking_status')) {
                $table->string('shippo_tracking_status')->nullable()
                    ->after('shippo_transaction_status');
            }
            if (! Schema::hasColumn('orders', 'shippo_tracking_url')) {
                $table->string('shippo_tracking_url')->nullable()
                    ->after('shippo_tracking_status');
            }
            if (! Schema::hasColumn('orders', 'shippo_transaction_messages')) {
                $table->json('shippo_transaction_messages')->nullable()
                    ->after('shippo_tracking_url');
            }
            if (! Schema::hasColumn('orders', 'shippo_last_synced_at')) {
                $table->timestamp('shippo_last_synced_at')->nullable()
                    ->after('shippo_transaction_messages');
            }
        });
    }

    public function down(): void
    {
        if (! Schema::hasTable('orders')) {
            return;
        }

        Schema::table('orders', function (Blueprint $table) {
            $columns = [
                'shippo_transaction_status',
                'shippo_tracking_status',
                'shippo_tracking_url',
                'shippo_transaction_messages',
                'shippo_last_synced_at',
            ];

            foreach ($columns as $column) {
                if (Schema::hasColumn('orders', $column)) {
                    $table->dropColumn($column);
                }
            }
        });
    }
};
