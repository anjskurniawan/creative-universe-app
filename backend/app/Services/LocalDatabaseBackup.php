<?php

namespace App\Services;

use Illuminate\Filesystem\Filesystem;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use RuntimeException;
use SQLite3;
use Throwable;

class LocalDatabaseBackup
{
    public function run(): array
    {
        $connection = DB::connection();
        if (! app()->environment('local', 'testing') || $connection->getDriverName() !== 'sqlite' || ! class_exists(SQLite3::class)) {
            throw new RuntimeException('Backup lokal membutuhkan SQLite dan ekstensi SQLite3.');
        }
        $source = $connection->getDatabaseName();
        if (! is_string($source) || ! is_file($source)) {
            throw new RuntimeException('Database SQLite sumber tidak tersedia sebagai file.');
        }
        $lock = Cache::lock('creative:database-backup', 600);
        if (! $lock->get()) {
            throw new RuntimeException('Backup lain sedang berlangsung.');
        }

        try {
            return $this->snapshot($source);
        } finally {
            $lock->release();
        }
    }

    private function snapshot(string $source): array
    {
        $folder = config('operations.backup_directory');
        $manifest = config('operations.backup_manifest');
        $this->ensureDirectory($folder);
        $this->ensureDirectory(dirname($manifest));
        $id = (string) Str::uuid();
        $staging = $folder.DIRECTORY_SEPARATOR.$id.'.staging';
        $package = $folder.DIRECTORY_SEPARATOR.$id;
        $restore = $folder.DIRECTORY_SEPARATOR.$id.'.restore.tmp';
        $record = ['status' => 'failed', 'scope' => 'database_and_files', 'completed_at' => now()->toIso8601String()];
        try {
            $this->ensureDirectory($staging);
            $database = $staging.DIRECTORY_SEPARATOR.'database.sqlite';
            $this->copy($source, $database);
            $index = ['database_sha256' => $this->hash($database), 'files' => []];
            foreach ($this->references($database) as $key => $expected) {
                $sourceFile = $this->privateFile($key);
                $target = $staging.'/files/'.$key;
                $this->ensureDirectory(dirname($target));
                if (! copy($sourceFile, $target)) {
                    throw new RuntimeException('Berkas privat tidak dapat disalin.');
                }
                $checksum = $this->hash($target);
                if (($expected !== null && ! hash_equals($expected, $checksum)) || ! hash_equals($this->hash($sourceFile), $checksum)) {
                    throw new RuntimeException('Checksum berkas privat gagal atau berkas berubah saat backup.');
                }
                $index['files'][$key] = $checksum;
            }
            $this->publish($staging.'/manifest.json', $index);
            $record['completed_at'] = now()->toIso8601String();
            $record['restore_tested_at'] = now()->toIso8601String();
            $record['restore_status'] = 'failed';
            $this->restorePackage($staging, $restore);
            if (! rename($staging, $package)) {
                throw new RuntimeException('Paket backup tidak dapat diterbitkan.');
            }
            $record['status'] = 'success';
            $record['restore_status'] = 'success';
            $this->publish($manifest, $record);

            return $record + ['backup_id' => $id, 'files' => count($index['files'])];
        } catch (Throwable $failure) {
            $this->publish($manifest, $record);
            throw $failure;
        } finally {
            $disk = new Filesystem();
            $disk->deleteDirectory($staging);
            $disk->deleteDirectory($restore);
        }
    }

    public function restore(string $id): string
    {
        if (! app()->environment('local', 'testing') || ! Str::isUuid($id)) {
            throw new RuntimeException('Restore uji membutuhkan ID backup dan lingkungan lokal.');
        }

        $folder = config('operations.backup_directory');
        $target = $folder.DIRECTORY_SEPARATOR.Str::uuid().'.restored';
        try {
            $this->restorePackage($folder.DIRECTORY_SEPARATOR.$id, $target);
        } catch (Throwable $failure) {
            (new Filesystem())->deleteDirectory($target);
            throw $failure;
        }

        return $target;
    }

    private function restorePackage(string $package, string $target): void
    {
        $manifest = $package.'/manifest.json';
        if (! is_file($manifest)) {
            throw new RuntimeException('Manifest paket backup tidak ditemukan.');
        }
        $index = json_decode(file_get_contents($manifest), true, flags: JSON_THROW_ON_ERROR);
        $database = $package.'/database.sqlite';
        if (! is_array($index['files'] ?? null) || ! is_string($index['database_sha256'] ?? null)
            || ! hash_equals($index['database_sha256'], $this->hash($database))) {
            throw new RuntimeException('Checksum database paket tidak cocok.');
        }
        $references = $this->references($database);
        if (array_keys($references) !== array_keys($index['files'])) {
            throw new RuntimeException('Manifest dan referensi berkas database tidak cocok.');
        }
        $this->ensureDirectory($target);
        $this->copy($database, $target.'/database.sqlite');
        $this->assertRestored($database, $target.'/database.sqlite');
        $this->ensureDirectory($target.'/files');
        foreach ($references as $key => $expected) {
            $file = $package.'/files/'.$key;
            $destination = $target.'/files/'.$key;
            $this->ensureDirectory(dirname($destination));
            $checksum = $index['files'][$key];
            if (! is_string($checksum) || ($expected !== null && ! hash_equals($expected, $checksum))
                || ! hash_equals($checksum, $this->hash($file)) || ! copy($file, $destination)
                || ! hash_equals($checksum, $this->hash($destination))) {
                throw new RuntimeException('Checksum berkas hasil restore tidak cocok.');
            }
        }
    }

