<?php

declare(strict_types=1);

use Illuminate\Support\Facades\Route;
use AegisOneExtensions\MinecraftTools\Http\Controllers\Server\ContextController;
use AegisOneExtensions\MinecraftTools\Http\Controllers\Server\OperationController;
use AegisOneExtensions\MinecraftTools\Http\Controllers\Server\ProviderController;
use AegisOneExtensions\MinecraftTools\Http\Controllers\Server\VersionController;
use AegisOneExtensions\MinecraftTools\Http\Controllers\Server\WorldController;
use AegisOneExtensions\MinecraftTools\Http\Controllers\Server\PlayerController;
use AegisOneExtensions\MinecraftTools\Http\Controllers\Server\ArtifactController;
use AegisOneExtensions\MinecraftTools\Http\Controllers\Server\ModpackController;
use AegisOneExtensions\MinecraftTools\Http\Controllers\Server\RecycleBinController;
use AegisOneExtensions\MinecraftTools\Http\Controllers\Server\DriveBackupController;

Route::get('/context', ContextController::class)->name('context');
Route::get('/providers', [ProviderController::class, 'index'])->name('providers.index');
Route::get('/providers/{provider}/search', [ProviderController::class, 'search'])
    ->where('provider', 'modrinth|curseforge|spiget|hangar')->name('providers.search');
Route::get('/providers/{provider}/projects/{project}/versions', [ProviderController::class, 'versions'])
    ->where(['provider' => 'modrinth|curseforge|spiget|hangar', 'project' => '[A-Za-z0-9._~-]+'])->name('providers.versions');
Route::get('/providers/{provider}/projects/{project}/versions/{version}', [ProviderController::class, 'version'])
    ->where(['provider' => 'modrinth|curseforge|spiget|hangar', 'project' => '[A-Za-z0-9._~-]+', 'version' => '[A-Za-z0-9._~-]+'])->name('providers.version');
Route::get('/operations', [OperationController::class, 'index'])->name('operations.index');
Route::post('/operations/downloads', [OperationController::class, 'store'])->name('operations.store');
Route::get('/operations/{operation}', [OperationController::class, 'show'])->whereNumber('operation')->name('operations.show');
Route::delete('/operations/{operation}', [OperationController::class, 'destroy'])->whereNumber('operation')->name('operations.destroy');

Route::get('/versions/types', [VersionController::class, 'types'])->name('versions.types');
Route::get('/versions/builds', [VersionController::class, 'builds'])->name('versions.builds');
Route::get('/versions/preview', [VersionController::class, 'preview'])->name('versions.preview');
Route::get('/versions/wipe/preview', [VersionController::class, 'wipePreview'])->name('versions.wipe.preview');
Route::post('/versions', [VersionController::class, 'store'])->name('versions.store');
Route::get('/versions/backups', [VersionController::class, 'backups'])->name('versions.backups');
Route::get('/versions/backups/download', [VersionController::class, 'downloadBackup'])->name('versions.backups.download');
Route::get('/versions/tasks', [VersionController::class, 'tasks'])->name('versions.tasks');
Route::get('/versions/tasks/{task}', [VersionController::class, 'task'])->name('versions.tasks.show');
Route::delete('/versions/tasks/{task}', [VersionController::class, 'cancelTask'])->name('versions.tasks.cancel');

Route::get('/worlds', [WorldController::class, 'index'])->name('worlds.index');
Route::post('/worlds', [WorldController::class, 'store'])->name('worlds.store');
Route::get('/worlds/tasks', [WorldController::class, 'tasks'])->name('worlds.tasks');
Route::get('/worlds/tasks/{task}', [WorldController::class, 'task'])->name('worlds.tasks.show');
Route::delete('/worlds/tasks/{task}', [WorldController::class, 'cancelTask'])->name('worlds.tasks.cancel');

