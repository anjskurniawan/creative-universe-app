<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class AccountActivityController extends Controller
{
    public function sessions(Request $request)
    {
        $current = hash('sha256', $request->session()->get('device_session_token'));
        $sessions = DB::table('account_device_sessions')->where('user_id', $request->user()->id)
            ->where('session_version', $request->user()->session_version)->whereNull('revoked_at')
            ->where('last_activity_at', '>=', now()->subMinutes((int) config('session.lifetime')))
            ->orderByDesc('last_activity_at')->get(['id', 'token_hash', 'provider', 'device_label', 'created_at', 'last_activity_at'])
            ->map(function ($session) use ($current) {
                $session->current = hash_equals($current, $session->token_hash);
                unset($session->token_hash);

                return $session;
            });

        return response()->json($sessions)->header('Cache-Control', 'private, no-store');
    }

    public function revoke(Request $request, int $session)
    {
        $current = hash('sha256', $request->session()->get('device_session_token'));
        $target = DB::table('account_device_sessions')->where('id', $session)
            ->where('user_id', $request->user()->id)->first();
        abort_unless($target, 404);
        abort_if(hash_equals($current, $target->token_hash), 422, 'Gunakan Keluar untuk sesi saat ini.');
        DB::table('account_device_sessions')->where('id', $session)->where('user_id', $request->user()->id)
            ->whereNull('revoked_at')->update(['revoked_at' => now()]);

        return response()->noContent()->header('Cache-Control', 'private, no-store');
    }

    public function history(Request $request)
    {
        return response()->json(DB::table('auth_audit_events')->where('user_id', $request->user()->id)
            ->orderByDesc('id')->paginate(25, ['id', 'provider', 'outcome', 'device_label', 'created_at']))
            ->header('Cache-Control', 'private, no-store');
    }
}
