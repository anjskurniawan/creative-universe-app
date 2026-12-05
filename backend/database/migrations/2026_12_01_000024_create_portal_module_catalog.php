<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('modules', function (Blueprint $table) {
            $table->id();
            $table->string('code', 60)->unique();
            $table->string('name', 150);
            $table->string('kind', 20);
            $table->string('route', 300)->nullable();
            $table->string('status', 20);
            $table->unsignedSmallInteger('sort_order');
        });

        Schema::create('role_permissions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('role_id')->constrained()->cascadeOnDelete();
            $table->foreignId('module_id')->constrained()->cascadeOnDelete();
            $table->string('action', 60);
            $table->string('scope', 60);
            $table->unique(['role_id', 'module_id', 'action', 'scope'], 'role_module_action_scope_unique');
        });

        $leaders = ['manager_creative_production', 'spv_creative_designer'];
        $team = ['admin', ...$leaders];
        $design = [...$team, 'creative_designer'];
        $production = ['admin', 'manager_creative_production', 'creative_video', 'content_creator', 'creative_video_analyst'];
        $standard = ['user', ...array_unique([...$design, ...$production])];
        $entries = [
            ['account_settings', 'Akun', '/api/auth/account', $standard],
            ['messages', 'Messages', '/api/messages/conversations', $standard],
            ['notifications', 'Pusat Notifikasi', '/api/notifications', $standard],
            ['help_and_support', 'Help and Support', '/api/support/tickets', $standard],
            ['creative_approvals', 'Persetujuan Creative', '/api/auth/creative-approvals', $team],
            ['admin_dashboard', 'Dashboard Admin', '/api/admin/dashboard', ['admin']],
            ['leadership_dashboard', 'Dashboard Pimpinan', '/api/creative-leadership/dashboard', $leaders],
            ['odcs_request', 'ODCS Request', null, $standard],
            ['odcs_design', 'ODCS Design', null, $design],
            ['odcs_video_photo', 'ODCS Produksi Video dan Foto', null, $production],
            ['creative_space_assessment', 'Creative Space Assessment', null, $team],
            ['form_builder', 'Form Builder', null, $team],
        ];
        $roleIds = DB::table('roles')->pluck('id', 'code');
        foreach ($entries as $index => [$code, $name, $route, $roles]) {
            $moduleId = DB::table('modules')->insertGetId([
                'code' => $code, 'name' => $name, 'route' => $route,
                'kind' => $route === null ? 'sub' : 'main',
                'status' => $route === null ? 'not_released' : 'available',
                'sort_order' => ($index + 1) * 10,
            ]);
            DB::table('role_permissions')->insert(array_map(fn (string $role) => [
                'role_id' => $roleIds[$role], 'module_id' => $moduleId,
                'action' => 'view', 'scope' => 'navigation',
            ], $roles));
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('role_permissions');
        Schema::dropIfExists('modules');
    }
};
