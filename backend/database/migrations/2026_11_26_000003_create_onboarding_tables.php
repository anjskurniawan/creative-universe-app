<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('departments', function (Blueprint $table) {
            $table->id();
            $table->string('code', 50)->unique();
            $table->string('name', 150);
        });
        Schema::table('users', function (Blueprint $table) {
            $table->foreignId('department_id')->nullable()->constrained('departments');
            $table->string('whatsapp_number', 32)->nullable();
        });
        Schema::create('onboarding_states', function (Blueprint $table) {
            $table->foreignId('user_id')->primary()->constrained();
            $table->string('status', 40);
            $table->timestamp('submitted_at');
            $table->timestamp('completed_at')->nullable();
        });
        Schema::create('creative_approval_requests', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained();
            $table->foreignId('pending_user_id')->nullable()->unique()->constrained('users');
            $table->foreignId('department_id')->constrained();
            $table->string('submitted_name', 150);
            $table->string('status', 40);
            $table->foreignId('assigned_role_id')->nullable()->constrained('roles');
            $table->foreignId('decided_by_user_id')->nullable()->constrained('users');
            $table->timestamp('decided_at')->nullable();
            $table->text('decision_note')->nullable();
            $table->timestamp('created_at');
        });

        DB::table('departments')->insert(['code' => 'creative', 'name' => 'Creative']);
        foreach ([
            ['user', 'User', null],
            ['manager_creative_production', 'Manajer Creative Production', 1],
            ['spv_creative_designer', 'SPV Creative Designer', 1],
            ['creative_designer', 'Creative Designer', null],
            ['creative_video', 'Creative Video', null],
            ['content_creator', 'Content Creator', null],
            ['creative_video_analyst', 'Creative Video Analyst', null],
        ] as [$code, $name, $limit]) {
            DB::table('roles')->insert(['code' => $code, 'name' => $name, 'active_slot_limit' => $limit]);
        }
    }

    public function down(): void
    {
        DB::table('roles')->where('code', '!=', 'admin')->delete();
        Schema::dropIfExists('creative_approval_requests');
        Schema::dropIfExists('onboarding_states');
        Schema::table('users', function (Blueprint $table) {
            $table->dropColumn(['department_id', 'whatsapp_number']);
        });
        Schema::dropIfExists('departments');
    }
};
