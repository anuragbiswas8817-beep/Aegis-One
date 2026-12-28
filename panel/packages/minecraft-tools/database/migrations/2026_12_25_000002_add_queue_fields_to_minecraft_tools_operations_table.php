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
            $table->foreignId('requested_by')->nullable()->constrained('users')->nullOnDelete();
            $table->string('queue_token', 36)->nullable();
            $table->text('download_url')->nullable();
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
