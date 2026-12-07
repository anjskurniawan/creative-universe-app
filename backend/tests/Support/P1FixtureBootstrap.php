<?php

namespace Tests\Support;

use Illuminate\Cache\ArrayStore;
use Illuminate\Cache\CacheManager;
use Illuminate\Config\Repository;
use Illuminate\Container\Container;
use Illuminate\Database\Capsule\Manager;
use Illuminate\Support\Facades\Facade;
use PDO;
use Pdo\Sqlite;
use RuntimeException;

require_once dirname(__DIR__, 2).'/vendor/autoload.php';

final class P1FixtureBootstrap
{
    public static ?Manager $database = null;

    public static function boot(): void
    {
        // Standalone Illuminate components only: no app bootstrap, config loader or Dotenv.
        $normalize = static fn (string $path): string => strtolower(str_replace('\\', '/', $path));
        $path = getenv('P1_FIXTURE_SQLITE');
        $parent = $path === false ? false : realpath(dirname($path));
        $checkout = realpath(dirname(__DIR__, 3));
        if ($path === false || $parent === false || $checkout === false || basename($path) !== 'worker.sqlite'
            || $normalize($path) !== $normalize($parent.'/worker.sqlite')
            || str_starts_with($normalize($parent).'/', $normalize(dirname($checkout)).'/')
            || ! str_contains($normalize($parent).'/', '/hermes/cache/scratch/cu-p1-')) {
            throw new RuntimeException('P1 SQLite target is not an isolated canonical scratch path.');
        }
        foreach (['', '-wal', '-shm', '-journal'] as $suffix) {
            if (file_exists($path.$suffix) || is_link($path.$suffix)) {
                throw new RuntimeException('P1 SQLite target or sidecar already exists; refusing reuse.');
            }
        }
        $file = fopen($path, 'xb');
        if ($file === false) {
            throw new RuntimeException('Cannot create a new disposable P1 SQLite file.');
        }
        fclose($file);
        clearstatcache(true, $path);
        $canonical = realpath($path);
        if ($canonical === false || $normalize($canonical) !== $normalize($path)) {
            throw new RuntimeException('P1 SQLite file did not resolve to the approved path.');
        }

        $container = new Container;
        $container->instance('config', new Repository(['cache' => [
            'default' => 'array', 'stores' => ['array' => ['driver' => 'array']],
        ]]));
        $cache = new CacheManager($container);
        if ($cache->getDefaultDriver() !== 'array' || ! $cache->store()->getStore() instanceof ArrayStore) {
            throw new RuntimeException('P1 cache is not process-local array storage.');
        }
        $capsule = new Manager($container);
        $config = [
            'driver' => 'sqlite', 'database' => $canonical, 'prefix' => '',
            'foreign_key_constraints' => true, 'journal_mode' => 'wal', 'busy_timeout' => 0,
            'transaction_mode' => 'DEFERRED', 'options' => [Sqlite::ATTR_EXTENDED_RESULT_CODES => true],
        ];
        $capsule->addConnection($config);
        $capsule->addConnection($config, 'peer');
        $first = $capsule->getConnection();
        $second = $capsule->getConnection('peer');
        foreach ([$first, $second] as $db) {
            $pdo = $db->getPdo();
            $main = $pdo->query('PRAGMA database_list')->fetchAll(PDO::FETCH_ASSOC);
            $effective = count($main) === 1 && $main[0]['name'] === 'main' ? realpath($main[0]['file']) : false;
            if ($pdo->getAttribute(PDO::ATTR_DRIVER_NAME) !== 'sqlite' || $effective === false
                || $normalize($effective) !== $normalize($canonical)
                || (int) $pdo->query('PRAGMA foreign_keys')->fetchColumn() !== 1
                || $pdo->query('PRAGMA journal_mode')->fetchColumn() !== 'wal'
                || (int) $pdo->query('SELECT count(*) FROM sqlite_schema')->fetchColumn() !== 0) {
                throw new RuntimeException('P1 effective SQLite isolation checks failed.');
            }
        }
        if ($first->getPdo() === $second->getPdo()) {
            throw new RuntimeException('P1 needs two independent PDO handles.');
        }

        $container->instance('db', $capsule->getDatabaseManager());
        $container->instance('db.schema', $first->getSchemaBuilder());
        $container->instance('cache', $cache);
        Facade::clearResolvedInstances();
        Facade::setFacadeApplication($container);
        self::$database = $capsule;
        fwrite(STDERR, sprintf("P1 preflight: PHP %s, SQLite %s, fresh canonical scratch/<run>/worker.sqlite, same file / 2 PDOs, FK=ON x2, WAL, cache=array, no application config or dotenv bootstrap.\n", PHP_VERSION, $first->scalar('select sqlite_version()')));
    }
}

P1FixtureBootstrap::boot();
