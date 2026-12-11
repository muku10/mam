<?php

it('redirects guests to the admin login', function (string $path): void {
    $this->get(adminUrl($path))->assertRedirect(adminUrl('login'));
})->with(['', 'dashboard', 'profile', 'security', 'admins', 'admins/create', 'subscribers', 'audit-log', 'password/change', 'confirm-password', 'two-factor/recovery-codes']);

it('shows the login page with noindex and no-store headers and a strict, path-scoped cookie', function (): void {
    $response = $this->get(adminUrl('login'));

    $response->assertOk()
        ->assertSee('Sign in')
        ->assertHeader('X-Robots-Tag', 'noindex, nofollow, noarchive');

    expect((string) $response->headers->get('Cache-Control'))->toContain('no-store');

    $cookie = collect($response->headers->getCookies())->first(fn ($c) => $c->getName() === config('admin.session_cookie'));
    expect($cookie)->not->toBeNull()
        ->and($cookie->getSameSite())->toBe('strict')
        ->and($cookie->getPath())->toBe(adminUrl())
        ->and($cookie->isHttpOnly())->toBeTrue();
});

it('does not expose the 2FA screens without a pending login', function (): void {
    $this->get(adminUrl('two-factor/challenge'))->assertRedirect(adminUrl('login'));
    $this->get(adminUrl('two-factor/setup'))->assertRedirect(adminUrl('login'));
});
