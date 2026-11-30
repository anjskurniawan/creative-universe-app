<?php

namespace App\Services;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Schema;
use Throwable;

class OperationalActions
{
    public const MANAGED_MARKER = 'creative_dashboard_maintenance';

    private const LOCAL_LOGIN = 'local_admin_login';

    public const ACTIONS = [
        'enable_maintenance' => ['portal', 'Aktifkan maintenance', 'Portal dan API biasa berhenti melayani permintaan. Jalur pemulihan Admin lokal tetap tersedia.'],
        'disable_maintenance' => ['portal', 'Nonaktifkan maintenance', 'Buka kembali portal dan API biasa. Tidak membatalkan maintenance yang dibuat di luar dashboard.'],
        'enable_local_login' => ['local_admin_login', 'Aktifkan login Admin lokal', 'Izinkan login Admin lokal baru melalui jalur autentikasi yang ada.'],
        'disable_local_login' => ['local_admin_login', 'Nonaktifkan login Admin lokal', 'Tolak login Admin lokal baru. Sesi aktif tidak dicabut; jika terputus, pulihkan dari shell.'],
        'cleanup_reset_tokens' => ['password_reset_tokens', 'Bersihkan token reset kedaluwarsa', 'Hapus hanya token yang melewati masa berlaku dari broker akun. Tidak menghapus akun atau sesi.'],
    ];

    public function isLocalEnvironment(): bool
    {
        return app()->environment('local', 'testing');
    }

    public function isLocalRequest(Request $request): bool
    {
        $loopback = ['127.0.0.1', '::1', '::ffff:127.0.0.1'];

        return $this->isLocalEnvironment() && in_array($request->server('REMOTE_ADDR'), $loopback, true)
            && in_array($request->ip(), $loopback, true);
    }

    public function localLoginEnabled(): bool
    {
        if (! $this->isLocalEnvironment() || ! Schema::hasTable('operational_settings')) {
            return true;
        }

        return (bool) (DB::table('operational_settings')->where('key', self::LOCAL_LOGIN)->value('enabled') ?? true);
    }

    public function maintenanceState(): string
    {
        $mode = app()->maintenanceMode();
        if (! $mode->active()) {
            return 'off';
        }

        return ($mode->data()[self::MANAGED_MARKER] ?? false) === true ? 'managed' : 'external';
    }

    public function overview(): array
    {
        $maintenance = $this->maintenanceState();
        $login = $this->localLoginEnabled();
        $actions = [];
        foreach (self::ACTIONS as $code => [$target, $label, $impact]) {
            $actions[$code] = ['target' => $target, 'label' => $label, 'impact' => $impact,
                'available' => $this->blockedReason($code, $maintenance, $login) === null];
        }

        return [
            'environment' => app()->environment(), 'maintenance' => $maintenance, 'local_login_enabled' => $login,
            'actions' => $actions,
            'recent' => DB::table('operational_audit_events')->orderByDesc('id')->limit(20)->get()
                ->map(fn ($row) => $this->serialize($row))->all(),
        ];
    }

    public function operation(string $reference): ?array
    {
        $row = DB::table('operational_audit_events')->where('execution_reference', $reference)->first();

        return $row === null ? null : $this->serialize($row);
    }

    public function run(string $action, string $reference, ?int $actor, string $source): array
    {
        $lock = Cache::lock('creative:operational-action', 120);
        if (! $lock->get()) {
            return ['http' => 409, 'message' => 'Tindakan lain sedang berjalan. Periksa riwayat sebelum mengulang.'];
        }

        try {
            $existing = $this->operation($reference);
            if ($existing !== null) {
                if ($existing['action'] !== $action || $existing['actor_user_id'] !== $actor || $existing['source'] !== $source) {
                    return ['http' => 409, 'message' => 'Referensi sudah digunakan untuk tindakan lain.'];
                }

                return $this->response($existing);
            }

            DB::table('operational_audit_events')->insert([
                'actor_user_id' => $actor, 'execution_reference' => $reference, 'action' => $action,
                'target_type' => self::ACTIONS[$action][0], 'environment' => app()->environment(),
                'source' => $source, 'status' => 'running', 'requested_at' => now(),
            ]);

            try {
                $blocked = $this->blockedReason($action, $this->maintenanceState(), $this->localLoginEnabled());
                if ($blocked !== null) {
                    $this->finish($reference, 'blocked', $blocked);
                } elseif (in_array($action, ['enable_maintenance', 'disable_maintenance'], true)) {
                    $code = $this->setMaintenance($action === 'enable_maintenance');
                    $this->finish($reference, 'succeeded', $code);
                } else {
                    // Database writes and completion of the audit must commit together.
                    DB::transaction(function () use ($action, $actor, $reference): void {
                        $count = $action === 'cleanup_reset_tokens' ? $this->cleanupExpiredTokens() : null;
                        $code = $count !== null ? 'expired_tokens_removed' : $this->setLocalLogin($action === 'enable_local_login', $actor);
                        $this->finish($reference, 'succeeded', $code, $count);
                    });
                }
            } catch (Throwable) {
                Log::warning('Tindakan operasional tidak dapat dikonfirmasi.', ['action' => $action, 'execution_reference' => $reference]);
                $this->finish($reference, 'failed', 'verify_current_state');
            }

            return $this->response($this->operation($reference));
        } finally {
            $lock->release();
        }
    }

