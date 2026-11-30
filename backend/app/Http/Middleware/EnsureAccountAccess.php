<?php

namespace App\Http\Middleware;

use App\Services\AccountDevices;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Symfony\Component\HttpFoundation\Response;

class EnsureAccountAccess
{
    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();
        if ($user->access_status !== 'active' || ($request->hasSession()
            && (int) $request->session()->get('account_session_version', 0) !== (int) $user->session_version)) {
            if ($request->hasSession()) {
                Auth::guard('web')->logout();
                $request->session()->invalidate();
                $request->session()->regenerateToken();
            }

            return response()->json(['message' => 'Sesi akun sudah tidak berlaku.'], 401)
                ->header('Cache-Control', 'private, no-store');
        }

        if ($request->hasSession() && $request->session()->has('auth_provider')) {
            if (! $request->session()->has('device_session_token')) {
                app(AccountDevices::class)->register($request);
            }
            $device = DB::table('account_device_sessions')
                ->where('token_hash', hash('sha256', $request->session()->get('device_session_token')))
                ->where('user_id', $user->id)->where('session_version', $user->session_version)
                ->whereNull('revoked_at')->where('last_activity_at', '>=', now()->subMinutes((int) config('session.lifetime')));
            if (! $device->exists()) {
                Auth::guard('web')->logout();
                $request->session()->invalidate();
                $request->session()->regenerateToken();

                return response()->json(['message' => 'Sesi perangkat sudah tidak berlaku.'], 401)
                    ->header('Cache-Control', 'private, no-store');
            }
            $device->update(['last_activity_at' => now()]);
        }

        if ($request->hasSession() && $request->session()->get('auth_provider') === 'doran') {
            $onboarding = DB::table('onboarding_states')->where('user_id', $user->id)
                ->first(['status', 'submitted_at', 'completed_at']);
            if ($onboarding?->status === 'completed') {
                $revision = $onboarding->completed_at ?? $onboarding->submitted_at;
                if ($request->session()->get('onboarding_revision') !== $revision) {
                    $request->session()->regenerate(true);
                    $request->session()->put('onboarding_revision', $revision);
                }
            } else {
                $request->session()->forget('onboarding_revision');
            }
        }

        return $next($request);
    }
}
