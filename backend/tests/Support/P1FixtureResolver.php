<?php

namespace Tests\Support;

use Closure;
use Illuminate\Database\Connection;
use Illuminate\Database\QueryException;

final class P1FixtureResolver
{
    public const ATTEMPTS = 3;

    public array $retryCodes = [];

    public function __construct(private Connection $db) {}

    public function resolve(string $outcome, ?string $id, ?string $name = null, ?Closure $afterMiss = null, string $source = 'doran'): ?int
    {
        if ($outcome !== 'verified' || $source !== 'doran' || $id === null || trim($id) === '' || mb_strlen($id) > 191) {
            return null;
        }

        $pair = ['source' => $source, 'stable_id' => $id];
        $onlyReplay = false;
        for ($attempt = 0; $attempt < self::ATTEMPTS; $attempt++) {
            try {
                return $this->db->transaction(function () use ($pair, $name, $afterMiss, $onlyReplay) {
                    $identity = $this->db->table('account_identities')->where($pair)->first();
                    if ($identity !== null) {
                        $user = $this->db->table('users')->find($identity->user_id);

                        return $user !== null && $user->email === null && $user->password === null
                            && $user->email_verified_at === null && $user->remember_token === null ? (int) $user->id : null;
                    }
                    if ($onlyReplay) {
                        return null;
                    }

                    $afterMiss?->__invoke();
                    $userId = $this->db->table('users')->insertGetId(['name' => $name]);
                    $this->db->table('account_identities')->insert($pair + ['user_id' => $userId]);

                    return (int) $userId;
                });
            } catch (QueryException $exception) {
                // Connection::transaction has already rolled back the entire losing attempt.
                $code = (int) ($exception->errorInfo[1] ?? 0);
                if (($code & 255) === 5) {
                    $this->retryCodes[] = $code;

                    continue;
                }
                if ($code === 2067 && ($exception->errorInfo[2] ?? '') === 'UNIQUE constraint failed: account_identities.source, account_identities.stable_id') {
                    $this->retryCodes[] = $code;
                    $onlyReplay = true;

                    continue;
                }

                return null;
            }
        }

        return null;
    }
}
