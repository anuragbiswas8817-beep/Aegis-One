<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('minecraft_tools_drive_backups')) {
            return;
        }
        Schema::create('minecraft_tools_drive_backups', function (Blueprint $table): void {
            $table->id();
            $table->uuid('uuid')->unique();
            $table->unsignedInteger('server_id');
            $table->foreign('server_id')->references('id')->on('servers')->cascadeOnDelete();
            $table->unsignedInteger('requested_by')->nullable();
            $table->foreign('requested_by')->references('id')->on('users')->nullOnDelete();
            $table->string('name', 255);
            $table->string('remote_id', 255)->nullable();
            $table->text('local_path')->nullable();
            $table->string('checksum', 64)->nullable();
            $table->string('status', 24)->default('pending');
            $table->unsignedBigInteger('bytes')->default(0);
            $table->text('error')->nullable();
            $table->timestamp('completed_at')->nullable();
            $table->timestamps();
            $table->index(['server_id', 'status']);
            $table->index(['server_id', 'created_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('minecraft_tools_drive_backups');
    }
};
