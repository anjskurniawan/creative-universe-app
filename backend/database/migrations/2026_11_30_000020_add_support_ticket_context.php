<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::table('support_tickets', function (Blueprint $table) {
            $table->string('object_type', 30)->nullable();
            $table->unsignedBigInteger('object_id')->nullable();
            $table->unsignedBigInteger('information_after_message_id')->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('support_tickets', function (Blueprint $table) {
            $table->dropColumn(['object_type', 'object_id', 'information_after_message_id']);
        });
    }
};
