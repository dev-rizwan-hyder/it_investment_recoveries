<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/** Changes no rows. Stops, without altering anything, if attendance points to employees that don't exist. */
return new class extends Migration
{
    public function up(): void
    {
        // Trashed employees still have a row, so their attendance is not orphaned.
        $orphans = DB::table('attendances as a')
            ->leftJoin('employees as e', 'e.id', '=', 'a.employee_id')
            ->whereNull('e.id')
            ->orderBy('a.id')
            ->pluck('a.id');

        if ($orphans->isNotEmpty()) {
            throw new RuntimeException(
                "Cannot add the foreign key: {$orphans->count()} attendance row(s) have no employee. "
                .'Attendance ids: '.$orphans->take(50)->implode(', ').'. Nothing was changed.'
            );
        }

        Schema::table('attendances', function (Blueprint $table) {
            $table->foreign('employee_id')->references('id')->on('employees')->restrictOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('attendances', function (Blueprint $table) {
            $table->dropForeign(['employee_id']);
        });
    }
};
