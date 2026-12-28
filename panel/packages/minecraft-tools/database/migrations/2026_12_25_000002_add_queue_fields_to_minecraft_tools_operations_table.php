<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('minecraft_tools_operations', function (Blueprint $table): void {
            if (! Schema::hasColumn('minecraft_tools_operations', 'requested_by')) {
                $table->unsignedInteger('requested_by')->nullable();
                $table->foreign('requested_by')->references('id')->on('users')->nullOnDelete();
            }
            if (! Schema::hasColumn('minecraft_tools_operations', 'queue_token')) {
                $table->string('queue_token', 36)->nullable();
            }
            if (! Schema::hasColumn('minecraft_tools_operations', 'download_url')) {
                $table->text('download_url')->nullable();
            }
        });
    }

    public function down(): void
    {
        Schema::table('minecraft_tools_operations', function (Blueprint $table): void {
            $table->dropConstrainedForeignId('requested_by');
            $table->dropColumn(['queue_token', 'download_url']);
        });
    }
};