Route::get('/players/tasks', [PlayerController::class, 'tasks'])->name('players.tasks');
Route::get('/players/tasks/{task}', [PlayerController::class, 'task'])->name('players.tasks.show');
Route::delete('/players/tasks/{task}', [PlayerController::class, 'cancelTask'])->name('players.tasks.cancel');
Route::post('/players/online/refresh', [PlayerController::class, 'refresh'])->name('players.online.refresh');
Route::post('/players/online/command', [PlayerController::class, 'command'])->name('players.online.command');
Route::get('/players', [PlayerController::class, 'index'])->name('players.index');
Route::post('/players', [PlayerController::class, 'store'])->name('players.store');
Route::get('/players/{player}/skin', [PlayerController::class, 'skin'])->where('player', '[A-Za-z0-9_.-]+')->name('players.skin');
Route::get('/players/{player}', [PlayerController::class, 'show'])->where('player', '[A-Za-z0-9_.-]+')->name('players.show');

Route::post('/modpacks/review', [ModpackController::class, 'review'])->name('modpacks.review');
Route::get('/modpacks/tasks', [ModpackController::class, 'tasks'])->name('modpacks.tasks');
Route::get('/modpacks/tasks/{task}', [ModpackController::class, 'task'])->name('modpacks.tasks.show');
Route::delete('/modpacks/tasks/{task}', [ModpackController::class, 'cancelTask'])->name('modpacks.tasks.cancel');
Route::get('/modpacks', [ModpackController::class, 'index'])->name('modpacks.index');
Route::post('/modpacks', [ModpackController::class, 'store'])->name('modpacks.store');

Route::get('/recycle-bin', [RecycleBinController::class, 'index'])->name('recycle-bin.index');
Route::post('/recycle-bin', [RecycleBinController::class, 'store'])->name('recycle-bin.store');
Route::post('/recycle-bin/{id}/restore', [RecycleBinController::class, 'restore'])->where('id', '[a-f0-9]{32}')->name('recycle-bin.restore');
Route::delete('/recycle-bin/{id}', [RecycleBinController::class, 'destroy'])->where('id', '[a-f0-9]{32}')->name('recycle-bin.destroy');
Route::get('/recycle-bin/{id}/download', [RecycleBinController::class, 'download'])->where('id', '[a-f0-9]{32}')->name('recycle-bin.download');

Route::get('/drive-backups', [DriveBackupController::class, 'index'])->name('drive-backups.index');
Route::post('/drive-backups', [DriveBackupController::class, 'store'])->name('drive-backups.store');
Route::get('/drive-backups/{backup}/download', [DriveBackupController::class, 'download'])->where('backup', '[A-Za-z0-9-]+')->name('drive-backups.download');
Route::post('/drive-backups/{backup}/restore', [DriveBackupController::class, 'restore'])->where('backup', '[A-Za-z0-9-]+')->name('drive-backups.restore');
Route::delete('/drive-backups/{backup}', [DriveBackupController::class, 'destroy'])->where('backup', '[A-Za-z0-9-]+')->name('drive-backups.destroy');
Route::get('/drive-backups/{backup}', [DriveBackupController::class, 'show'])->where('backup', '[A-Za-z0-9-]+')->name('drive-backups.show');

foreach (['plugins', 'mods'] as $artifactKind) {
    Route::get('/'.$artifactKind.'/tasks', [ArtifactController::class, 'tasks'])->defaults('kind', $artifactKind)->name($artifactKind.'.tasks');
    Route::get('/'.$artifactKind.'/tasks/{task}', [ArtifactController::class, 'task'])->defaults('kind', $artifactKind)->name($artifactKind.'.tasks.show');
    Route::delete('/'.$artifactKind.'/tasks/{task}', [ArtifactController::class, 'cancelTask'])->defaults('kind', $artifactKind)->name($artifactKind.'.tasks.cancel');
    Route::post('/'.$artifactKind.'/downloads', [ArtifactController::class, 'storeDownload'])->defaults('kind', $artifactKind)->name($artifactKind.'.downloads.store');
    Route::post('/'.$artifactKind.'/actions', [ArtifactController::class, 'action'])->defaults('kind', $artifactKind)->name($artifactKind.'.actions.store');
    Route::get('/'.$artifactKind, [ArtifactController::class, 'index'])->defaults('kind', $artifactKind)->name($artifactKind.'.index');
}
