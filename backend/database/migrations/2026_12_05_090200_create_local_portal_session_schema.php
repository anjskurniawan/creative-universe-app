<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (DB::connection()->getDriverName() !== 'sqlite') {
            throw new LogicException('Portal session schema requires separate verification on non-SQLite databases.');
        }

        Schema::create('user_roles', function (Blueprint $table) {
            $table->foreignId('user_id')->primary()->constrained();
            $table->string('role', 32);
            $table->boolean('access_enabled')->default(false);
        });

        DB::statement(<<<'SQL'
            CREATE TABLE account_device_sessions (
                id INTEGER PRIMARY KEY AUTOINCREMENT,
                user_id INTEGER NOT NULL REFERENCES users(id),
                slot INTEGER,
                token_hash CHAR(64) NOT NULL UNIQUE,
                provider VARCHAR(20) NOT NULL,
                device_label VARCHAR(80) NOT NULL,
                created_at DATETIME NOT NULL,
                last_activity_at DATETIME NOT NULL,
                revoked_at DATETIME,
                UNIQUE (user_id, slot),
                CHECK ((slot IS NOT NULL AND slot IN (1, 2, 3, 4) AND revoked_at IS NULL)
                    OR (slot IS NULL AND revoked_at IS NOT NULL))
            )
            SQL);

        Schema::create('auth_audit_events', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->nullable()->constrained();
            $table->string('provider', 20);
            $table->string('reason_code', 32);
            $table->timestamp('created_at');
        });
    }

    public function down(): void
    {
        foreach (['auth_audit_events', 'account_device_sessions', 'user_roles'] as $table) {
            if (DB::table($table)->exists()) {
                throw new LogicException('Portal session schema rollback requires empty tables.');
            }
        }

        Schema::drop('auth_audit_events');
        Schema::drop('account_device_sessions');
        Schema::drop('user_roles');
    }
};
