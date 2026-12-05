<?php

namespace Tests\Feature;

use Database\Seeders\P1FixtureDivisionCatalogSeeder;
use Fiber;
use Illuminate\Database\Connection;
use Illuminate\Database\QueryException;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use RuntimeException;
use Tests\Support\P1FixtureBootstrap;
use Tests\Support\P1FixtureResolver;

final class P1FixturePersistenceTest extends TestCase
{
    private Connection $db;
    private Connection $peer;

    protected function setUp(): void
    {
        $capsule = class_exists(P1FixtureBootstrap::class, false) ? P1FixtureBootstrap::$database : null;
        if ($capsule === null) {
            self::markTestSkipped('Run the P1 fixture suite with its isolated bootstrap and --no-configuration.');
        }
        $this->db = $capsule->getConnection();
        $this->peer = $capsule->getConnection('peer');
    }

    protected function tearDown(): void
    {
        if (isset($this->db)) {
            $schema = $this->db->getSchemaBuilder();
            foreach (['account_identities', 'division_catalog', 'sessions', 'password_reset_tokens', 'users', 'cache', 'cache_locks', 'jobs', 'job_batches', 'failed_jobs', 'personal_access_tokens'] as $table) {
                $schema->dropIfExists($table);
            }
        }
    }

    private function native(): void
    {
        foreach (glob(dirname(__DIR__, 2).'/database/migrations/*.php') as $path) {
            if (! str_ends_with($path, '_prepare_p1_fixture_persistence.php')) {
                (require $path)->up();
            }
        }
    }

    private function migration(): object
    {
        return require dirname(__DIR__, 2).'/database/migrations/2026_12_05_041230_prepare_p1_fixture_persistence.php';
    }

    private function local(): int
    {
        return $this->db->table('users')->insertGetId([
            'name' => 'Fixture Local', 'email' => 'local-01@example.invalid',
            'password' => password_hash('p1-synthetic-local-only', PASSWORD_BCRYPT),
            'email_verified_at' => '2026-01-01 00:00:00', 'remember_token' => 'fixture-only',
        ]);
    }

    private function baseline(): int
    {
        $id = $this->local();
        $this->db->table('sessions')->insert(['id' => 'fixture-session', 'user_id' => $id, 'payload' => 'fixture', 'last_activity' => 1]);
        $this->db->table('password_reset_tokens')->insert(['email' => 'local-01@example.invalid', 'token' => 'fixture']);
        $deleted = $this->db->table('users')->insertGetId(['name' => 'Fixture Deleted', 'email' => 'deleted@example.invalid', 'password' => 'fixture']);
        $this->db->table('users')->delete($deleted);

        return $id;
    }

    private function state(): string
    {
        $state = ['schema' => $this->peer->select('SELECT name, sql FROM sqlite_schema ORDER BY name')];
        foreach (['users', 'sessions', 'password_reset_tokens', 'account_identities', 'division_catalog', 'sqlite_sequence'] as $table) {
            if ($this->peer->getSchemaBuilder()->hasTable($table) || $table === 'sqlite_sequence') {
                $state[$table] = $this->peer->table($table)->orderByRaw('rowid')->get()->all();
            }
        }

        // Compare all values without dumping fixture credentials or token columns on failure.
        return hash('sha256', serialize($state));
    }

    private function nullability(bool $nullable): void
    {
        $columns = array_column($this->db->select('PRAGMA table_info(users)'), 'notnull', 'name');
        foreach (['name', 'email', 'password'] as $column) {
            self::assertSame($nullable ? 0 : 1, $columns[$column]);
        }
        $index = array_column($this->db->select('PRAGMA index_list(users)'), 'unique', 'name');
        self::assertSame(1, $index['users_email_unique']);
        self::assertSame(['email'], array_column($this->db->select('PRAGMA index_info(users_email_unique)'), 'name'));
        self::assertSame(1, (int) $this->db->scalar('PRAGMA foreign_keys'));
    }

    public function testFreshSchemaAndConstraints(): void
    {
        $this->native();
        $this->migration()->up();
        $this->nullability(true);
        self::assertSame(0, $this->db->table('account_identities')->count());
        self::assertSame(0, $this->db->table('division_catalog')->count());
        $local = $this->local();
        $this->constraint(2067, fn () => $this->local());
        $resolver = new P1FixtureResolver($this->db);
        $one = $resolver->resolve('verified', 'E01');
        $two = $resolver->resolve('verified', 'E02');
        self::assertNotNull($one);
        self::assertNotNull($two);
        self::assertNotSame($one, $two);
        self::assertSame(2, $this->db->table('users')->whereNull('email')->count());
        $pair = ['source' => 'doran', 'stable_id' => 'E01'];
        $table = $this->db->table('account_identities');
        $this->constraint(787, fn () => $table->insert(['source' => 'doran', 'stable_id' => 'orphan', 'user_id' => 99999]));
        $this->constraint(1811, fn () => $this->db->table('users')->delete($one));
        $this->constraint(1811, fn () => $this->db->table('users')->where('id', $one)->update(['id' => 99999]));
        $this->constraint(2067, fn () => $table->insert($pair + ['user_id' => $local]));
        $this->constraint(2067, fn () => $table->insert(['source' => 'doran', 'stable_id' => 'second', 'user_id' => $one]));
        self::assertNotNull($resolver->resolve('verified', 'e01'));
        foreach (['account_identities' => ['source', 'stable_id'], 'division_catalog' => ['code']] as $name => $fields) {
            $sql = $this->db->table('sqlite_schema')->where('name', $name)->value('sql');
            foreach ($fields as $field) {
                self::assertMatchesRegularExpression('/"'.preg_quote($field, '/').'"[^,]+collate [\'"]?binary/i', $sql);
            }
        }
    }

