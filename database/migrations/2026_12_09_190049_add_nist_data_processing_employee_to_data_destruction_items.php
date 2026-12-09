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
        Schema::table('data_destruction_items', function (Blueprint $table) {
            $table->string('nist_data_processing_employee')->nullable()->after('data_destruction_employee');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('data_destruction_items', function (Blueprint $table) {
            $table->dropColumn('nist_data_processing_employee');
        });
    }
};
