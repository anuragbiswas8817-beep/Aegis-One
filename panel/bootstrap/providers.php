<?php

declare(strict_types=1);

return [
    AegisOne\Providers\ActivityLogServiceProvider::class,
    AegisOne\Providers\ActionServiceProvider::class,
    AegisOne\Providers\AppServiceProvider::class,
    AegisOne\Providers\AuthServiceProvider::class,
    AegisOne\Providers\BackupsServiceProvider::class,
    AegisOne\Providers\BladeServiceProvider::class,
    AegisOne\Providers\EventServiceProvider::class,
    AegisOne\Providers\HashidsServiceProvider::class,
    AegisOne\Providers\ViewComposerServiceProvider::class,
    // Last so extensions register against a fully-bound core container.
    AegisOne\Providers\ExtensionServiceProvider::class,
];
