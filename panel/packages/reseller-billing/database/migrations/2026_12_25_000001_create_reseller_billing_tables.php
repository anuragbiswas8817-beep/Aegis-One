<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Do not silently skip an existing table or column here. A partial installation
        // must be inspected before retrying; otherwise rollback could remove schema that
        // this migration did not create.
        Schema::create('resellers', function (Blueprint $table): void {
            $table->id();
            $table->unsignedInteger('user_id')->unique();
            $table->foreign('user_id')->references('id')->on('users')->restrictOnDelete();
            $table->string('name', 191);
            $table->string('status', 24)->default('active');
            $table->timestamp('suspended_at')->nullable();
            $table->text('suspension_reason')->nullable();

            // Pool quotas use zero for unlimited. These are aggregate reseller limits,
            // not the per-server feature limits stored on servers.
            $table->unsignedInteger('memory_limit')->default(0);
            $table->unsignedInteger('disk_limit')->default(0);
            $table->unsignedInteger('cpu_limit')->default(0);
            $table->unsignedInteger('server_limit')->default(0);
            $table->unsignedInteger('database_limit')->default(0);
            $table->unsignedInteger('backup_limit')->default(0);
            $table->unsignedInteger('allocation_limit')->default(0);
            $table->json('allowed_node_ids')->nullable();
            $table->json('allowed_egg_tags')->nullable();

            // Delegation is deliberately off by default. Portal/API enforcement is a
            // later phase; these fields define the future per-reseller policy.
            $table->boolean('allow_console')->default(false);
            $table->boolean('allow_files')->default(false);
            $table->boolean('allow_sftp')->default(false);
            $table->timestamps();
            $table->index('status');
        });

        Schema::create('reseller_clients', function (Blueprint $table): void {
            $table->id();
            $table->unsignedBigInteger('reseller_id');
            $table->unsignedInteger('user_id')->unique();
            $table->foreign('reseller_id')->references('id')->on('resellers')->restrictOnDelete();
            $table->foreign('user_id')->references('id')->on('users')->restrictOnDelete();
            $table->timestamps();
            $table->index('reseller_id');
        });

        Schema::create('reseller_server_suspensions', function (Blueprint $table): void {
            $table->id();
            $table->unsignedBigInteger('reseller_id');
            // Core servers.id is an unsigned integer (increments), not a bigint.
            $table->unsignedInteger('server_id')->unique();
            $table->foreign('reseller_id')->references('id')->on('resellers')->restrictOnDelete();
            $table->foreign('server_id')->references('id')->on('servers')->cascadeOnDelete();
            $table->timestamp('suspended_at')->nullable();
            $table->timestamps();
            $table->index('reseller_id');
        });

        Schema::table('servers', function (Blueprint $table): void {
            $table->unsignedBigInteger('reseller_id')->nullable()->after('owner_id');
            $table->foreign('reseller_id')->references('id')->on('resellers')->restrictOnDelete();
            $table->index('reseller_id');
        });
    }

    public function down(): void
    {
        Schema::table('servers', function (Blueprint $table): void {
            $table->dropForeign(['reseller_id']);
            $table->dropIndex(['reseller_id']);
            $table->dropColumn('reseller_id');
        });

        Schema::drop('reseller_server_suspensions');
        Schema::drop('reseller_clients');
        Schema::drop('resellers');
    }
};