    private function constraint(int $code, callable $write): void
    {
        try {
            $write();
            self::fail('Expected SQLite constraint failure.');
        } catch (QueryException $error) {
            self::assertSame($code, (int) $error->errorInfo[1]);
        }
    }

    public function testUpgradeDownAndUpPreserveBaseline(): void
    {
        $this->native();
        $id = $this->baseline();
        $migration = $this->migration();
        $before = $this->legacy();
        $migration->up();
        $this->nullability(true);
        self::assertSame($before, $this->legacy());
        self::assertSame($id, (int) $this->db->table('sessions')->value('user_id'));
        self::assertSame([], $this->db->select('PRAGMA foreign_key_list(sessions)'));
        (new P1FixtureDivisionCatalogSeeder)->run();
        $migration->down();
        $this->nullability(false);
        self::assertSame($before, $this->legacy());
        self::assertFalse($this->db->getSchemaBuilder()->hasTable('division_catalog'));
        self::assertFalse($this->db->getSchemaBuilder()->hasTable('account_identities'));
        $migration->up();
        $this->nullability(true);
        self::assertSame($before, $this->legacy());
        self::assertSame(0, $this->db->table('division_catalog')->count());
    }

    private function legacy(): string
    {
        return hash('sha256', serialize([
            $this->peer->select("SELECT name, sql FROM sqlite_schema WHERE tbl_name IN ('sessions', 'password_reset_tokens') ORDER BY name"),
            $this->peer->table('sessions')->get()->all(), $this->peer->table('password_reset_tokens')->get()->all(),
            $this->peer->table('users')->get()->all(), $this->peer->table('sqlite_sequence')->where('name', 'users')->value('seq'),
        ]));
    }

    public static function guards(): array
    {
        return [['name'], ['email'], ['password'], ['identity']];
    }

    #[DataProvider('guards')]
    public function testDownGuardDoesNotMutate(string $guard): void
    {
        $this->native();
        $id = $this->baseline();
        $migration = $this->migration();
        $migration->up();
        (new P1FixtureDivisionCatalogSeeder)->run();
        if ($guard === 'identity') {
            $this->db->table('account_identities')->insert(['user_id' => $id, 'source' => 'doran', 'stable_id' => 'E01']);
        } else {
            $this->db->table('users')->where('id', $id)->update([$guard => null]);
        }
        $before = $this->state();
        try {
            $migration->down();
            self::fail('Down guard did not fire.');
        } catch (RuntimeException $error) {
            self::assertStringStartsWith('P1 rollback requires', $error->getMessage());
        }
        self::assertSame($before, $this->state());
        $this->nullability(true);
    }

    public static function ddlFailures(): array
    {
        return [['up', 'create table "division_catalog"'], ['up', 'alter table "__temp__users"'], ['down', 'alter table "__temp__users"']];
    }

    #[DataProvider('ddlFailures')]
    public function testPartialDdlRollsBack(string $direction, string $sqlPrefix): void
    {
        $this->native();
        $this->baseline();
        $migration = $this->migration();
        if ($direction === 'down') {
            $migration->up();
            (new P1FixtureDivisionCatalogSeeder)->run();
        }
        $before = $this->state();
        $hit = false;
        $armed = true;
        $this->db->beforeExecuting(function (string $sql) use ($sqlPrefix, &$hit, &$armed) {
            if ($armed && str_starts_with(strtolower($sql), $sqlPrefix)) {
                $hit = true;
                self::assertTrue($this->db->getPdo()->inTransaction());
                $table = str_contains($sqlPrefix, '__temp__') ? '__temp__users' : 'account_identities';
                $present = $this->db->getPdo()->query("SELECT count(*) FROM sqlite_schema WHERE name = '$table'")->fetchColumn();
                self::assertSame(1, (int) $present);
                // Cause a real SQLite DDL error after earlier DDL has succeeded on this handle.
                $this->db->getPdo()->exec('CREATE TABLE '.$table.' (id INTEGER)');
            }
        });
        try {
            $migration->$direction();
            self::fail('Injected DDL failure did not fire.');
        } catch (\PDOException $error) {
            self::assertStringContainsString('already exists', $error->getMessage());
        } finally {
            $armed = false;
        }
        self::assertTrue($hit);
        self::assertSame(0, $this->db->transactionLevel());
        self::assertSame($before, $this->state());
        $this->nullability($direction === 'down');
    }

