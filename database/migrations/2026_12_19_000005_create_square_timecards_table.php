<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('square_timecards', function (Blueprint $table) {
            $table->id();
            $table->string('square_timecard_id', 191)->collation('utf8mb4_bin')->unique();
            $table->foreignId('employee_id')->nullable()->constrained('employees')->nullOnDelete();
            $table->foreignId('attendance_id')->nullable()->constrained('attendances')->nullOnDelete();
            $table->string('square_team_member_id', 191)->collation('utf8mb4_bin')->index();
            $table->string('square_location_id')->nullable();
            $table->date('attendance_date')->nullable()->index();
            $table->string('status', 20)->default('OPEN');
            $table->timestamp('start_at')->nullable();
            $table->timestamp('end_at')->nullable();
            $table->json('breaks')->nullable();
            $table->integer('hourly_rate_cents')->nullable();
            $table->string('hourly_rate_currency', 3)->nullable();
            $table->string('job_title')->nullable();
            $table->integer('square_version')->nullable();
            $table->timestamp('square_synced_at')->nullable();
            $table->softDeletes();
            $table->timestamps();

            $table->index(['employee_id', 'attendance_date']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('square_timecards');
    }
};
