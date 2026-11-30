<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::create('support_ticket_attachments', function (Blueprint $table) {
            $table->foreignId('ticket_id')->primary()->constrained('support_tickets');
            $table->string('file_name');
            $table->string('storage_key')->unique();
            $table->unsignedInteger('size_bytes');
            $table->string('mime_type', 100);
            $table->char('sha256', 64);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('support_ticket_attachments');
    }
};
