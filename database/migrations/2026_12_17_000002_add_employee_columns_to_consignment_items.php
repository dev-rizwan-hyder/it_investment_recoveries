<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('consignment_items', function (Blueprint $table) {
            $table->string('ecommerce_employee')->nullable()->after('consignment_employee');
            $table->string('refurbishing_employee')->nullable()->after('ecommerce_employee');
            $table->string('universal_waste_employee')->nullable()->after('refurbishing_employee');
            $table->string('data_destruction_employee')->nullable()->after('universal_waste_employee');
            $table->string('nist_data_processing_employee')->nullable()->after('data_destruction_employee');
        });
    }

    public function down(): void
    {
        Schema::table('consignment_items', function (Blueprint $table) {
            $table->dropColumn(['ecommerce_employee', 'refurbishing_employee', 'universal_waste_employee', 'data_destruction_employee', 'nist_data_processing_employee']);
        });
    }
};
