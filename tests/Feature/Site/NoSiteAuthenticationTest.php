<?php

use Illuminate\Support\Facades\Route;

it('exposes no authentication routes on the public site', function (string $uri): void {
    $this->get($uri)->assertNotFound();
})->with(['/login', '/register', '/logout', '/forgot-password', '/password/reset', '/reset-password', '/email/verify', '/user', '/dashboard', '/admin', '/up', '/storage/test.txt']);

it('only registers auth-related routes under the admin prefix', function (): void {
    $offending = collect(Route::getRoutes()->getRoutes())
        ->filter(fn ($route) => preg_match('/login|logout|register|password|two-factor/i', $route->uri()) === 1)
        ->reject(fn ($route) => str_starts_with($route->uri(), config('admin.path').'/'))
        ->map(fn ($route) => $route->uri());

    expect($offending->all())->toBe([]);
});

it('uses the admin guard as the only guard', function (): void {
    expect(array_keys(config('auth.guards')))->toBe(['admin'])
        ->and(config('auth.defaults.guard'))->toBe('admin')
        ->and(config('auth.passwords'))->toBe([]);
});
