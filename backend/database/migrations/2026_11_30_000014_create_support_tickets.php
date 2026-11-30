<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::create('support_tickets', function (Blueprint $table) {
            $table->id();
            $table->foreignId('reporter_user_id')->constrained('users');
            $table->string('client_request_id', 36);
            $table->string('module_code', 60);
            $table->string('summary', 200);
            $table->text('description');
            $table->text('reproduction_steps')->nullable();
            $table->string('status', 30)->default('open');
            $table->foreignId('assignee_user_id')->nullable()->constrained('users');
            $table->foreignId('conversation_id')->nullable()->unique()->constrained('conversations');
            $table->timestamps();
            $table->timestamp('resolved_at')->nullable();
            $table->unique(['reporter_user_id', 'client_request_id']);
            $table->index(['status', 'id']);
        });

        Schema::create('support_ticket_events', function (Blueprint $table) {
            $table->id();
            $table->foreignId('ticket_id')->constrained('support_tickets');
            $table->foreignId('actor_user_id')->constrained('users');
            $table->string('previous_status', 30)->nullable();
            $table->string('new_status', 30);
            $table->text('note')->nullable();
            $table->string('client_request_id', 36)->nullable();
            $table->unique(['ticket_id', 'client_request_id']);
            $table->timestamp('created_at');
            $table->index(['ticket_id', 'id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('support_ticket_events');
        Schema::dropIfExists('support_tickets');
    }
};