    private function references(string $database): array
    {
        $sqlite = new SQLite3($database, SQLITE3_OPEN_READONLY);
        $sqlite->enableExceptions(true);
        $references = [];
        try {
            foreach ([
                ['SELECT profile_picture_key AS storage_key, NULL AS sha256 FROM users WHERE profile_picture_key IS NOT NULL', 'profile-photos'],
                ['SELECT storage_key, sha256 FROM message_attachments', 'messages'],
                ['SELECT storage_key, sha256 FROM support_ticket_attachments', 'support-tickets'],
            ] as [$sql, $directory]) {
                $rows = $sqlite->query($sql);
                while ($row = $rows->fetchArray(SQLITE3_ASSOC)) {
                    $key = $row['storage_key'];
                    if (! is_string($key) || ! preg_match('~\A'.$directory.'/[a-zA-Z0-9_-]+\.[a-zA-Z0-9]+\z~D', $key)) {
                        throw new RuntimeException('Database memuat referensi berkas privat yang tidak valid.');
                    }
                    if (array_key_exists($key, $references) && $references[$key] !== $row['sha256']) {
                        throw new RuntimeException('Database memuat checksum berkas yang bertentangan.');
                    }
                    $references[$key] = $row['sha256'];
                }
                $rows->finalize();
            }
        } finally {
            $sqlite->close();
        }
        ksort($references, SORT_STRING);

        return $references;
    }

    private function privateFile(string $key): string
    {
        $disk = Storage::disk('local');
        $root = realpath($disk->path(''));
        $file = realpath($disk->path($key));
        if ($root === false || $file === false || ! is_file($file)
            || ! str_starts_with($file, rtrim($root, '/\\').DIRECTORY_SEPARATOR)) {
            throw new RuntimeException('Berkas privat yang dirujuk database tidak ditemukan.');
        }

        return $file;
    }

    private function hash(string $file): string
    {
        $checksum = is_file($file) ? hash_file('sha256', $file) : false;
        if ($checksum === false) {
            throw new RuntimeException('Berkas backup atau restore hilang atau tidak dapat dibaca.');
        }

        return $checksum;
    }

    private function ensureDirectory(string $directory): void
    {
        if (! is_dir($directory) && ! mkdir($directory, 0700, true) && ! is_dir($directory)) {
            throw new RuntimeException('Direktori backup tidak dapat dibuat.');
        }
    }

    private function copy(string $source, string $destination): void
    {
        $sourceDb = new SQLite3($source, SQLITE3_OPEN_READONLY);
        try {
            $target = new SQLite3($destination, SQLITE3_OPEN_READWRITE | SQLITE3_OPEN_CREATE);
            try {
                $sourceDb->enableExceptions(true);
                $target->enableExceptions(true);
                $sourceDb->busyTimeout(5000);
                $target->busyTimeout(5000);
                if (! $sourceDb->backup($target)) {
                    throw new RuntimeException('Salinan SQLite gagal ditulis.');
                }
            } finally {
                $target->close();
            }
        } finally {
            $sourceDb->close();
        }
    }

    private function assertRestored(string $backup, string $restore): void
    {
        $original = new SQLite3($backup, SQLITE3_OPEN_READONLY);
        try {
            $restored = new SQLite3($restore, SQLITE3_OPEN_READONLY);
            try {
                if ($restored->querySingle('PRAGMA integrity_check') !== 'ok'
                    || $restored->querySingle('PRAGMA foreign_key_check', true) !== []
                    || (int) $original->querySingle('SELECT COUNT(*) FROM migrations') !== (int) $restored->querySingle('SELECT COUNT(*) FROM migrations')
                    || (int) $original->querySingle('SELECT COUNT(*) FROM users') !== (int) $restored->querySingle('SELECT COUNT(*) FROM users')) {
                    throw new RuntimeException('Hasil restore tidak lolos pemeriksaan SQLite.');
                }
            } finally {
                $restored->close();
            }
        } finally {
            $original->close();
        }
    }

    private function publish(string $manifest, array $record): void
    {
        $temp = $manifest.'.'.Str::uuid().'.tmp';
        try {
            $content = json_encode($record, JSON_THROW_ON_ERROR | JSON_PRETTY_PRINT);
            if (file_put_contents($temp, $content, LOCK_EX) !== strlen($content) || ! rename($temp, $manifest)) {
                throw new RuntimeException('Laporan backup tidak dapat disimpan.');
            }
        } finally {
            if (is_file($temp)) {
                @unlink($temp);
            }
        }
    }
}
