<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('user_permissions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained();
            $table->string('permission', 100);
            $table->foreignId('granted_by_user_id')->constrained('users');
            $table->timestamp('granted_at');
            $table->timestamp('ended_at')->nullable();
        });
        Schema::create('creative_memberships', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained();
            $table->timestamp('joined_at');
            $table->timestamp('ended_at')->nullable();
        });
        $members = DB::table('creative_approval_requests')
            ->join('users', 'users.id', '=', 'creative_approval_requests.user_id')
            ->join('departments', 'departments.id', '=', 'users.department_id')
            ->where('creative_approval_requests.status', 'approved')->where('departments.code', 'creative')
            ->where('creative_approval_requests.decided_at', '!=', null)
            ->select('users.id')->selectRaw('MAX(creative_approval_requests.decided_at) as approved_at')
            ->groupBy('users.id')->get();
        foreach ($members as $member) {
            DB::table('creative_memberships')->insert(['user_id' => $member->id, 'joined_at' => $member->approved_at]);
        }
        Schema::create('account_admin_events', function (Blueprint $table) {
            $table->id();
            $table->foreignId('actor_id')->constrained('users');
            $table->foreignId('user_id')->constrained('users');
            $table->string('action', 60);
            $table->json('changes')->nullable();
            $table->text('reason');
            $table->timestamp('created_at');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('account_admin_events');
        Schema::dropIfExists('creative_memberships');
        Schema::dropIfExists('user_permissions');
    }
};
