<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('square_webhook_events', function (Blueprint $table) {
            $table->id();
            $table->string('event_id', 191)->collation('utf8mb4_bin')->unique();
            $table->string('event_type');
            $table->timestamp('received_at');
            $table->timestamp('processed_at')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('square_webhook_events');
    }
};
