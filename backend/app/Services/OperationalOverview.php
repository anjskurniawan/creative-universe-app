<?php

namespace App\Services;

use DateTimeImmutable;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;
use Throwable;

class OperationalOverview
{
    private const SERVICES = ['database', 'doran', 'queue', 'migrations', 'backup'];

    public function overview(): array
    {
        $runs = DB::table('service_checks')->where('service_code', 'database')->orderByDesc('id')->limit(10)
            ->get(['run_id', 'checked_at', 'source', 'actor_user_id']);
        $checks = DB::table('service_checks')->whereIn('run_id', $runs->pluck('run_id'))->get()->groupBy('run_id');
        $history = $runs->map(function ($run) use ($checks) {
            $checkedAt = Carbon::parse($run->checked_at);

            return [
                'id' => $run->run_id,
                'checked_at' => $checkedAt->toIso8601String(),
                'source' => $run->source,
                'actor_user_id' => $run->actor_user_id === null ? null : (int) $run->actor_user_id,
                'stale' => $checkedAt->lt(now()->subMinutes(config('operations.stale_after_minutes'))),
                'checks' => $checks[$run->run_id]->mapWithKeys(fn ($row) => [$row->service_code => [
                    'status' => $row->status,
                    'result_code' => $row->result_code,
                    'details' => $row->details === null ? null : json_decode($row->details, true, flags: JSON_THROW_ON_ERROR),
                ]])->all(),
            ];
        });

        return ['latest' => $history->first(), 'history' => $history->all(), 'services' => self::SERVICES];
    }

    public function run(string $source, ?int $actorUserId = null): ?array
    {
        $lock = Cache::lock('creative:operational-overview', 300);
        if (! $lock->get()) {
            return null;
        }

        try {
            $previous = $this->overview()['latest']['checks'] ?? [];
            $checks = [
                'database' => $this->probe('database', function () {
                    DB::select('SELECT 1');

                    return $this->result('healthy', 'database_responded');
                }),
                'doran' => $this->probe('doran', fn () => $this->doran()),
                'queue' => $this->probe('queue', fn () => $this->queue()),
                'migrations' => $this->probe('migrations', fn () => $this->migrations()),
                'backup' => $this->probe('backup', fn () => $this->backup()),
            ];
            $id = (string) Str::uuid();
            $checkedAt = now();
            $rows = [];
            foreach ($checks as $service => $check) {
                $rows[] = [
                    'run_id' => $id, 'service_code' => $service, 'checked_at' => $checkedAt,
                    'source' => $source, 'actor_user_id' => $actorUserId,
                    ...$check, 'details' => $check['details'] === null ? null : json_encode($check['details'], JSON_THROW_ON_ERROR),
                ];
            }
            DB::table('service_checks')->insert($rows);

            foreach ($checks as $service => $check) {
                if (in_array($check['status'], ['failed', 'warning'], true)
                    && ($previous[$service]['result_code'] ?? null) !== $check['result_code']) {
                    Log::warning('Pemeriksaan operasional perlu perhatian.', [
                        'service' => $service, 'result_code' => $check['result_code'], 'run_id' => $id,
                    ]);
                }
            }

            return ['id' => $id, 'checked_at' => $checkedAt->toIso8601String(), 'source' => $source,
                'actor_user_id' => $actorUserId, 'stale' => false, 'checks' => $checks];
        } finally {
            $lock->release();
        }
    }

    private function probe(string $service, callable $callback): array
    {
        try {
            return $callback();
        } catch (Throwable) {
            return $this->result('failed', $service.'_check_failed');
        }
    }

    private function doran(): array
    {
        $url = config('doran.health_url');
        if (! is_string($url) || $url === '') {
            return $this->result('unavailable', 'health_endpoint_unconfigured');
        }
        $parts = parse_url($url);
        if (filter_var($url, FILTER_VALIDATE_URL) === false || ($parts['scheme'] ?? null) !== 'https'
            || isset($parts['user']) || isset($parts['pass']) || isset($parts['query']) || isset($parts['fragment'])) {
            return $this->result('failed', 'health_endpoint_invalid');
        }

        try {
            $response = Http::connectTimeout(3)->timeout(5)->withoutRedirecting()->get($url);
        } catch (ConnectionException) {
            return $this->result('failed', 'health_endpoint_unreachable');
        }

        return $this->result($response->successful() ? 'healthy' : 'failed', 'http_'.$response->status());
    }

