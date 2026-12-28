<?php

declare(strict_types=1);

namespace AegisOne\Providers;

use Illuminate\Foundation\Support\Providers\AuthServiceProvider as ServiceProvider;
use Illuminate\Support\Facades\Gate;
use Laravel\Sanctum\Sanctum;
use AegisOne\Models\ApiKey;
use AegisOne\Models\Server;
use AegisOne\Models\User;
use AegisOne\Policies\ServerPolicy;

class AuthServiceProvider extends ServiceProvider
{
    /**
     * The model to policy mappings for the application.
     */
    protected $policies = [
        Server::class => ServerPolicy::class,
    ];

    public function boot(): void
    {
        Sanctum::usePersonalAccessTokenModel(ApiKey::class);

        // Root administrators implicitly hold every ability, including all admin API permissions.
        Gate::before(fn (User $user): ?true => $user->root_admin ? true : null);
    }
}
