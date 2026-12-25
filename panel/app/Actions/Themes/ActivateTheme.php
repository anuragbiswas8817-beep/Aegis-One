<?php

declare(strict_types=1);

namespace AegisOne\Actions\Themes;

use AegisOne\Contracts\Themes\ActivatesThemes;
use AegisOne\Exceptions\Extensions\InvalidExtensionException;
use AegisOne\Services\Themes\ThemeRepository;

final readonly class ActivateTheme implements ActivatesThemes
{
    public function __construct(private ThemeRepository $themes) {}

    public function activate(string $id): void
    {
        $problem = $this->themes->activationProblem($id);
        throw_if($problem !== null, InvalidExtensionException::class, $problem);

        $this->themes->setActive($id);
    }
}
