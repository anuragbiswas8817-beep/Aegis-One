<?php

declare(strict_types=1);

use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Auth\AuthenticationException;
use Illuminate\Contracts\Console\Kernel as ConsoleKernelContract;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Exceptions\HttpResponseException;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Routing\Middleware\SubstituteBindings;
use Illuminate\Session\TokenMismatchException;
use Illuminate\Support\Facades\Route;
use Illuminate\Validation\ValidationException;
use AegisOne\Console\Kernel;
use AegisOne\Console\Scheduler;
use AegisOne\Exceptions\ApiErrorResponse;
use AegisOne\Exceptions\DisplayException;
use AegisOne\Exceptions\Http\Connection\DaemonConnectionException;
use AegisOne\Http\Middleware\Activity\TrackAPIKey;
use AegisOne\Http\Middleware\Api\Admin\AuthenticateAdmin;
use AegisOne\Http\Middleware\Api\Application\AuthenticateApplicationUser;
use AegisOne\Http\Middleware\Api\AuthenticateIPAccess;
use AegisOne\Http\Middleware\Api\Client\RequireClientApiKey;
use AegisOne\Http\Middleware\Api\Client\SubstituteClientBindings;
use AegisOne\Http\Middleware\Api\Daemon\DaemonAuthenticate;
use AegisOne\Http\Middleware\Api\IsValidJson;
use AegisOne\Http\Middleware\EnsureStatefulRequests;
use AegisOne\Http\Middleware\LanguageMiddleware;
use AegisOne\Http\Middleware\MaintenanceMiddleware;
use AegisOne\Http\Middleware\RedirectIfAuthenticated;
use AegisOne\Http\Middleware\RememberThemeFlags;
use AegisOne\Http\Middleware\RequireTwoFactorAuthentication;
use AegisOne\Http\Middleware\SetSecurityHeaders;
use AegisOne\Http\Middleware\VerifyReCaptcha;
use AegisOne\Services\Themes\ThemeResolver;
use Symfony\Component\HttpKernel\Exception\HttpException;

// Keep Pterodactyl 2 extension providers, contracts and models usable after the
// AegisOne namespace rename. Composer has already been loaded by the entry point.
require_once __DIR__.'/pterodactyl-compatibility.php';

