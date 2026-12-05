<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        foreach (['ecommerce_items', 'it_assets_items'] as $tbl) {
            Schema::table($tbl, function (Blueprint $table) {
                $table->string('grade')->nullable()->after('condition');
            });
        }
    }

    public function down(): void
    {
        foreach (['ecommerce_items', 'it_assets_items'] as $tbl) {
            Schema::table($tbl, function (Blueprint $table) {
                $table->dropColumn(['grade']);
            });
        }
    }
};
