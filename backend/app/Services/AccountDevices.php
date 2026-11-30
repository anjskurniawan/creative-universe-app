<?php

namespace App\Services;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class AccountDevices
{
    public function label(Request $request): string
    {
        $agent = $request->userAgent() ?? '';
        if (str_contains($agent, 'Edg/')) {
            $browser = 'Edge';
        } elseif (str_contains($agent, 'Chrome/')) {
            $browser = 'Chrome';
        } elseif (str_contains($agent, 'Firefox/')) {
            $browser = 'Firefox';
        } elseif (str_contains($agent, 'Safari/')) {
            $browser = 'Safari';
        } else {
            return 'Perangkat tidak diketahui';
        }
        $platform = str_contains($agent, 'Windows') ? 'Windows' : (str_contains($agent, 'Android') ? 'Android' : (str_contains($agent, 'iPhone') ? 'iPhone' : (str_contains($agent, 'Macintosh') ? 'macOS' : 'lainnya')));

        return $browser.' · '.$platform;
    }

    public function audit(Request $request, string $provider, string $outcome, ?int $userId = null, ?string $reason = null): void
    {
        DB::table('auth_audit_events')->insert([
            'user_id' => $userId, 'provider' => $provider, 'outcome' => $outcome,
            'reason_code' => $reason, 'device_label' => $this->label($request), 'created_at' => now(),
        ]);
    }

    public function register(Request $request): void
    {
        $token = bin2hex(random_bytes(32));
        DB::table('account_device_sessions')->insert([
            'user_id' => $request->user()->id, 'token_hash' => hash('sha256', $token),
            'provider' => $request->session()->get('auth_provider'), 'device_label' => $this->label($request),
            'session_version' => $request->user()->session_version, 'created_at' => now(), 'last_activity_at' => now(),
        ]);
        $request->session()->put('device_session_token', $token);
    }
}
