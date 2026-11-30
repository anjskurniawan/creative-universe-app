<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::table('support_tickets', function (Blueprint $table) {
            $table->timestamp('transfer_requested_at')->nullable();
            $table->timestamp('reopened_at')->nullable();
        });
        Schema::table('support_ticket_events', function (Blueprint $table) {
            $table->string('handoff_action', 30)->nullable();
            $table->unsignedBigInteger('previous_assignee_user_id')->nullable();
            $table->unsignedBigInteger('new_assignee_user_id')->nullable();
            $table->text('handoff_summary')->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('support_ticket_events', function (Blueprint $table) {
            $table->dropColumn(['handoff_action', 'previous_assignee_user_id', 'new_assignee_user_id', 'handoff_summary']);
        });
        Schema::table('support_tickets', function (Blueprint $table) {
            $table->dropColumn(['transfer_requested_at', 'reopened_at']);
        });
    }
};
