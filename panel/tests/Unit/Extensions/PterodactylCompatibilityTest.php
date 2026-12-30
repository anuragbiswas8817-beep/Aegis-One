<?php

declare(strict_types=1);

namespace AegisOne\Tests\Pest\Unit\Extensions\PterodactylCompatibilityTest;

use AegisOne\Actions\Files\DeleteFiles;
use AegisOne\Actions\Files\ListDirectory;
use AegisOne\Actions\Files\ReadFileContents;
use AegisOne\Actions\Files\WriteFileContents;
use AegisOne\Actions\Servers\ReadServerState;
use AegisOne\Actions\Servers\SendServerPower;
use AegisOne\Tests\TestCase;
use Pterodactyl\Contracts\Files\DeletesFiles;
use Pterodactyl\Contracts\Files\ListsDirectories;
use Pterodactyl\Contracts\Files\ReadsFileContents;
use Pterodactyl\Contracts\Files\WritesFileContents;
use Pterodactyl\Contracts\Servers\ReadsServerState;
use Pterodactyl\Contracts\Servers\SendsServerPower;
use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Command\Command;

uses(TestCase::class);

test('Pterodactyl extension API names resolve to the AegisOne implementations', function (): void {
    $provider = 'Pterodactyl\\Extensions\\ExtensionProvider';
    $contract = 'Pterodactyl\\Contracts\\Extensions\\InstallsExtensions';

    expect(class_exists($provider))->toBeTrue()
        ->and(is_a($provider, 'AegisOne\\Extensions\\ExtensionProvider', true))->toBeTrue()
        ->and(interface_exists($contract))->toBeTrue()
        ->and(is_a($contract, 'AegisOne\\Contracts\\Extensions\\InstallsExtensions', true))->toBeTrue();
});

test('every AegisOne contract binding has a legacy container alias', function (): void {
    $contracts = array_filter(
        array_keys($this->app->getBindings()),
        fn ($abstract): bool => is_string($abstract) && str_starts_with($abstract, 'AegisOne\\Contracts\\'),
    );

    expect($contracts)->not->toBeEmpty();

    foreach ($contracts as $contract) {
        $legacy = 'Pterodactyl\\'.mb_substr($contract, mb_strlen('AegisOne\\'));

        expect($this->app->getAlias($legacy))->toBe($contract);
    }
});

test('legacy contracts resolve through the existing bindings when an extension scheduler is built', function (): void {
    // These fixture classes are declared before the application boots. Container
    // resolution must also load each legacy PHP interface for the type checks.
    $command = $this->app->make(CompatibilityScheduleRunCommand::class);

    expect($command->config->files->reader)->toBeInstanceOf(ReadFileContents::class)
        ->and($command->config->files->reader)->toBeInstanceOf(ReadsFileContents::class)
        ->and($command->config->files->writer)->toBeInstanceOf(WriteFileContents::class)
        ->and($command->config->files->writer)->toBeInstanceOf(WritesFileContents::class)
        ->and($command->config->files->directories)->toBeInstanceOf(ListDirectory::class)
        ->and($command->config->files->directories)->toBeInstanceOf(ListsDirectories::class)
        ->and($command->config->files->deleter)->toBeInstanceOf(DeleteFiles::class)
        ->and($command->config->files->deleter)->toBeInstanceOf(DeletesFiles::class)
        ->and($command->config->state)->toBeInstanceOf(ReadServerState::class)
        ->and($command->config->state)->toBeInstanceOf(ReadsServerState::class)
        ->and($command->config->power)->toBeInstanceOf(SendServerPower::class)
        ->and($command->config->power)->toBeInstanceOf(SendsServerPower::class);
});

final class CompatibilityConfigFiles
{
    public function __construct(
        public ReadsFileContents $reader,
        public WritesFileContents $writer,
        public ListsDirectories $directories,
        public DeletesFiles $deleter,
    ) {}
}

final class CompatibilityConfigApply
{
    public function __construct(
        public CompatibilityConfigFiles $files,
        public ReadsServerState $state,
        public SendsServerPower $power,
    ) {}
}

#[AsCommand(name: 'compatibility:schedule-run')]
final class CompatibilityScheduleRunCommand extends Command
{
    public function __construct(public CompatibilityConfigApply $config)
    {
        parent::__construct();
    }
}
