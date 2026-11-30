<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('account_device_sessions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->string('token_hash', 64)->unique();
            $table->string('provider', 20);
            $table->string('device_label', 160)->nullable();
            $table->unsignedInteger('session_version');
            $table->timestamp('created_at');
            $table->timestamp('last_activity_at');
            $table->timestamp('revoked_at')->nullable();
            $table->index(['user_id', 'revoked_at']);
        });
        Schema::create('auth_audit_events', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $table->string('provider', 20);
            $table->string('outcome', 30);
            $table->string('reason_code', 50)->nullable();
            $table->string('device_label', 160)->nullable();
            $table->timestamp('created_at');
            $table->index(['user_id', 'created_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('auth_audit_events');
        Schema::dropIfExists('account_device_sessions');
    }
};
