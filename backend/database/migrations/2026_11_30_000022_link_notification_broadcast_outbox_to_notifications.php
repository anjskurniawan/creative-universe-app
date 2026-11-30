<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::table('notification_broadcast_failures', function (Blueprint $table) {
            $table->foreignId('notification_id')->nullable()->constrained()->cascadeOnDelete();
            $table->unique(['notification_id', 'user_id']);
        });
    }

    public function down(): void
    {
        Schema::table('notification_broadcast_failures', function (Blueprint $table) {
            $table->dropUnique(['notification_id', 'user_id']);
            $table->dropConstrainedForeignId('notification_id');
        });
    }
};
