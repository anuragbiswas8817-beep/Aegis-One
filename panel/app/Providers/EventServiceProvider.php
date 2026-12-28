<?php

declare(strict_types=1);

namespace AegisOne\Providers;

use Illuminate\Foundation\Support\Providers\EventServiceProvider as ServiceProvider;
use AegisOne\Events\Server\Installed as ServerInstalledEvent;
use AegisOne\Listeners\AuthenticationListener;
use AegisOne\Listeners\RevocationListener;
use AegisOne\Listeners\TwoFactorListener;
use AegisOne\Models\Server;
use AegisOne\Models\Subuser;
use AegisOne\Models\User;
use AegisOne\Notifications\ServerInstalled as ServerInstalledNotification;
use AegisOne\Observers\ServerObserver;
use AegisOne\Observers\SubuserObserver;
use AegisOne\Observers\UserObserver;

class EventServiceProvider extends ServiceProvider
{
    /**
     * The event to listener mappings for the application.
     */
    protected $listen = [
        ServerInstalledEvent::class => [ServerInstalledNotification::class],
    ];

    /**
     * The event subscribers to register.
     *
     * @var list<class-string>
     */
    protected $subscribe = [
        AuthenticationListener::class,
        RevocationListener::class,
        TwoFactorListener::class,
    ];

    protected static $shouldDiscoverEvents = false;

    /**
     * Register any events for your application.
     */
    public function boot(): void
    {
        parent::boot();

        User::observe(UserObserver::class);
        Server::observe(ServerObserver::class);
        Subuser::observe(SubuserObserver::class);
    }
}
