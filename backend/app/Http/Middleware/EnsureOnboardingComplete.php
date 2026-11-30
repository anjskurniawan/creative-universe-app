<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Symfony\Component\HttpFoundation\Response;

class EnsureOnboardingComplete
{
    public function handle(Request $request, Closure $next): Response
    {
        if ($request->session()->get('auth_provider') === 'doran'
            && DB::table('onboarding_states')->where('user_id', $request->user()->id)->value('status') !== 'completed') {
            return response()->json(['message' => 'Lengkapi onboarding terlebih dahulu.'], 403)
                ->header('Cache-Control', 'private, no-store');
        }

        return $next($request);
    }
}
