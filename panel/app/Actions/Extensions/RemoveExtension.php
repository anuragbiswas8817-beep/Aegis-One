<?php

declare(strict_types=1);

namespace AegisOne\Actions\Extensions;

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Event;
use AegisOne\Contracts\Extensions\RemovesExtensions;
use AegisOne\Events\Extensions\ExtensionRemoved;
use AegisOne\Events\Extensions\ExtensionRemoving;
use AegisOne\Exceptions\Extensions\InvalidExtensionException;
use AegisOne\Models\Extension;
use AegisOne\Models\ExtensionSetting;
use AegisOne\Models\Subuser;
use AegisOne\Services\Extensions\ExtensionAssetPublisher;
use AegisOne\Services\Extensions\ExtensionCompatibility;
use AegisOne\Services\Extensions\ExtensionDirectories;
use AegisOne\Services\Extensions\ExtensionLock;
use AegisOne\Services\Extensions\ExtensionManifest;
use AegisOne\Services\Extensions\ExtensionPermissionRegistry;
use AegisOne\Services\Extensions\ExtensionRepository;
use AegisOne\Services\Extensions\ExtensionRuntimeRefresher;
use AegisOne\Services\Extensions\ExtensionSettingFiles;
use AegisOne\Services\FilesystemChanges;
use AegisOne\Services\Themes\ThemeRepository;

final readonly class RemoveExtension implements RemovesExtensions
{
    public function __construct(
        private ExtensionRepository $extensions,
        private ExtensionAssetPublisher $assets,
        private ExtensionCompatibility $compatibility,
        private ExtensionLock $lock,
        private ExtensionRuntimeRefresher $runtime,
        private FilesystemChanges $files,
        private ExtensionSettingFiles $settingFiles,
        private ExtensionDirectories $directories,
        private ThemeRepository $themes,
    ) {}

    public function remove(string $identifier): void
    {
        throw_unless(preg_match(ExtensionManifest::ID_REGEX, $identifier), InvalidExtensionException::class, "Extension id \"{$identifier}\" must match ".ExtensionManifest::ID_REGEX.'.');
        $this->directories->assertWritable();
        $this->lock->run($identifier, fn () => $this->removePackage($identifier));
    }

    private function removePackage(string $identifier): void
    {
        $manifest = $this->extensions->discovered()->get($identifier);
        throw_if($manifest === null, InvalidExtensionException::class, "Extension \"{$identifier}\" is not installed.");
        throw_if($manifest->bundled, InvalidExtensionException::class, "Bundled theme \"{$identifier}\" ships with the panel and cannot be removed.");
        $this->themes->assertNotActive($identifier);
        $this->compatibility->assertCanDisable($identifier, $this->extensions->enabled());
        Event::dispatch(new ExtensionRemoving($manifest));
        $this->files->run([
            $this->extensions->directory().DIRECTORY_SEPARATOR.$identifier => null,
            $this->assets->publishedPath($identifier) => null,
        ], function () use ($identifier): void {
            DB::transaction(function () use ($identifier): void {
                Extension::query()->where('identifier', $identifier)->delete();
                $this->purgeState($identifier);
            });
        });
        $this->extensions->flushDiscovery();
        DB::afterCommit(function () use ($identifier): void {
            rescue(fn () => $this->settingFiles->purge($identifier));
            rescue(fn () => $this->runtime->refresh());
            rescue(fn () => Event::dispatch(new ExtensionRemoved($identifier)));
        });
    }

    /**
     * Forget what the extension stored outside its own tables: settings (secrets included) in
     * every scope, and the `ext.<id>.*` permissions subusers were granted. Otherwise the next
     * package installed with this id would inherit them.
     */
    private function purgeState(string $identifier): void
    {
        ExtensionSetting::query()->where('extension', $identifier)->delete();

        $prefix = ExtensionPermissionRegistry::group($identifier).'.';
        Subuser::query()->where('permissions', 'like', '%"'.$prefix.'%')->lazyById()->each(function (Subuser $subuser) use ($prefix): void {
            $permissions = array_values(array_filter($subuser->permissions, fn (string $permission): bool => ! str_starts_with($permission, $prefix)));
            if ($permissions !== $subuser->permissions) {
                $subuser->update(['permissions' => $permissions]);
            }
        });
    }
}
