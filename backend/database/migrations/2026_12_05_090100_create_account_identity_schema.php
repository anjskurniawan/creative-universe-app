<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        $this->requireEmptyAccountStore();

        Schema::table('users', function (Blueprint $table) {
            $table->string('name', 150)->nullable()->change();
            $table->string('email', 254)->nullable()->change();
            $table->dropColumn('password');
            $table->foreignId('department_id')->nullable()->constrained();
            $table->string('whatsapp_number', 32)->nullable();
            $table->string('profile_picture_key', 500)->nullable();
            $table->timestamp('last_login_at')->nullable();
        });

        // SQLite needs the credential CHECK constraints in the CREATE TABLE statement.
        DB::statement(<<<'SQL'
            CREATE TABLE auth_identities (
                id INTEGER PRIMARY KEY AUTOINCREMENT,
                user_id INTEGER NOT NULL REFERENCES users(id),
                provider VARCHAR(20) NOT NULL,
                provider_subject VARCHAR(150) NOT NULL,
                username VARCHAR(150) NOT NULL,
                password_hash VARCHAR(255),
                UNIQUE (provider, provider_subject),
                CONSTRAINT auth_identities_subject_check CHECK (length(trim(provider_subject)) BETWEEN 1 AND 150),
                CONSTRAINT auth_identities_credentials_check CHECK (
                    (provider = 'local' AND password_hash IS NOT NULL AND length(trim(password_hash)) > 0)
                    OR (provider = 'doran' AND password_hash IS NULL)
                )
            )
            SQL);
        Schema::table('auth_identities', function (Blueprint $table) {
            $table->index('user_id');
        });
    }

    public function down(): void
    {
        $this->requireEmptyAccountStore();
        Schema::drop('auth_identities');

        Schema::table('users', function (Blueprint $table) {
            $table->dropConstrainedForeignId('department_id');
            $table->dropColumn(['whatsapp_number', 'profile_picture_key', 'last_login_at']);
            $table->string('name')->change();
            $table->string('email')->change();
            $table->string('password');
        });
    }

    private function requireEmptyAccountStore(): void
    {
        if (DB::connection()->getDriverName() !== 'sqlite') {
            throw new LogicException('Account schema requires separate verification for non-SQLite databases.');
        }

        // Never discard a starter credential or provision login authority by inference.
        if (DB::table('users')->exists()) {
            throw new LogicException('Account schema transition requires an empty users table.');
        }
    }
};
