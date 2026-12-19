<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('employees', function (Blueprint $table) {
            // Square IDs are case-sensitive; the table's own collation is not.
            $table->string('square_team_member_id')->nullable()->collation('utf8mb4_bin')->unique();
            $table->timestamp('square_synced_at')->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('employees', function (Blueprint $table) {
            $table->dropUnique(['square_team_member_id']);
            $table->dropColumn(['square_team_member_id', 'square_synced_at']);
        });
    }
};
