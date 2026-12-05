<?php

namespace Tests\Feature;

use App\Services\PortalDeviceSessions;
use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;
use Symfony\Component\HttpKernel\Exception\HttpException;
use Tests\TestCase;

class PortalDeviceContentionTest extends TestCase
{
    public function test_overlapping_writers_cannot_allocate_a_fifth_slot_or_replace_a_revoked_device(): void
    {
        $this->assertSame('testing', app()->environment());
        $this->assertSame(':memory:', config('database.connections.sqlite.database'));
        $scratch = getenv('LOCALAPPDATA').'/hermes/cache/scratch';
        $file = tempnam($scratch, 'cu-be04-');
        $this->assertIsString($file);
        $this->assertSame(realpath($scratch), realpath(dirname($file)));

        try {
            $config = array_replace(config('database.connections.sqlite'), [
                'url' => null, 'database' => $file, 'busy_timeout' => 1, 'foreign_key_constraints' => true,
            ]);
            config(['database.connections.portal_a' => $config, 'database.connections.portal_b' => $config]);
            DB::setDefaultConnection('portal_a');
            $this->assertSame(0, Artisan::call('migrate', ['--database' => 'portal_a']));
            $a = DB::connection('portal_a');
            $b = DB::connection('portal_b');
            $this->assertNotSame($a->getPdo(), $b->getPdo());
            $this->assertSame($a->selectOne('PRAGMA database_list')->file, $b->selectOne('PRAGMA database_list')->file);
            $this->assertSame(1, (int) $b->selectOne('PRAGMA foreign_keys')->foreign_keys);
            $user = $a->table('users')->insertGetId(['name' => 'fixture']);
            $a->table('user_roles')->insert(['user_id' => $user, 'role' => 'admin', 'access_enabled' => true]);
            $service = app(PortalDeviceSessions::class);
            $first = $service->reserve($user, 'first', 'fixture', null);
            $service->reserve($user, 'second', 'fixture', null);
            $service->reserve($user, 'third', 'fixture', null);

            $a->beginTransaction();
            $this->assertNotNull($service->reserve($user, 'fourth', 'fixture', null));
            DB::setDefaultConnection('portal_b');
            try {
                $service->reserve($user, 'fifth', 'fixture', null);
                $this->fail('An overlapping writer acquired a slot before the first transaction committed.');
            } catch (QueryException $exception) {
                $this->assertSame(5, (int) $exception->errorInfo[1]);
            }
            $a->commit();
            $this->assertNull($service->reserve($user, 'fifth', 'fixture', null));
            $this->assertCount(4, $service->devices($user));

            $a->beginTransaction();
            DB::setDefaultConnection('portal_a');
            $this->assertSame(1, $service->revoke($user, $first));
            DB::setDefaultConnection('portal_b');
            try {
                $service->reserve($user, 'replace', 'fixture', $first);
                $this->fail('Replacement bypassed an overlapping revoke.');
            } catch (QueryException $exception) {
                $this->assertSame(5, (int) $exception->errorInfo[1]);
            }
            $a->commit();
            try {
                $service->reserve($user, 'replace', 'fixture', $first);
                $this->fail('Replacement accepted a revoked target.');
            } catch (HttpException $exception) {
                $this->assertSame(404, $exception->getStatusCode());
            }
            $this->assertCount(3, $service->devices($user));
            $this->assertNotNull($service->reserve($user, 'fresh', 'fixture', null));
            $this->assertCount(4, $service->devices($user));
        } finally {
            DB::setDefaultConnection('sqlite');
            DB::purge('portal_a');
            DB::purge('portal_b');
            unlink($file);
        }
    }
}
