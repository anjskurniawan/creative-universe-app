<?php

namespace Tests\Feature;

use PHPUnit\Framework\TestCase;
use RuntimeException;
use Tests\Support\P1FixtureBootstrap;

final class P1AuthBoundaryTest extends TestCase
{
    public function testWithoutOptInBootstrapDoesNotLoadFixtureDatabaseOrApplicationRoutes(): void
    {
        // The isolated runner already loaded the fixture bootstrap in its own process.
        // Use a separate PHP process to observe the cold guard without opening another DB.
        $process = proc_open([PHP_BINARY, __DIR__.'/../Support/P1AuthGuardProbe.php'], [
            0 => ['pipe', 'r'], 1 => ['pipe', 'w'], 2 => ['pipe', 'w'],
        ], $pipes);
        self::assertIsResource($process);
        fclose($pipes[0]);
        $result = stream_get_contents($pipes[1]);
        fclose($pipes[1]);
        $errors = stream_get_contents($pipes[2]);
        fclose($pipes[2]);
        self::assertSame(0, proc_close($process));
        self::assertSame('', $errors);
        self::assertSame("P1 guard: no opt-in and wrong target rejected before fixture bootstrap.\n", str_replace("\r\n", "\n", $result));
    }

    public function testRunnerProvidesTwoIndependentVerifiedConnectionsBeforeDdl(): void
    {
        if (! class_exists(P1FixtureBootstrap::class, false)) {
            self::markTestSkipped('Requires the explicit isolated P1 auth bootstrap.');
        }
        $database = P1FixtureBootstrap::$database ?? throw new RuntimeException('P1 preflight did not finish.');
        $first = $database->getConnection();
        $peer = $database->getConnection('peer');
        self::assertNotSame($first->getPdo(), $peer->getPdo());
        $databaseList = static fn ($connection) => array_map(static fn ($row) => (array) $row, $connection->select('PRAGMA database_list'));
        self::assertSame($databaseList($first), $databaseList($peer));
        foreach ([$first, $peer] as $connection) {
            self::assertSame(1, (int) $connection->scalar('PRAGMA foreign_keys'));
            self::assertSame(0, (int) $connection->scalar('SELECT count(*) FROM sqlite_schema'));
        }
    }
}