    private function blockedReason(string $action, string $maintenance, bool $login): ?string
    {
        if ($maintenance === 'external') {
            return 'external_maintenance';
        }
        if (($action === 'enable_maintenance' && ! $login) || ($action === 'disable_local_login' && $maintenance === 'managed')) {
            return 'would_close_recovery_route';
        }
        if ($maintenance === 'managed' && $action === 'cleanup_reset_tokens') {
            return 'maintenance_in_progress';
        }

        return null;
    }

    private function setMaintenance(bool $enabled): string
    {
        $mode = app()->maintenanceMode();
        $state = $this->maintenanceState();
        if (($enabled && $state === 'managed') || (! $enabled && $state === 'off')) {
            return 'already_in_requested_state';
        }
        if ($state === 'external') {
            throw new \RuntimeException('External maintenance must be restored by its operator.');
        }
        if ($enabled) {
            $mode->activate(['status' => 503, 'retry' => 60, self::MANAGED_MARKER => true]);
        } else {
            $mode->deactivate();
        }
        if ($this->maintenanceState() !== ($enabled ? 'managed' : 'off')) {
            throw new \RuntimeException('Maintenance state could not be confirmed.');
        }

        return $enabled ? 'maintenance_enabled' : 'maintenance_disabled';
    }

    private function setLocalLogin(bool $enabled, ?int $actor): string
    {
        if ($this->localLoginEnabled() === $enabled) {
            return 'already_in_requested_state';
        }
        DB::table('operational_settings')->updateOrInsert(['key' => self::LOCAL_LOGIN], [
            'enabled' => $enabled, 'updated_by_user_id' => $actor, 'updated_at' => now(),
        ]);

        return $enabled ? 'local_login_enabled' : 'local_login_disabled';
    }

    private function cleanupExpiredTokens(): int
    {
        $broker = config('auth.passwords.'.config('auth.defaults.passwords'));
        $expiry = filter_var($broker['expire'] ?? null, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
        if ($expiry === false || empty($broker['table'])) {
            throw new \RuntimeException('Password reset expiration is not configured.');
        }

        return DB::table($broker['table'])->where('created_at', '<', now()->subMinutes($expiry))->delete();
    }

    private function finish(string $reference, string $status, string $code, ?int $count = null): void
    {
        DB::table('operational_audit_events')->where('execution_reference', $reference)->update([
            'status' => $status, 'result_code' => $code, 'affected_count' => $count, 'completed_at' => now(),
        ]);
    }

    private function serialize(object $row): array
    {
        return [
            'execution_reference' => $row->execution_reference,
            'actor_user_id' => $row->actor_user_id === null ? null : (int) $row->actor_user_id,
            'action' => $row->action, 'target_type' => $row->target_type, 'environment' => $row->environment,
            'source' => $row->source, 'status' => $row->status, 'requested_at' => $row->requested_at,
            'completed_at' => $row->completed_at, 'result_code' => $row->result_code,
            'affected_count' => $row->affected_count === null ? null : (int) $row->affected_count,
        ];
    }

    private function response(array $operation): array
    {
        [$http, $message] = match ($operation['status']) {
            'succeeded' => [200, 'Tindakan selesai.'],
            'running' => [202, 'Hasil belum tercatat. Periksa riwayat dan status sistem sebelum mengulang.'],
            'blocked' => [409, 'Prasyarat tindakan tidak terpenuhi.'],
            default => [503, 'Hasil tindakan tidak dapat dipastikan. Periksa status sistem sebelum mengulang.'],
        };

        return compact('http', 'message', 'operation');
    }
}