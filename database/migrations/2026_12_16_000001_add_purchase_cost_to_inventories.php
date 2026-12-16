<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('inventories', function (Blueprint $table) {
            $table->decimal('purchase_cost_percent', 8, 2)->nullable()->after('price');
            $table->decimal('purchase_cost', 12, 2)->nullable()->after('purchase_cost_percent');
        });
    }

    public function down(): void
    {
        Schema::table('inventories', function (Blueprint $table) {
            $table->dropColumn(['purchase_cost_percent', 'purchase_cost']);
        });
    }
};
