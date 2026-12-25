<?php

declare(strict_types=1);

namespace AegisOne\Tests\Pest\Unit\Http\Middleware\LanguageMiddlewareTest;

use AegisOne\Http\Middleware\LanguageMiddleware;
use AegisOne\Models\User;

uses(\AegisOne\Tests\Unit\Http\Middleware\MiddlewareTestCase::class);
test('language is set for guest', function () {
    $this->setRequestUserModel(null);
    getMiddleware()->handle($this->request, $this->getClosureAssertions());
    expect($this->app->getLocale())->toBe('en');
});
test('language is set with authenticated user', function () {
    $user = User::factory()->make(['language' => 'de']);
    $this->setRequestUserModel($user);
    getMiddleware()->handle($this->request, $this->getClosureAssertions());
    expect($this->app->getLocale())->toBe('de');
});
/**
 * Return an instance of the middleware using the real application.
 */
function getMiddleware(): LanguageMiddleware
{
    return app(LanguageMiddleware::class);
}
