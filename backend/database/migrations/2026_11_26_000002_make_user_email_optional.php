<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        $this->setEmailNullable(true);
    }

    public function down(): void
    {
        if (DB::table('users')->whereNull('email')->exists()) {
            throw new RuntimeException('users.email cannot be made required while accounts without email exist.');
        }

        $this->setEmailNullable(false);
    }

    private function setEmailNullable(bool $nullable): void
    {
        $change = fn () => Schema::table('users', function (Blueprint $table) use ($nullable) {
            $table->string('email')->nullable($nullable)->change();
        });

        if (DB::getDriverName() === 'sqlite') {
            // SQLite rebuilds the users table when changing its column definition.
            Schema::withoutForeignKeyConstraints($change);

            return;
        }

        $change();
    }
};