    private function queue(): array
    {
        $queue = config('queue.connections.'.config('queue.default'), []);
        $driver = $queue['driver'] ?? null;
        if ($driver === null) {
            return $this->result('unavailable', 'queue_unconfigured');
        }
        if ($driver !== 'database') {
            return $this->result('unavailable', $driver === 'sync' ? 'queue_runs_sync' : 'queue_probe_unsupported', ['driver' => $driver]);
        }

        $connection = DB::connection($queue['connection'] ?? null);
        if (! $connection->getSchemaBuilder()->hasTable($queue['table'])) {
            return $this->result('failed', 'queue_table_missing', ['driver' => $driver]);
        }
        $pending = $connection->table($queue['table'])->whereNull('reserved_at')->count();
        $threshold = filter_var(config('operations.queue_pending_warning'), FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
        $warn = $threshold !== false && $pending >= $threshold;

        return $this->result($warn ? 'warning' : 'healthy', $warn ? 'queue_pending_threshold' : 'queue_table_responded', [
            'driver' => $driver, 'pending' => $pending, 'warning_threshold' => $threshold === false ? null : $threshold,
        ]);
    }

    private function migrations(): array
    {
        $migrator = app('migrator');
        if (! $migrator->repositoryExists()) {
            return $this->result('failed', 'migration_repository_missing');
        }
        $known = array_keys($migrator->getMigrationFiles([...$migrator->paths(), database_path('migrations')]));
        $ran = $migrator->getRepository()->getRan();
        $pending = count(array_diff($known, $ran));
        $unknown = count(array_diff($ran, $known));

        return $this->result($pending || $unknown ? 'warning' : 'healthy', $unknown ? 'migration_history_differs'
            : ($pending ? 'migrations_pending' : 'migrations_current'), [
            'applied' => count(array_intersect($known, $ran)), 'pending' => $pending, 'unknown' => $unknown,
        ]);
    }

    private function backup(): array
    {
        $path = config('operations.backup_manifest');
        if (! is_file($path)) {
            return $this->result('unavailable', 'backup_status_unreported');
        }
        $raw = @file_get_contents($path, false, null, 0, 8193);
        $record = is_string($raw) && strlen($raw) <= 8192 ? json_decode($raw, true) : null;
        if (! is_array($record) || ! in_array($record['status'] ?? null, ['success', 'failed'], true)
            || ! in_array($record['scope'] ?? null, ['database', 'files', 'database_and_files'], true)
            || ! $this->validTimestamp($record['completed_at'] ?? null)
            || (isset($record['restore_tested_at']) && ! $this->validTimestamp($record['restore_tested_at']))) {
            return $this->result('failed', 'backup_status_invalid');
        }
        $restored = $record['restore_tested_at'] ?? null;
        $succeeded = $record['status'] === 'success';

        return $this->result($succeeded ? ($restored === null ? 'warning' : 'healthy') : 'failed',
            $succeeded ? ($restored === null ? 'backup_restore_unreported' : 'backup_reported') : 'backup_failed', [
                'scope' => $record['scope'], 'completed_at' => $record['completed_at'], 'restore_tested_at' => $restored,
            ]);
    }

    private function validTimestamp(mixed $value): bool
    {
        if (! is_string($value) || ! preg_match('/^\d{4}-\d{2}-\d{2}T\d{2}:\d{2}:\d{2}(?:Z|[+-]\d{2}:\d{2})$/D', $value)) {
            return false;
        }
        $date = DateTimeImmutable::createFromFormat(DATE_ATOM, str_replace('Z', '+00:00', $value));

        return $date !== false && $date->format(DATE_ATOM) === str_replace('Z', '+00:00', $value) && $date <= now();
    }

    private function result(string $status, string $code, ?array $details = null): array
    {
        return ['status' => $status, 'result_code' => $code, 'details' => $details];
    }
}
