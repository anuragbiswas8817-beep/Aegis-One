<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('minecraft_tools_tasks')) {
            return;
        }
        Schema::create('minecraft_tools_tasks', function (Blueprint $table): void {
            $table->id();
            $table->uuid('uuid')->unique();
            $table->unsignedInteger('server_id');
            $table->foreign('server_id')->references('id')->on('servers')->cascadeOnDelete();
            $table->unsignedInteger('requested_by')->nullable();
            $table->foreign('requested_by')->references('id')->on('users')->nullOnDelete();
            $table->string('type', 64);
            $table->string('idempotency_key', 128)->nullable();
            $table->string('status', 24)->default('queued');
            $table->float('progress')->default(0);
            $table->text('status_message')->nullable();
            $table->json('payload')->nullable();
            $table->json('result')->nullable();
            $table->string('wings_identifier', 36)->nullable();
            $table->string('queue_token', 36)->nullable();
            $table->text('download_url')->nullable();
            $table->unsignedBigInteger('expected_size')->nullable();
            $table->text('error')->nullable();
            $table->timestamp('completed_at')->nullable();
            $table->timestamps();

            $table->unique(['server_id', 'idempotency_key']);
            $table->index(['server_id', 'status']);
            $table->index(['server_id', 'created_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('minecraft_tools_tasks');
    }
};
