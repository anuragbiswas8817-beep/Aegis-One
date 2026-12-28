<?php

declare(strict_types=1);

namespace AegisOneExtensions\MinecraftTools;

use AegisOne\Extensions\ExtensionProvider;
use AegisOne\Services\Extensions\ExtensionSettingDefinition;
use AegisOne\Services\Extensions\ExtensionSettingsDefinition;
use AegisOneExtensions\MinecraftTools\Provider\McJarsClient;
use AegisOneExtensions\MinecraftTools\Provider\ProviderManager;
use AegisOneExtensions\MinecraftTools\Services\MinecraftOperationService;
use AegisOneExtensions\MinecraftTools\Services\ArtifactManagerService;
use AegisOneExtensions\MinecraftTools\Services\DriveBackupService;
use AegisOneExtensions\MinecraftTools\Services\MinecraftTaskService;
use AegisOneExtensions\MinecraftTools\Services\ModpackManagerService;
use AegisOneExtensions\MinecraftTools\Services\PlayerManagerService;
use AegisOneExtensions\MinecraftTools\Services\RecycleBinService;
use AegisOneExtensions\MinecraftTools\Services\TaskExecutor;
use AegisOneExtensions\MinecraftTools\Services\VersionManagerService;
use AegisOneExtensions\MinecraftTools\Services\WorldManagerService;
use AegisOneExtensions\MinecraftTools\Support\ServerContextDetector;

final class MinecraftToolsProvider extends ExtensionProvider
{
    public function register(): void
    {
        $this->app->singleton(ProviderManager::class);
        $this->app->singleton(ServerContextDetector::class);
        $this->app->singleton(MinecraftOperationService::class);
        $this->app->singleton(MinecraftTaskService::class);
        $this->app->singleton(TaskExecutor::class);
        $this->app->singleton(McJarsClient::class);
        $this->app->singleton(VersionManagerService::class);
        $this->app->singleton(WorldManagerService::class);
        $this->app->singleton(PlayerManagerService::class);
        $this->app->singleton(ArtifactManagerService::class);
        $this->app->singleton(ModpackManagerService::class);
        $this->app->singleton(RecycleBinService::class);
        $this->app->singleton(DriveBackupService::class);
    }

