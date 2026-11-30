<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('operational_settings', function (Blueprint $table) {
            $table->string('key', 60)->primary();
            $table->boolean('enabled');
            $table->foreignId('updated_by_user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('updated_at');
        });

        Schema::create('operational_audit_events', function (Blueprint $table) {
            $table->id();
            $table->foreignId('actor_user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->uuid('execution_reference')->unique();
            $table->string('action', 80);
            $table->string('target_type', 60);
            $table->string('environment', 30);
            $table->string('source', 15);
            $table->string('status', 30);
            $table->timestamp('requested_at');
            $table->timestamp('completed_at')->nullable();
            $table->string('result_code', 60)->nullable();
            $table->unsignedInteger('affected_count')->nullable();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('operational_audit_events');
        Schema::dropIfExists('operational_settings');
    }
};