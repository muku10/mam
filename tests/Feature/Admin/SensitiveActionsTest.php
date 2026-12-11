<?php

use App\Models\Admin;
use App\Support\SafeRedirect;

it('requires password confirmation before deleting an admin', function (): void {
    $super = createAdmin('super-admin');
    $target = createAdmin('viewer');

    actingAsAdmin($super)->delete(adminUrl("admins/{$target->id}"))->assertRedirect(adminUrl('confirm-password'));
    expect(Admin::find($target->id))->not->toBeNull();

    actingAsAdmin($super, passwordConfirmed: true)->delete(adminUrl("admins/{$target->id}"))->assertRedirect(adminUrl('admins'));
    expect(Admin::find($target->id))->toBeNull();
});

it('requires password confirmation before editing roles or changing the profile email', function (string $method, string $path): void {
    $super = createAdmin('super-admin');
    $target = createAdmin('viewer');
    $path = str_replace('{id}', (string) $target->id, $path);

    actingAsAdmin($super)->{$method}(adminUrl($path), ['name' => 'X', 'email' => 'x@example.com'])
        ->assertRedirect(adminUrl('confirm-password'));
})->with([
    ['get', 'admins/{id}/edit'],
    ['put', 'admins/{id}'],
    ['put', 'profile'],
    ['post', 'security/recovery-codes'],
    ['get', 'security/two-factor'],
    ['delete', 'security/sessions/others'],
    ['post', 'admins/{id}/reset-two-factor'],
]);

it('confirms the password and returns to the intended page', function (): void {
    $super = createAdmin('super-admin');
    $target = createAdmin('viewer');

    actingAsAdmin($super)->get(adminUrl("admins/{$target->id}/edit"))->assertRedirect(adminUrl('confirm-password'));

    $this->post(adminUrl('confirm-password'), ['password' => 'wrong'])->assertSessionHasErrors('password');
    $this->post(adminUrl('confirm-password'), ['password' => 'Correct-Horse-B4ttery!'])
        ->assertRedirect('http://localhost'.adminUrl("admins/{$target->id}/edit"));
});

it('ignores an off-site intended URL (open redirect protection)', function (): void {
    actingAsAdmin(createAdmin())
        ->withSession(['url.intended' => 'https://evil.example/phish', 'admin.last_activity' => now()->getTimestamp()])
        ->post(adminUrl('confirm-password'), ['password' => 'Correct-Horse-B4ttery!'])
        ->assertRedirect(adminUrl('dashboard'));
});

it('rejects protocol-relative and backslash intended URLs', function (string $url): void {
    expect(SafeRedirect::isSafeAdminUrl($url))->toBeFalse();
})->with(['//evil.example/panel-test', '/\\evil.example', 'https://evil.example/panel-test/dashboard', 'javascript:alert(1)', '/panel-testing']);

it('accepts same-site admin URLs', function (): void {
    expect(SafeRedirect::isSafeAdminUrl('http://localhost/panel-test/dashboard'))->toBeTrue()
        ->and(SafeRedirect::isSafeAdminUrl('/panel-test/admins/1/edit'))->toBeTrue();
});
