<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('user_preferences', function (Blueprint $table) {
            $table->foreignId('user_id')->primary()->constrained()->cascadeOnDelete();
            $table->string('language_code', 20)->default('id');
            $table->string('theme', 20)->default('auto');
            $table->timestamp('updated_at')->nullable();
        });
        Schema::table('users', function (Blueprint $table) {
            $table->string('profile_picture_key', 500)->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('users', fn (Blueprint $table) => $table->dropColumn('profile_picture_key'));
        Schema::dropIfExists('user_preferences');
    }
};
