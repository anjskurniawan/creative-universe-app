<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::create('conversation_broadcasts', function (Blueprint $table) {
            $table->foreignId('message_id')->primary()->constrained('messages')->cascadeOnDelete();
            $table->foreignId('conversation_id')->constrained('conversations')->cascadeOnDelete();
            $table->unsignedSmallInteger('attempts')->default(0);
            $table->string('status', 20)->default('pending');
            $table->timestamp('next_attempt_at');
            $table->timestamp('last_failed_at')->nullable();
            $table->index(['status', 'next_attempt_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('conversation_broadcasts');
    }
};
