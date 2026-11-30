<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::table('operational_audit_events', function (Blueprint $table) {
            $table->foreignId('target_user_id')->nullable()->constrained('users')->nullOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('operational_audit_events', function (Blueprint $table) {
            $table->dropConstrainedForeignId('target_user_id');
        });
    }
};
