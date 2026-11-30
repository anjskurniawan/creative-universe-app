<?php

namespace App\Console\Commands;

use App\Models\User;
use Illuminate\Console\Command;
use Illuminate\Database\Query\Builder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

class RecoverLastLocalAdmin extends Command
{
    protected $signature = 'account:recover-last-local-admin {account : ID akun Admin lokal}';

    protected $description = 'Ganti kredensial Admin lokal terakhir melalui shell operator';

    public function handle(): int
    {
        $id = filter_var($this->argument('account'), FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
        if (! app()->environment('local', 'testing') || ! $this->input->isInteractive() || $id === false) {
            $this->error('Gunakan shell lokal interaktif dengan ID akun yang valid.');

            return self::INVALID;
        }
        if (! $this->eligible($id)) {
            $this->error('Target harus satu-satunya Admin lokal aktif dengan identitas lokal.');

            return self::FAILURE;
        }
        if (! $this->confirm('Pulihkan kata sandi akun #'.$id.' dan cabut sesi serta token lamanya?')) {
            return self::FAILURE;
        }
        $password = $this->secret('Kata sandi baru', false);
        $confirmation = $this->secret('Ulangi kata sandi baru', false);
        if (! is_string($password) || mb_strlen($password) < 6 || strlen($password) > 72 || $password !== $confirmation) {
            $this->error('Gunakan minimal 6 karakter, maksimal 72 byte, dan pastikan kedua entri sama.');

            return self::FAILURE;
        }
        $hash = Hash::make($password);
        unset($password, $confirmation);
        $reference = (string) Str::uuid();

        try {
            $recovered = DB::transaction(function () use ($id, $hash, $reference): bool {
                DB::table('users')->where('id', $id)->lockForUpdate()->first();
                $identity = DB::table('auth_identities')->where('user_id', $id)
                    ->where('provider', 'local')->lockForUpdate()->first(['id']);
                if (! $identity || ! $this->eligible($id)) {
                    return false;
                }

                $now = now();
                DB::table('auth_identities')->where('id', $identity->id)->update(['password_hash' => $hash]);
                DB::table('users')->where('id', $id)->increment('session_version');
                DB::table('account_device_sessions')->where('user_id', $id)->whereNull('revoked_at')
                    ->update(['revoked_at' => $now]);
                DB::table('personal_access_tokens')->where('tokenable_type', (new User)->getMorphClass())
                    ->where('tokenable_id', $id)->delete();
                DB::table('operational_audit_events')->insert([
                    'actor_user_id' => null, 'target_user_id' => $id, 'execution_reference' => $reference,
                    'action' => 'recover_last_local_admin', 'target_type' => 'user', 'environment' => app()->environment(),
                    'source' => 'cli', 'status' => 'succeeded', 'requested_at' => $now,
                    'completed_at' => $now, 'result_code' => 'credentials_recovered', 'affected_count' => 1,
                ]);

                return true;
            }, 3);
        } catch (\Throwable $failure) {
            // The database exception can contain the credential hash among query bindings.
            $this->error('Pemulihan gagal. Periksa database dan migrasi sebelum mengulang.');

            return self::FAILURE;
        }
        if (! $recovered) {
            $this->error('Kondisi akun berubah. Pemulihan dibatalkan.');

            return self::FAILURE;
        }

        $this->info('Pemulihan tercatat: '.$reference);

        return self::SUCCESS;
    }

    private function eligible(int $id): bool
    {
        $admins = DB::table('users')->where('access_status', 'active')
            ->whereExists(fn (Builder $query) => $query->selectRaw('1')->from('user_roles')
                ->join('roles', 'roles.id', '=', 'user_roles.role_id')
                ->whereColumn('user_roles.user_id', 'users.id')->whereNull('ended_at')->where('roles.code', 'admin'))
            ->whereExists(fn (Builder $query) => $query->selectRaw('1')->from('auth_identities')
                ->whereColumn('auth_identities.user_id', 'users.id')->where('provider', 'local'))
            ->limit(2)->pluck('id');

        return $admins->count() === 1 && (int) $admins->first() === $id
            && ! DB::table('auth_identities')->where('user_id', $id)->where('provider', 'doran')->exists();
    }
}
