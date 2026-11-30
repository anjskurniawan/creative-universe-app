<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::create('conversations', function (Blueprint $table) {
            $table->id();
            $table->string('kind', 30);
            $table->string('direct_pair_key', 80)->nullable()->unique();
            $table->string('status', 30)->default('active');
            $table->timestamp('created_at');
            $table->timestamp('archived_at')->nullable();
        });
        Schema::create('conversation_members', function (Blueprint $table) {
            $table->foreignId('conversation_id')->constrained()->cascadeOnDelete();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->timestamp('joined_at');
            $table->timestamp('left_at')->nullable();
            $table->primary(['conversation_id', 'user_id']);
            $table->index('user_id');
        });
        Schema::create('messages', function (Blueprint $table) {
            $table->id();
            $table->foreignId('conversation_id')->constrained()->cascadeOnDelete();
            $table->foreignId('sender_user_id')->constrained('users');
            $table->text('body');
            $table->string('kind', 30)->default('text');
            $table->string('client_send_id', 100);
            $table->timestamp('sent_at');
            $table->unique(['conversation_id', 'sender_user_id', 'client_send_id'], 'messages_send_unique');
            $table->index(['conversation_id', 'id']);
        });
    }
    public function down(): void
    {
        Schema::dropIfExists('messages');
        Schema::dropIfExists('conversation_members');
        Schema::dropIfExists('conversations');
    }
};
