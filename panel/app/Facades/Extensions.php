<?php

declare(strict_types=1);

namespace AegisOne\Facades;

use Illuminate\Support\Facades\Facade;
use AegisOne\Services\Extensions\ExtensionRepository;
use AegisOne\Services\Extensions\ExtensionSettings;

/**
 * The extension runtime for code outside a provider: an extension's typed settings, and
 * whether an extension is running right now.
 *
 * @method static ExtensionSettings settings(string $identifier)
 * @method static bool isAvailable(string $identifier)
 *
 * @see ExtensionRepository
 */
class Extensions extends Facade
{
    protected static function getFacadeAccessor(): string
    {
        return ExtensionRepository::class;
    }
}