$app = Application::configure(basePath: $_ENV['APP_BASE_PATH'] ?? dirname(__DIR__))
    ->withRouting(using: function (): void {
        Route::middleware('web')->group(function (): void {
            Route::middleware(['auth.session', RequireTwoFactorAuthentication::class])
                ->group(base_path('routes/base.php'));

            Route::middleware('guest')->prefix('/auth')->group(base_path('routes/auth.php'));
        });

        Route::middleware(['api'])->group(function (): void {
            Route::middleware(['application-api', 'throttle:api.application'])
                ->prefix('/api/application')
                ->scopeBindings()
                ->group(base_path('routes/api-application.php'));

            Route::middleware(['client-api', 'throttle:api.client'])
                ->prefix('/api/client')
                ->scopeBindings()
                ->group(base_path('routes/api-client.php'));

            Route::middleware(['admin-api', 'throttle:api.admin'])
                ->prefix('/api/admin')
                ->scopeBindings()
                ->group(base_path('routes/api-admin.php'));
        });

        Route::middleware('daemon')
            ->prefix('/api/remote')
            ->scopeBindings()
            ->group(base_path('routes/api-remote.php'));
    })
    ->withMiddleware(function (Middleware $middleware): void {
        $middleware->append(SetSecurityHeaders::class);

        $middleware->trimStrings(except: [
            'password',
            'password_confirmation',
            fn (Request $request): bool => $request->is('api/client/servers/*/files', 'api/client/servers/*/files/*'),
        ]);

        $middleware->preventRequestForgery(except: ['remote/*', 'daemon/*']);

        $middleware->redirectGuestsTo('/auth/login');

        $middleware->priority([SubstituteClientBindings::class]);

        $middleware->web(append: [LanguageMiddleware::class, RememberThemeFlags::class]);

        // Written by the SPA, so it is never encrypted.
        $middleware->encryptCookies(except: [ThemeResolver::SCHEME_COOKIE]);

        $middleware->group('api', [
            EnsureStatefulRequests::class,
            'auth:sanctum',
            IsValidJson::class,
            TrackAPIKey::class,
            RequireTwoFactorAuthentication::class,
            AuthenticateIPAccess::class,
        ]);

        $middleware->group('application-api', [SubstituteBindings::class, AuthenticateApplicationUser::class]);
        $middleware->group('client-api', [SubstituteClientBindings::class, RequireClientApiKey::class]);
        $middleware->group('admin-api', [SubstituteBindings::class, AuthenticateAdmin::class]);
        $middleware->group('daemon', [SubstituteBindings::class, DaemonAuthenticate::class]);

        $middleware->alias([
            'guest' => RedirectIfAuthenticated::class,
            'recaptcha' => VerifyReCaptcha::class,
            'node.maintenance' => MaintenanceMiddleware::class,
        ]);
    })
    ->withSchedule(new Scheduler)
    ->withExceptions(function (Exceptions $exceptions): void {
        if (config('app.exceptions.report_all', false)) {
            $exceptions->stopIgnoring([
                AuthenticationException::class,
                AuthorizationException::class,
                HttpException::class,
                ModelNotFoundException::class,
                TokenMismatchException::class,
                ValidationException::class,
            ]);
        } else {
            // A failed Wings call is an HTTP exception that still logs its cause.
            $exceptions->stopIgnoring(HttpException::class)
                ->dontReportWhen(fn (Throwable $e): bool => $e instanceof HttpException && ! $e instanceof DaemonConnectionException);
        }

        $exceptions->dontFlash(['token', 'secret', 'password', 'password_confirmation']);

        $exceptions->render(fn (ValidationException $e, Request $request): ?JsonResponse => $request->expectsJson() ? ApiErrorResponse::validation($e) : null);

        $exceptions->render(fn (AuthenticationException $e, Request $request): JsonResponse|RedirectResponse => $request->expectsJson()
            ? ApiErrorResponse::render($e)
            : redirect()->guest('/auth/login'));

        // These answer API routes in JSON even when the client does not ask for it.
        $exceptions->render(fn (DisplayException|DaemonConnectionException $e, Request $request): ?JsonResponse => $request->is('api/*')
            ? ApiErrorResponse::render($e)
            : null);

        $exceptions->render(fn (Throwable $e, Request $request): ?JsonResponse => $request->expectsJson() && ! $e instanceof HttpResponseException
            ? ApiErrorResponse::render($e)
            : null);
    })
    ->create();

// PHP class aliases do not register Laravel container aliases. Once all core
// providers have registered, map every bound AegisOne contract to its former
// Pterodactyl name before extension providers and their schedules are loaded.
$app->registered(function (Application $app): void {
    $legacyContracts = [];

    foreach (array_keys($app->getBindings()) as $abstract) {
        if (! is_string($abstract) || ! str_starts_with($abstract, 'AegisOne\\Contracts\\')) {
            continue;
        }

        $legacy = 'Pterodactyl\\'.mb_substr($abstract, mb_strlen('AegisOne\\'));
        $legacyContracts[$abstract] = $legacy;
        $app->alias($abstract, $legacy);
    }

    // A container alias resolves to the canonical binding without loading the
    // legacy PHP interface. Load that interface through the existing lazy
    // autoloader before the container returns an implementation to a legacy
    // type hint, otherwise PHP rejects the otherwise valid AegisOne action.
    $app->beforeResolving(static function (string $abstract) use ($legacyContracts): void {
        if (! isset($legacyContracts[$abstract])) {
            return;
        }

        interface_exists($legacyContracts[$abstract]);
    });
});

// The panel's console kernel adds extension commands after its own. Artisan resolves the
// kernel before any provider registers, so it is bound here rather than in a provider.
$app->singleton(ConsoleKernelContract::class, Kernel::class);

if (isset($_ENV['APP_STORAGE_PATH'])) {
    $app->useStoragePath($_ENV['APP_STORAGE_PATH']);
}

return $app;
