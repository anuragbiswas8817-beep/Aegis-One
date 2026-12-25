<?php

declare(strict_types=1);

namespace AegisOne\Console\Commands\Themes;

use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;
use AegisOne\Services\Themes\ThemeRepository;

#[Description('Make the built-in classic theme active again.')]
#[Signature('p:theme:reset')]
class ResetCommand extends Command
{
    public function handle(ThemeRepository $themes): int
    {
        $themes->setActive(ThemeRepository::CLASSIC);

        $this->components->info('The panel is back on the classic theme.');

        return self::SUCCESS;
    }
}
