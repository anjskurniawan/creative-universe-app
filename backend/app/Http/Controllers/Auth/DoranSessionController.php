<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Services\AccountDevices;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

class DoranSessionController extends Controller
{
    public function store(Request $request): JsonResponse
    {
        $input = $request->validate([
            'username' => ['required', 'string', 'max:150'],
            'password' => ['required', 'string', 'max:1024'],
        ]);
        $url = config('doran.url');
        $key = config('doran.key');
        $field = config('doran.subject_field');
        if (! $url || parse_url($url, PHP_URL_SCHEME) !== 'https' || ! $key || ! $field) {
            $this->providerFailure($request, 'provider_unconfigured', 'Konfigurasi identitas Doran belum lengkap.');
        }

        try {
            $response = Http::acceptJson()->connectTimeout(5)->timeout(15)->withoutRedirecting()
                ->withQueryParameters(['X-API-KEY' => $key])
                ->post($url, $input + ['X-API-KEY' => $key, 'from' => 'creative']);
        } catch (ConnectionException $failure) {
            $cause = $failure->getPrevious();
            $errno = $cause instanceof \GuzzleHttp\Exception\ConnectException
                ? ($cause->getHandlerContext()['errno'] ?? null) : null;
            $reason = match ($errno) {
                6 => 'provider_dns_failed',
                28 => 'provider_timeout',
                35, 51, 58, 60, 77 => 'provider_tls_failed',
                default => 'provider_connection_failed',
            };
            $this->providerFailure($request, $reason, 'Layanan Doran belum dapat dihubungi.');
        }

        if ($response->serverError() || in_array($response->status(), [429, 403], true) || $response->redirect()) {
            $this->providerFailure($request, 'provider_http_'.$response->status(), 'Layanan Doran belum dapat digunakan.');
        }
        $result = $response->json('status');
        if (! $response->successful() || ! in_array($result, [true, 'success'], true)) {
            $reason = match (true) {
                $response->status() === 401 => 'invalid_credentials',
                ! $response->successful() => 'provider_http_'.$response->status(),
                $result === false => 'provider_login_rejected',
                default => 'provider_unrecognized_login_status',
            };
            app(AccountDevices::class)->audit($request, 'doran', 'failed', null, $reason);
            abort(401, 'Kredensial Doran tidak valid.');
        }

        $subject = $response->json($field);
        if (! (is_string($subject) || is_int($subject)) || trim((string) $subject) === '' || mb_strlen((string) $subject) > 150) {
            app(AccountDevices::class)->audit($request, 'doran', 'failed', null, 'invalid_identity');
            abort(502, 'Respons Doran tidak memuat ID karyawan yang valid.');
        }
        $subject = (string) $subject;
        $username = $response->json('username');
        abort_unless(is_string($username) && trim($username) !== '' && mb_strlen($username) <= 150, 502, 'Respons Doran tidak memuat username yang valid.');
        $email = $response->json('email');
        $email = is_string($email) && strlen($email) <= 254 && filter_var($email, FILTER_VALIDATE_EMAIL) ? $email : null;

        try {
            $id = DB::transaction(function () use ($subject, $username): int {
                $identities = DB::table('auth_identities')->where('provider', 'doran');
                $identity = (clone $identities)->where('provider_subject', $subject)->lockForUpdate()->first();
                abort_if((clone $identities)->where('username', $username)->where('provider_subject', '!=', $subject)->exists(), 409, 'Identitas Doran perlu ditinjau.');
                if ($identity) {
                    DB::table('auth_identities')->where('id', $identity->id)->update(['username' => $username]);

                    return $identity->user_id;
                }

                $id = DB::table('users')->insertGetId(['name' => $username, 'password' => '', 'created_at' => now(), 'updated_at' => now()]);
                DB::table('auth_identities')->insert(['user_id' => $id, 'provider' => 'doran', 'provider_subject' => $subject, 'username' => $username]);

                return $id;
            }, 3);
        } catch (UniqueConstraintViolationException) {
            abort(409, 'Identitas Doran berubah. Coba masuk kembali.');
        }

        $account = DB::table('users')->where('id', $id)->first(['access_status', 'session_version']);
        abort_unless($account?->access_status === 'active', 403, 'Akses akun ditangguhkan.');

        if ($email !== null) {
            try {
                DB::table('users')->where('id', $id)->update([
                    'email' => $email, 'updated_at' => now(),
                ]);
            } catch (UniqueConstraintViolationException) {
                // An email already used by another account is never used to link identities.
            }
        }

        $request->session()->invalidate();
        Auth::guard('web')->loginUsingId($id);
        $request->session()->regenerateToken();
        $request->session()->put('auth_provider', 'doran');
        $request->session()->put('account_session_version', (int) $account->session_version);
        $request->session()->put('doran_email', $email);

        app(AccountDevices::class)->register($request);
        app(AccountDevices::class)->audit($request, 'doran', 'success', $id);

        return app(LocalSessionController::class)->show($request);
    }

    private function providerFailure(Request $request, string $reason, string $message): never
    {
        app(AccountDevices::class)->audit($request, 'doran', 'failed', null, $reason);
        Log::warning('Integrasi login Doran gagal.', ['reason_code' => $reason]);

        abort(503, $message);
    }
}