    public function boot(): void
    {
        $this->registerApiRoutes();
        $this->loadExtensionMigrations();
        $this->app->make(TaskExecutor::class)->register('version_manager', VersionManagerService::class);
        $this->app->make(TaskExecutor::class)->register('world_manager', WorldManagerService::class);
        $this->app->make(TaskExecutor::class)->register('player_manager', PlayerManagerService::class);
        $this->app->make(TaskExecutor::class)->register('artifact_manager', ArtifactManagerService::class);
        $this->app->make(TaskExecutor::class)->register('modpack_manager', ModpackManagerService::class);
        $this->app->make(TaskExecutor::class)->register('drive_backup', DriveBackupService::class);
        $this->registerPermissions('Minecraft Tools', [
            'view' => 'View Minecraft server context, providers, and artifact operations.',
            'downloads' => 'Queue artifact downloads and cancel staged artifact operations.',
            'versions' => 'Review and queue Minecraft version, loader, wipe, and rollback operations.',
            'worlds' => 'Create, upload, duplicate, rename, delete, reset, and export Minecraft worlds.',
            'players' => 'Manage player lists, console actions, and backed-up offline player NBT.',
            'plugins' => 'Browse, install, enable, disable, and delete server plugins.',
            'mods' => 'Browse, install, enable, disable, and delete server mods.',
            'modpacks' => 'Review, confirm, and install verified modpack archives.',
            'recycle' => 'Move server files to Recycle Bin, restore them, or permanently delete them.',
            'drive' => 'Create, download, restore, and delete Google Drive backups.',
        ]);
        $this->registerSettings(new ExtensionSettingsDefinition($this->settings(), [
            ExtensionSettingDefinition::make('curseforge_api_key', 'curseforge_api_key', '', ['nullable', 'string', 'max:255'])
                ->label('CurseForge API key')
                ->help('Stored as a secret and used only by the panel for CurseForge requests.')
                ->secret(),
            ExtensionSettingDefinition::make('provider_timeout', 'provider_timeout', 15, ['nullable', 'integer', 'min:5', 'max:60'])
                ->label('Provider request timeout (seconds)')
                ->help('Between 5 and 60 seconds.')
                ->field('number'),
            ExtensionSettingDefinition::make('allowed_types', 'allowed_types', array_keys(McJarsClient::TYPES), ['nullable', 'array'])
                ->label('Allowed Version Manager types')
                ->help('Server and proxy types available to server users.')
                ->multiselect(array_map(fn (string $id): array => ['value' => $id, 'label' => McJarsClient::TYPES[$id]], array_keys(McJarsClient::TYPES))),
            ExtensionSettingDefinition::make('download_hosts', 'download_hosts', VersionManagerService::DEFAULT_HOSTS, ['nullable', 'array'])
                ->label('Version download host allowlist')
                ->help('Only HTTPS hosts on this list are used for Version Manager downloads; redirects to other hosts are refused.')
                ->list(['max:255'], 50),
            ExtensionSettingDefinition::make('jar_variable', 'jar_variable', 'SERVER_JARFILE', ['nullable', 'string', 'max:64', 'regex:/^[A-Z][A-Z0-9_]+$/D'])
                ->label('Default JAR variable')
                ->help('Egg variable used for the runnable server JAR. Egg mapping can override it per egg.')
                ->field('text'),
            ExtensionSettingDefinition::make('egg_mapping', 'egg_mapping', '{}', ['nullable', 'string', 'max:10000'])
                ->label('Egg mapping (JSON)')
                ->help('JSON object keyed by egg ID or name, with optional type and jar_variable values.')
                ->textarea(10000),
            ExtensionSettingDefinition::make('java_image_map', 'java_image_map', '{}', ['nullable', 'string', 'max:10000'])
                ->label('Java image map (JSON)')
                ->help('Optional JSON map from Minecraft version or major version to an image label offered by the egg.')
                ->textarea(10000),
            ExtensionSettingDefinition::make('hide_experimental', 'hide_experimental', true, ['nullable', 'boolean'])
                ->label('Hide experimental versions by default')
                ->help('Snapshots require an explicit snapshot channel or include_snapshots confirmation.')
                ->field('toggle'),
            ExtensionSettingDefinition::make('mcjars_api_key', 'mcjars_api_key', '', ['nullable', 'string', 'max:255'])
                ->label('Optional MCJars API key')
                ->help('The documented public catalog does not require a key; this secret is reserved for an authenticated deployment.')
                ->field('password'),
            ExtensionSettingDefinition::make('drive_client_id', 'drive_client_id', '', ['nullable', 'string', 'max:255'])
                ->label('Google Drive OAuth client ID')
                ->help('Required for Drive Backups; create credentials in Google Cloud Console.')
                ->field('text'),
            ExtensionSettingDefinition::make('drive_client_secret', 'drive_client_secret', '', ['nullable', 'string', 'max:255'])
                ->label('Google Drive OAuth client secret')
                ->help('Stored as a secret and used only by the panel for OAuth token refresh.')
                ->secret(),
            ExtensionSettingDefinition::make('drive_refresh_token', 'drive_refresh_token', '', ['nullable', 'string', 'max:4096'])
                ->label('Google Drive OAuth refresh token')
                ->help('Obtain a refresh token with Drive file access; it is never returned by extension APIs.')
                ->secret(),
            ExtensionSettingDefinition::make('drive_folder_id', 'drive_folder_id', '', ['nullable', 'string', 'max:255'])
                ->label('Google Drive destination folder ID (optional)')
                ->help('Leave empty to use the authenticated user’s Drive root.')
                ->field('text'),
        ]));
    }
}
