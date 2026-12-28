<?php

declare(strict_types=1);

namespace AegisOne\Tests\Pest\Unit\Services\Extensions\ExtensionRepositoryTest;

use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\File;
use AegisOne\Events\Extensions\ExtensionLoadFailed;
use AegisOne\Facades\Extensions;
use AegisOne\Services\Extensions\ExtensionManifestValidator;
use AegisOne\Services\Extensions\ExtensionProviderLoader;
use AegisOne\Services\Extensions\ExtensionRepository;
use AegisOne\Tests\TestCase;

use function aegisoneTestCase;

uses(TestCase::class);
beforeEach(function (): void {
    $this->directory = sys_get_temp_dir().DIRECTORY_SEPARATOR.'ptero-extensions-'.uniqid();
    File::ensureDirectoryExists($this->directory);
    config(['extensions.directory' => $this->directory]);
});
afterEach(function (): void {
    File::deleteDirectory($this->directory);
});
test('discovers valid packages and records invalid ones', function (): void {
    writeExtension('alpha', ['id' => 'alpha', 'name' => 'Alpha', 'version' => '1.0.0']);
    writeExtension('broken', ['id' => 'broken', 'name' => '', 'version' => '1.0.0']);
    // Directory name not matching the manifest id is rejected.
    writeExtension('renamed', ['id' => 'other', 'name' => 'Other', 'version' => '1.0.0']);
    $repository = repository();
    $discovered = $repository->discovered();
    expect($discovered->keys()->all())->toBe(['alpha']);
    expect($repository->discoveryErrors())->toHaveKey('broken');
    expect($repository->discoveryErrors())->toHaveKey('renamed');
});
test('nothing is enabled without install records', function (): void {
    writeExtension('alpha', ['id' => 'alpha', 'name' => 'Alpha', 'version' => '1.0.0']);
    $repository = repository();
    // No extensions table in the unit test database — records() degrades to
    // empty, so nothing is enabled and nothing throws.
    expect($repository->enabled()->isEmpty())->toBeTrue();
    expect($repository->frontendPayload(authenticated: true))->toBe([]);
});
test('bundled themes are enabled without an install record', function (): void {
    $directory = $this->directory.'/bundled/test-theme';
    File::ensureDirectoryExists($directory);
    File::put($directory.'/extension.json', json_encode([
        'id' => 'test-theme', 'type' => 'theme', 'name' => 'Test Theme', 'version' => '1.0.0',
        'theme' => ['stylesheet' => 'dist/theme.css'],
    ]));
    config(['extensions.bundled' => [$directory]]);

    $repository = repository();

    expect($repository->discovered()->get('test-theme')?->bundled)->toBeTrue()
        ->and($repository->enabled()->has('test-theme'))->toBeTrue()
        ->and($repository->records()->has('test-theme'))->toBeFalse();
});

test('a bundled package cannot implicitly enable an extension', function (): void {
    $directory = $this->directory.'/bundled/probe';
    File::ensureDirectoryExists($directory);
    File::put($directory.'/extension.json', json_encode([
        'id' => 'probe', 'type' => 'extension', 'name' => 'Probe', 'version' => '1.0.0',
    ]));
    config(['extensions.bundled' => [$directory]]);

    $repository = repository();

    expect($repository->discovered()->has('probe'))->toBeFalse()
        ->and($repository->discoveryErrors())->toHaveKey('probe')
        ->and($repository->enabled()->has('probe'))->toBeFalse();
});

test('provider boot failures are caught', function (): void {
    Event::fake([ExtensionLoadFailed::class]);
    writeExtension('broken', ['id' => 'broken', 'name' => 'Broken', 'version' => '1.0.0', 'provider' => 'BrokenExtension\Provider', 'autoload' => ['BrokenExtension\\' => 'src']]);
    $src = $this->directory.DIRECTORY_SEPARATOR.'broken'.DIRECTORY_SEPARATOR.'src';
    File::ensureDirectoryExists($src);
    file_put_contents($src.DIRECTORY_SEPARATOR.'Provider.php', <<<'PHP'
    <?php

    namespace BrokenExtension;

    use AegisOne\Extensions\ExtensionProvider;

    class Provider extends ExtensionProvider
    {
        public function boot(): void
        {
            throw new \RuntimeException('boot failed');
        }
    }
    PHP);
    $manifest = (new ExtensionManifestValidator)->fromDirectory($this->directory.DIRECTORY_SEPARATOR.'broken');
    $repository = repository();
    (new ExtensionProviderLoader(aegisoneTestCase()->app, $repository))->registerProviders(collect([$manifest->id => $manifest]));
    Event::assertDispatched(ExtensionLoadFailed::class, fn (ExtensionLoadFailed $event): bool => $event->identifier === 'broken' && $event->phase === 'boot' && str_contains($event->reason, 'boot failed'));
});
test('the facade hands out the same settings as the repository', function (): void {
    $settings = repository()->settings('alpha');

    expect(Extensions::settings('alpha'))->toBe($settings);
    expect(Extensions::isAvailable('alpha'))->toBeFalse();
});
function repository(): ExtensionRepository
{
    return (function () {
        $this->app->forgetInstance(ExtensionRepository::class);
        Extensions::clearResolvedInstance(ExtensionRepository::class);
        $repository = $this->app->make(ExtensionRepository::class);
        $repository->flushDiscovery();

        return $repository;
    })->call(aegisoneTestCase());
}

function writeExtension(string $directory, array $manifest): void
{
    (function () use ($directory, $manifest): void {
        $path = $this->directory.DIRECTORY_SEPARATOR.$directory;
        File::ensureDirectoryExists($path);
        file_put_contents($path.DIRECTORY_SEPARATOR.'extension.json', json_encode($manifest));
    })->call(aegisoneTestCase());
}
