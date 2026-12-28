<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('minecraft_tools_operations')) {
            return;
        }

        Schema::create('minecraft_tools_operations', function (Blueprint $table): void {
            $table->id();
            $table->uuid('uuid')->unique();
            $table->unsignedInteger('server_id');
            $table->foreign('server_id')->references('id')->on('servers')->cascadeOnDelete();
            $table->string('kind', 32)->default('artifact_download');
            $table->string('provider', 32);
            $table->string('project_id', 255);
            $table->string('project_slug', 255);
            $table->string('project_name', 255);
            $table->string('version_id', 255);
            $table->string('version_name', 255);
            $table->string('file_name', 255);
            $table->string('directory', 32);
            $table->string('staging_path', 255);
            $table->string('status', 24)->default('pending');
            $table->string('compatibility', 24)->default('unverified');
            $table->float('progress')->default(0);
            $table->string('wings_identifier', 36)->nullable();
            $table->unsignedBigInteger('expected_size')->nullable();
            $table->string('hash_algorithm', 16)->nullable();
            $table->string('expected_hash', 255)->nullable();
            $table->text('error')->nullable();
            $table->timestamp('completed_at')->nullable();
            $table->timestamps();

            $table->index(['server_id', 'status']);
            $table->index(['server_id', 'created_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('minecraft_tools_operations');
    }
};
