<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
return new class extends Migration {
    public function up(): void {
        Schema::create('notifications', function (Blueprint $table) {
            $table->id(); $table->string('source_module_code', 60); $table->string('event_type', 60); $table->string('event_reference', 150);
            $table->string('target_type', 60)->nullable(); $table->string('target_id', 150)->nullable();
            $table->string('title', 200); $table->text('summary')->nullable(); $table->timestamp('created_at');
            $table->unique(['source_module_code', 'event_type', 'event_reference'], 'notifications_event_unique');
        });
        Schema::create('notification_recipients', function (Blueprint $table) {
            $table->foreignId('notification_id')->constrained()->cascadeOnDelete();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete(); $table->timestamp('read_at')->nullable();
            $table->primary(['notification_id', 'user_id']); $table->index(['user_id', 'read_at']);
        });
    }
    public function down(): void { Schema::dropIfExists('notification_recipients'); Schema::dropIfExists('notifications'); }
};
