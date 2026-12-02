<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        foreach (['refurbishing_items', 'ecommerce_items'] as $t) {
            Schema::table($t, function (Blueprint $table) {
                $table->decimal('parcel_length', 8, 2)->nullable()->after('weight');
                $table->decimal('parcel_width', 8, 2)->nullable()->after('parcel_length');
                $table->decimal('parcel_height', 8, 2)->nullable()->after('parcel_width');
                $table->decimal('parcel_weight', 8, 2)->nullable()->after('parcel_height');
            });
        }
    }

    public function down(): void
    {
        foreach (['refurbishing_items', 'ecommerce_items'] as $t) {
            Schema::table($t, function (Blueprint $table) {
                $table->dropColumn(['parcel_length', 'parcel_width', 'parcel_height', 'parcel_weight']);
            });
        }
    }
};