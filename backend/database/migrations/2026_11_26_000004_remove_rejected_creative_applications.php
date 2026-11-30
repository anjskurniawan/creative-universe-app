<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        DB::table('creative_approval_requests')->where('status', 'rejected')->delete();
        Schema::table('creative_approval_requests', function (Blueprint $table) {
            $table->dropColumn('decision_note');
        });
    }

    public function down(): void
    {
        Schema::table('creative_approval_requests', function (Blueprint $table) {
            $table->text('decision_note')->nullable();
        });
    }
};
