<?php

namespace App\Http\Controllers\Auth;

use App\Services\Doran\DoranLoginPort;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use PDOException;

final class DoranFixtureLoginController
{
    public function __invoke(Request $request, DoranLoginPort $doran): JsonResponse
    {
        abort_if(Auth::guard('web')->check(), 409);
        $input = $request->validate([
            'username' => ['required', 'string', 'max:150'],
            'password' => ['required', 'string', 'max:150'],
        ]);
        $result = $doran->verify($input['username'], $input['password']);

        if ($result['status'] === 'rejected') {
            return $this->reject('doran_rejected', 401);
        }
        if ($result['status'] === 'unavailable') {
            return $this->reject('doran_unavailable', 503);
        }
        $subject = $result['subject'] ?? null;
        $username = $result['username'] ?? null;
        if ($result['status'] !== 'verified' || ! $this->validIdentifier($subject) || ! $this->validIdentifier($username)) {
            return $this->reject('doran_invalid_identity', 502);
        }

        try {
            $user = $this->resolveAccount($subject, $username, $result['email'] ?? null);
        } catch (PDOException $exception) {
            // SQLite may reject a competing writer after the transaction retries.
            if (DB::connection()->getDriverName() !== 'sqlite' || ((int) ($exception->errorInfo[1] ?? 0) & 0xFF) !== 5) {
                throw $exception;
            }

            return response()->json(['code' => 'doran_identity_busy'], 503);
        }

        if ($user === null) {
            return $this->reject('doran_access_denied', 403);
        }

        // This marker is not a web guard login or a portal device credential.
        $request->session()->regenerate(true);
        $request->session()->put('doran_fixture_candidate_id', $user['id']);
        $request->session()->put('doran_fixture_generation', $user['generation']);

        return response()->json(['id' => $user['id'], 'state' => $user['state']]);
    }

    private function resolveAccount(string $subject, string $username, mixed $email): ?array
    {
        return DB::transaction(function () use ($subject, $username, $email): ?array {
            $query = DB::table('auth_identities')->where('provider', 'doran')->where('provider_subject', $subject);
            $identity = $query->first();
            $user = $identity?->user_id;
            if ($user !== null && DB::table('user_roles')->where('user_id', $user)->where('access_enabled', false)->exists()) {
                return null;
            }

            if (is_string($email) && strlen($email) <= 254 && filter_var($email, FILTER_VALIDATE_EMAIL) !== false
                && DB::table('users')->whereRaw('lower(email) = lower(?)', [$email])->when($user !== null, fn ($query) => $query->where('id', '!=', $user))->doesntExist()) {
                $contact = ['email' => $email];
            } else {
                $contact = [];
            }

            if ($identity === null) {
                $user = DB::table('users')->insertGetId($contact + ['created_at' => now(), 'updated_at' => now()]);
                DB::table('auth_identities')->insert([
                    'user_id' => $user, 'provider' => 'doran', 'provider_subject' => $subject, 'username' => $username,
                ]);
            } else {
                $query->update(['username' => $username]);
                if ($contact !== []) {
                    DB::table('users')->where('id', $user)->update($contact + ['updated_at' => now()]);
                }
            }
            $this->audit('doran_verified', $user);

            $onboarding = DB::table('onboarding_states')->where('user_id', $user)->first();

            return ['id' => $user, 'generation' => (int) ($onboarding->session_generation ?? 0), 'state' => $onboarding->status ?? 'onboarding_required'];
        }, attempts: 3);
    }

    private function validIdentifier(mixed $value): bool
    {
        return is_string($value) && $value !== '' && trim($value) === $value && mb_strlen($value) <= 150;
    }

    private function reject(string $reason, int $status): JsonResponse
    {
        $this->audit($reason);

        return response()->json(['code' => $reason], $status);
    }

    private function audit(string $reason, ?int $user = null): void
    {
        DB::table('auth_audit_events')->insert([
            'reason_code' => $reason, 'user_id' => $user, 'provider' => 'doran', 'created_at' => now(),
        ]);
    }
}
