<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Services\OperationalActions;
use Illuminate\Http\Request;
use Illuminate\Routing\Middleware\ThrottleRequests;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Symfony\Component\HttpFoundation\Response;

class PortalSessionController extends Controller
{
    public function store(
        Request $request,
        ThrottleRequests $throttle,
        LocalSessionController $local,
        DoranSessionController $doran,
        OperationalActions $operations,
    ): Response {
        $username = $request->input('username');

        // A registered local username stays local even if access has been revoked.
        $isLocal = is_string($username) && mb_strlen($username) <= 150
            && DB::table('auth_identities')
                ->where('provider', 'local')
                ->where('username', Str::lower(trim($username)))
                ->exists();

        // Share the same limit as each provider's existing endpoint.
        return $throttle->handle(
            $request,
            fn (Request $request) => $isLocal ? $local->store($request, $operations) : $doran->store($request),
            5,
            1,
            $isLocal ? 'local-login' : 'doran-login',
        );
    }
}
