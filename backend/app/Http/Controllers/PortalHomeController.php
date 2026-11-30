<?php

namespace App\Http\Controllers;

use App\Http\Controllers\Auth\LocalSessionController;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

class PortalHomeController extends Controller
{
    public function __invoke(Request $request, LocalSessionController $sessions): JsonResponse
    {
        $session = $sessions->show($request);
        if (! $session->isSuccessful()) {
            return $session;
        }

        $target = $request->validate([
            'target_type' => ['required_with:target_id', Rule::in(['conversation', 'support_ticket', 'creative_approval', 'notification'])],
            'target_id' => ['required_with:target_type', 'integer', 'min:1'],
        ]);
        $account = $session->getData(true);
        $local = $request->session()->get('auth_provider') === 'local';
        $status = $account['onboarding_status'] ?? 'completed';
        $role = $account['role'];
        $userId = $account['id'];
        $actions = ['session', 'profile'];
        $summary = [];

        if ($status === 'completed') {
            array_push($actions, 'account_settings', 'messages', 'notifications', 'help_and_support');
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
            'modules' => $this->modules($actions, $status === 'completed' ? $role : null, $account['permissions'] ?? []),
            'resume' => isset($target['target_type'], $target['target_id'])
                ? $this->resolveTarget((int) $userId, $status, $actions, $target['target_type'], (int) $target['target_id'])
                : null,
            'actions' => $actions,
            'summary' => $summary,
        ])->header('Cache-Control', 'private, no-store');
    }

    private function modules(array $actions, ?string $role, array $permissions): array
    {
        $modules = [];
        $entries = [
            'account_settings' => ['Akun', 'GET', '/api/auth/account'],
            'messages' => ['Messages', 'GET', '/api/messages/conversations'],
            'notifications' => ['Pusat Notifikasi', 'GET', '/api/notifications'],
            'help_and_support' => ['Help and Support', 'GET', '/api/support/tickets'],
            'creative_approvals' => ['Persetujuan Creative', 'GET', '/api/auth/creative-approvals'],
            'admin_dashboard' => ['Dashboard Admin', 'GET', '/api/admin/dashboard'],
            'leadership_dashboard' => ['Dashboard Pimpinan', 'GET', '/api/creative-leadership/dashboard'],
        ];
        foreach ($entries as $code => [$name, $method, $path]) {
            if (in_array($code, $actions, true)) {
                $modules[] = [
                    'code' => $code, 'name' => $name, 'kind' => 'main', 'status' => 'available',
                    'actions' => [['code' => 'open', 'method' => $method, 'path' => $path]],
                ];
            }
        }

        $team = ['admin', 'manager_creative_production', 'spv_creative_designer'];
        $design = [...$team, 'creative_designer'];
        $production = ['admin', 'manager_creative_production', 'creative_video', 'content_creator', 'creative_video_analyst'];
        $pending = [
            'odcs_request' => ['ODCS Request', in_array($role, ['user', ...$design, ...$production], true)],
            'odcs_design' => ['ODCS Design', in_array($role, $design, true)],
            'odcs_video_photo' => ['ODCS Produksi Video dan Foto', in_array($role, $production, true)],
            'creative_space_assessment' => ['Creative Space Assessment', in_array($role, $team, true)
                || ($role === 'user' && in_array('assessment.hrd', $permissions, true))],
            'form_builder' => ['Form Builder', in_array($role, $team, true)],
        ];
        foreach ($pending as $code => [$name, $visible]) {
            if ($visible) {
                $modules[] = ['code' => $code, 'name' => $name, 'kind' => 'sub', 'status' => 'not_released', 'actions' => []];
            }
        }

        return $modules;
    }

    private function resolveTarget(int $actor, string $status, array $actions, string $type, int $id): array
    {
        if ($status !== 'completed') {
            return ['status' => 'onboarding_required'];
        }

        $path = match ($type) {
            'conversation' => in_array('messages', $actions, true) && DirectMessagesController::canRead($id, $actor)
                ? "/api/messages/conversations/{$id}/messages" : null,
            'support_ticket' => in_array('help_and_support', $actions, true) && $this->canSeeTicket($actor, $id)
                ? "/api/support/tickets/{$id}" : null,
            'creative_approval' => in_array('creative_approvals', $actions, true)
                && DB::table('creative_approval_requests')->where('id', $id)->exists()
                ? "/api/auth/creative-approvals/{$id}" : null,
            'notification' => in_array('notifications', $actions, true)
                && (app(NotificationCenterController::class)->resolveDestination($actor, $id)['available'] ?? false)
                ? "/api/notifications/{$id}/open" : null,
        };
        if ($path === null) {
            return ['status' => 'unavailable'];
        }

        return ['status' => 'available', 'target_type' => $type, 'target_id' => $id,
            'path' => $path, 'method' => $type === 'notification' ? 'POST' : 'GET'];
    }

    private function canSeeTicket(int $actor, int $id): bool
    {
        $ticket = DB::table('support_tickets')->where('id', $id)->first();

        return $ticket !== null && SupportTicketController::canView($ticket, $actor);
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
