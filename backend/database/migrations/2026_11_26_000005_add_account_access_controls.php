<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->string('access_status', 20)->default('active');
            $table->unsignedInteger('session_version')->default(0);
        });
        Schema::create('account_access_events', function (Blueprint $table) {
            $table->id();
            $table->foreignId('actor_id')->constrained('users');
            $table->foreignId('user_id')->constrained();
            $table->string('previous_status', 20);
            $table->string('new_status', 20);
            $table->text('reason');
            $table->timestamp('created_at');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('account_access_events');
        Schema::table('users', function (Blueprint $table) {
            $table->dropColumn(['access_status', 'session_version']);
        });
    }
};
