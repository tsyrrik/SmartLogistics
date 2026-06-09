<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('notification_batches', function (Blueprint $table): void {
            $table->uuid('id')->primary();
            $table->string('idempotency_key', 128)->nullable()->unique();
            $table->string('request_hash', 64);
            $table->string('channel', 16);
            $table->string('priority', 32);
            $table->text('message');
            $table->unsignedInteger('recipients_count');
            $table->timestamps();

            $table->index(['channel', 'priority']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('notification_batches');
    }
};
