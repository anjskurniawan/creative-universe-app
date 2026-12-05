<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Database\Schema\Builder;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public $withinTransaction = false; // Own the transaction; SQLite rebuilds users with multiple statements.

    public function up(): void
    {
        $schema = $this->sqliteSchema();
        $schema->getConnection()->transaction(function () use ($schema) {
            $this->changeUsers($schema, true);

            $schema->create('account_identities', function (Blueprint $table) {
                $table->id();
                $table->foreignId('user_id')->unique()->constrained('users')->restrictOnDelete()->restrictOnUpdate();
                $table->string('source', 32)->collation('BINARY');
                $table->string('stable_id', 191)->collation('BINARY');
                $table->unique(['source', 'stable_id']);
            });

            $schema->create('division_catalog', function (Blueprint $table) {
                $table->id();
                $table->string('code', 32)->collation('BINARY')->unique();
                $table->string('label', 128);
                $table->boolean('is_creative');
                $table->boolean('is_active');
            });
        });
    }

    public function down(): void
    {
        $schema = $this->sqliteSchema();
        $db = $schema->getConnection();
        $db->transaction(function () use ($db, $schema) {
            if ($db->table('account_identities')->exists() || $db->table('users')
                ->whereNull('name')->orWhereNull('email')->orWhereNull('password')->exists()) {
                throw new RuntimeException('P1 rollback requires no identities and no NULL name, email or password.');
            }

            $schema->drop('division_catalog');
            $schema->drop('account_identities');
            $this->changeUsers($schema, false);
        });
    }

    private function sqliteSchema(): Builder
    {
        $db = Schema::getConnection();
        if ($db->getDriverName() !== 'sqlite' || $db->transactionLevel() !== 0 || $db->getPdo()->inTransaction()
            || (int) $db->scalar('PRAGMA foreign_keys') !== 1) {
            throw new RuntimeException('P1 fixture migration requires SQLite with foreign keys enabled and no outer transaction.');
        }

        return $db->getSchemaBuilder();
    }

    private function changeUsers(Builder $schema, bool $nullable): void
    {
        $db = $schema->getConnection();
        $sequence = $db->table('sqlite_sequence')->where('name', 'users')->value('seq');

        // SQLite ignores Laravel's foreign_keys toggles within this transaction. No child FK
        // references users during either rebuild: up creates it later, down drops it first.
        $schema->table('users', function (Blueprint $table) use ($nullable) {
            foreach (['name', 'email', 'password'] as $column) {
                $table->string($column)->nullable($nullable)->change();
            }
        });

        // Rebuilding from live rows alone would allow reuse of deleted native IDs.
        if ($sequence !== null) {
            $db->table('sqlite_sequence')->updateOrInsert(['name' => 'users'], ['seq' => $sequence]);
        }
    }
};
