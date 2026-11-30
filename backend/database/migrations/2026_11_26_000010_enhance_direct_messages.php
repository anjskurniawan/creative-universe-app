<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
return new class extends Migration {
    public function up(): void {
        Schema::table('conversation_members', function (Blueprint $table) {
            $table->unsignedBigInteger('last_read_message_id')->nullable();
            $table->boolean('is_archived')->default(false);
            $table->boolean('is_muted')->default(false);
        });
        Schema::create('message_attachments', function (Blueprint $table) {
            $table->id(); $table->foreignId('message_id')->constrained()->cascadeOnDelete();
            $table->string('kind', 30); $table->string('file_name', 255); $table->string('mime_type', 100);
            $table->unsignedBigInteger('size_bytes'); $table->string('storage_key', 500); $table->string('sha256', 64);
        });
    }
    public function down(): void {
        Schema::dropIfExists('message_attachments');
        Schema::table('conversation_members', fn (Blueprint $table) => $table->dropColumn(['last_read_message_id', 'is_archived', 'is_muted']));
    }
};
