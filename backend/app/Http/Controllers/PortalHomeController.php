<?php

namespace App\Http\Controllers;

use App\Http\Controllers\Auth\LocalSessionController;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class PortalHomeController extends Controller
{
    public function __invoke(Request $request, LocalSessionController $sessions): JsonResponse
    {
        $session = $sessions->show($request);
        if (! $session->isSuccessful()) {
            return $session;
        }

        $account = $session->getData(true);
        $local = $request->session()->get('auth_provider') === 'local';
        $status = $account['onboarding_status'] ?? 'completed';
        $role = $account['role'];
        $userId = $account['id'];
        $actions = ['session', 'profile'];
        $summary = [];

        if ($status === 'completed') {
            array_push($actions, 'account_settings', 'messages', 'notifications');
            $summary['unread_notifications'] = $this->count(fn () => DB::table('notification_recipients')
                ->where('user_id', $userId)->whereNull('read_at')->count());
        }

        if ($local) {
            array_push($actions, 'admin_dashboard', 'account_list', 'account_detail');
        } else {
            $actions[] = 'onboarding';
            if ($status === 'completed') {
                $actions[] = 'change_department';
            }
        }

        if ($status === 'completed' && in_array($role, ['admin', 'manager_creative_production', 'spv_creative_designer'], true)) {
            $actions[] = 'creative_approvals';
            $summary['pending_creative_approvals'] = $this->count(fn () => DB::table('creative_approval_requests')
                ->where('status', 'pending')->count());
            if (! $local) {
                array_push($actions, 'leadership_dashboard', 'manage_roles');
            }
        }

        array_push($actions, 'logout_all', 'logout');

        return response()->json([
            'name' => $account['name'],
            'role' => $role,
            'onboarding_status' => $status,
            'screen' => match (true) {
                $status !== 'completed' => 'onboarding',
                $role === 'admin' => 'admin',
                $role === 'user' => 'user',
                $role === null => 'portal',
                default => 'creative',
            },
            'actions' => $actions,
            'summary' => $summary,
        ])->header('Cache-Control', 'private, no-store');
    }

    private function count(\Closure $query): ?int
    {
        try {
            return $query();
        } catch (\Illuminate\Database\QueryException $exception) {
            report($exception);

            return null;
        }
    }
}
