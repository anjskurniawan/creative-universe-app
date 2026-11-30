<?php

use App\Http\Middleware\EnsureAccountAccess;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| API Routes
|--------------------------------------------------------------------------
|
| Here is where you can register API routes for your application. These
| routes are loaded by the RouteServiceProvider and all of them will
| be assigned to the "api" middleware group. Make something great!
|
*/

Route::middleware(['auth:sanctum', EnsureAccountAccess::class])->get('/user', function (Request $request) {
    $user = $request->user();
    $hasDoranIdentity = DB::table('auth_identities')->where('user_id', $user->id)->where('provider', 'doran')->exists();
    abort_if($hasDoranIdentity && DB::table('onboarding_states')->where('user_id', $user->id)->value('status') !== 'completed', 403);

    return $user;
});