    public function testCatalogWriterAndStableCode(): void
    {
        $this->native();
        $this->migration()->up();
        $seeder = new P1FixtureDivisionCatalogSeeder;
        $seeder->run();
        $seeder->run();
        $catalog = $this->db->table('division_catalog');
        self::assertSame(2, $catalog->count());
        $old = (array) $catalog->where('code', 'DEV-CREATIVE')->first();
        $renamed = array_replace($old, ['label' => 'Renamed fixture', 'is_active' => 0]);
        $seeder->write($old['code'], $renamed['label'], 0, 0);
        self::assertSame($renamed, (array) $catalog->first());
        $duplicate = $old;
        unset($duplicate['id']);
        $this->constraint(2067, fn () => $this->db->table('division_catalog')->insert($duplicate));
        $seeder->write('dev-creative', 'Renamed fixture', 0, 1);
        self::assertSame(3, $this->db->table('division_catalog')->count());
        $before = $this->state();
        foreach ([[' ', 'Label', 0, 1], [str_repeat('X', 33), 'Label', 0, 1], ['OK', str_repeat('X', 129), 0, 1], ['OK', 'Label', '1', 1], ['OK', 'Label', 1, 2]] as $args) {
            try {
                $seeder->write(...$args);
                self::fail('Invalid writer input was accepted.');
            } catch (\InvalidArgumentException) {
                self::assertSame($before, $this->state());
            }
        }
    }

    public function testResolutionIsFailClosedAndRollsBackUserOnIdentityFailure(): void
    {
        $this->native();
        $local = $this->baseline();
        $this->migration()->up();
        $resolver = new P1FixtureResolver($this->db);
        $before = $this->state();
        foreach ([['denied', 'E01'], ['unavailable', 'E01'], ['unusable', 'E01'], ['verified', null], ['verified', ' '], ['verified', str_repeat('X', 192)], ['verified', 'E01', null, null, 'Doran']] as $input) {
            self::assertNull($resolver->resolve(...$input));
            self::assertSame($before, $this->state());
        }
        $one = $resolver->resolve('verified', 'E01');
        self::assertNotNull($one);
        $row = (array) $this->db->table('users')->find($one);
        foreach (['name', 'email', 'password', 'email_verified_at', 'remember_token'] as $field) {
            self::assertNull($row[$field]);
        }
        $before = $this->state();
        self::assertSame($one, $resolver->resolve('verified', 'E01', 'Changed Fixture'));
        self::assertSame($before, $this->state());
        $two = $resolver->resolve('verified', 'E02', 'Fixture Local');
        self::assertNotNull($two);
        self::assertNotSame($local, $two);
        self::assertNotSame($one, $two);
        $this->db->table('account_identities')->insert(['source' => 'doran', 'stable_id' => 'ambiguous', 'user_id' => $local]);
        $before = $this->state();
        self::assertNull($resolver->resolve('verified', 'ambiguous'));
        self::assertSame($before, $this->state());
        $this->db->unprepared("CREATE TRIGGER p1_reject_identity BEFORE INSERT ON account_identities BEGIN SELECT RAISE(ABORT, 'fixture'); END");
        $before = $this->state();
        self::assertNull($resolver->resolve('verified', 'E03'));
        self::assertSame($before, $this->state());
        self::assertSame([], $resolver->retryCodes);
    }

    public static function orders(): array
    {
        return [[false], [true]];
    }

    #[DataProvider('orders')]
    public function testOverlapOfTwoIndependentTransactions(bool $reverse): void
    {
        $this->native();
        $this->migration()->up();
        $a = new P1FixtureResolver($this->db);
        $b = new P1FixtureResolver($this->peer);
        $left = new Fiber(fn () => $a->resolve('verified', 'E01', 'Left fixture', fn () => Fiber::suspend('left missed')));
        $right = new Fiber(fn () => $b->resolve('verified', 'E01', 'Right fixture', fn () => Fiber::suspend('right missed')));
        self::assertSame('left missed', $left->start());
        self::assertSame('right missed', $right->start());
        self::assertSame(1, $this->db->transactionLevel());
        self::assertSame(1, $this->peer->transactionLevel());
        [$winner, $loser, $loserResolver] = $reverse ? [$right, $left, $a] : [$left, $right, $b];
        $winner->resume();
        $loser->resume();
        self::assertTrue($winner->isTerminated() && $loser->isTerminated());
        self::assertNotNull($winner->getReturn());
        self::assertSame($winner->getReturn(), $loser->getReturn());
        self::assertSame([517], $loserResolver->retryCodes, 'Expected SQLITE_BUSY_SNAPSHOT, not SQLITE_CONSTRAINT_UNIQUE.');
        self::assertSame(1, $this->peer->table('users')->count());
        self::assertSame(1, $this->peer->table('account_identities')->count());
        self::assertSame($winner->getReturn(), (int) $this->peer->table('account_identities')->value('user_id'));
        self::assertSame([], $this->peer->select('PRAGMA foreign_key_check'));
    }
}
