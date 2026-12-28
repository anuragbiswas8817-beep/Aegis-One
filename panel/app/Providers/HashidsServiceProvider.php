<?php

declare(strict_types=1);

namespace AegisOne\Providers;

use Illuminate\Config\Repository;
use Illuminate\Support\ServiceProvider;
use AegisOne\Contracts\Extensions\HashidsInterface;
use AegisOne\Extensions\Hashids;

class HashidsServiceProvider extends ServiceProvider
{
    /**
     * Register the ability to use Hashids.
     */
    public function register(): void
    {
        $this->app->singleton(function (): HashidsInterface {
            $config = $this->app->make(Repository::class);

            return new Hashids(
                $config->string('hashids.salt', ''),
                $config->integer('hashids.length'),
                $config->string('hashids.alphabet', 'abcdefghijkmlnopqrstuvwxyzABCDEFGHIJKLMNOPQRSTUVWXYZ1234567890')
            );
        });

        $this->app->alias(HashidsInterface::class, 'hashids');
    }
}
