<?php

namespace App\Services;

use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\DB;

class PortalModuleCatalog
{
    private const COMMON_MODULES = ['account_settings', 'messages', 'notifications', 'help_and_support'];

    public function forHome(string $onboarding, ?string $role, array $permissions, array $actions): array
    {
        if ($onboarding !== 'completed') {
            return ['status' => 'available', 'items' => []];
        }

        try {
            $visible = $role === null ? [] : DB::table('role_permissions')
                ->join('roles', 'roles.id', '=', 'role_permissions.role_id')
                ->where('roles.code', $role)->where('action', 'view')->where('scope', 'navigation')
                ->pluck('module_id')->flip()->all();
            $catalog = DB::table('modules')->orderBy('sort_order')->orderBy('id')->get();
        } catch (QueryException $exception) {
            report($exception);

            return ['status' => 'unavailable', 'items' => []];
        }

        $items = [];
        foreach ($catalog as $module) {
            $allowed = isset($visible[$module->id])
                || ($role === null && in_array($module->code, self::COMMON_MODULES, true))
                || ($module->code === 'creative_space_assessment' && $module->kind === 'sub'
                    && $role === 'user' && in_array('assessment.hrd', $permissions, true));
            if (! $allowed || ! in_array($module->kind, ['main', 'sub'], true)) {
                continue;
            }
            if ($module->kind === 'main' && ! in_array($module->code, $actions, true)) {
                continue;
            }

            // A catalog record does not release an unimplemented Sub App or grant API access.
            $status = match (true) {
                $module->status === 'disabled' => 'disabled',
                $module->kind === 'sub' => 'not_released',
                $module->status === 'available' && is_string($module->route)
                    && preg_match('~\A/api(?:/[a-z0-9-]+)+\z~', $module->route) === 1 => 'available',
                $module->status === 'not_released' => 'not_released',
                default => 'unavailable',
            };

            $items[] = [
                'code' => $module->code, 'name' => $module->name, 'kind' => $module->kind, 'status' => $status,
                'actions' => $status === 'available' ? [['code' => 'open', 'method' => 'GET', 'path' => $module->route]] : [],
            ];
        }

        return ['status' => 'available', 'items' => $items];
    }
}
