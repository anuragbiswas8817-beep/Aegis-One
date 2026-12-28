<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use AegisOne\Services\Images\PterodactylImageMigrator;

return new class extends Migration
{
    /**
     * Repair the known AegisOne GHCR references stored by the previous Panel
     * defaults. Only exact references are changed; custom and local images stay
     * untouched. The operation is idempotent so a partial retry is safe.
     */
    public function up(): void
    {
        $migrator = new PterodactylImageMigrator;

        DB::transaction(function () use ($migrator): void {
            DB::table('eggs')->select(['id', 'docker_images', 'script_container'])->chunkById(100, function ($eggs) use ($migrator): void {
                foreach ($eggs as $egg) {
                    $updates = [];

                    if ($egg->docker_images !== null) {
                        if (! is_string($egg->docker_images)) {
                            throw new RuntimeException(sprintf('Egg %s has a malformed docker_images value.', $egg->id));
                        }

                        $images = json_decode($egg->docker_images, true, 512, JSON_THROW_ON_ERROR);
                        $migrated = $migrator->dockerImages($images);

                        if ($migrated !== $images) {
                            $updates['docker_images'] = json_encode($migrated, JSON_THROW_ON_ERROR);
                        }
                    }

                    if (! is_string($egg->script_container)) {
                        throw new RuntimeException(sprintf('Egg %s has a malformed script_container value.', $egg->id));
                    }

                    $container = $migrator->image($egg->script_container);
                    if ($container !== $egg->script_container) {
                        $updates['script_container'] = $container;
                    }

                    if ($updates !== []) {
                        DB::table('eggs')->where('id', $egg->id)->update($updates);
                    }
                }
            });

            DB::table('servers')->select(['id', 'image'])->chunkById(100, function ($servers) use ($migrator): void {
                foreach ($servers as $server) {
                    if (! is_string($server->image)) {
                        throw new RuntimeException(sprintf('Server %s has a malformed image value.', $server->id));
                    }

                    $image = $migrator->image($server->image);
                    if ($image !== $server->image) {
                        DB::table('servers')->where('id', $server->id)->update(['image' => $image]);
                    }
                }
            });
        });
    }

    public function down(): void
    {
        // Irreversible data backfill: rolling back must not replace images that
        // an administrator deliberately selected after this migration ran.
    }
};
