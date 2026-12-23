<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (!Schema::hasTable('it_assets_items')) {
            return;
        }

        Schema::table('it_assets_items', function (Blueprint $table) {
            if (!Schema::hasColumn('it_assets_items', 'it_assets_processing_employee')) {
                $table->string('it_assets_processing_employee')->nullable()->after('it_assets_employee');
            }
        });
    }

    public function down(): void
    {
        if (!Schema::hasTable('it_assets_items')) {
            return;
        }

        Schema::table('it_assets_items', function (Blueprint $table) {
            if (Schema::hasColumn('it_assets_items', 'it_assets_processing_employee')) {
                $table->dropColumn('it_assets_processing_employee');
            }
        });
    }
};
