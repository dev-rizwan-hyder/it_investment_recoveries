<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('attendances', function (Blueprint $table) {
            $table->string('source', 20)->default('manual')->after('attendance');
            $table->timestamp('manually_edited_at')->nullable()->after('source');
            $table->timestamp('square_synced_at')->nullable()->after('manually_edited_at');
            $table->timestamp('square_conflict_at')->nullable()->after('square_synced_at');
        });
    }

    public function down(): void
    {
        Schema::table('attendances', function (Blueprint $table) {
            $table->dropColumn(['source', 'manually_edited_at', 'square_synced_at', 'square_conflict_at']);
        });
    }
};
