<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('service_checks', function (Blueprint $table) {
            $table->id();
            $table->uuid('run_id');
            $table->string('service_code', 60);
            $table->string('status', 30);
            $table->timestamp('checked_at');
            $table->string('result_code', 60)->nullable();
            $table->string('source', 20);
            $table->foreignId('actor_user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->json('details')->nullable();
            $table->unique(['run_id', 'service_code']);
            $table->index(['service_code', 'checked_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('service_checks');
    }
};