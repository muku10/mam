<?php

use App\Notifications\NewDeviceLogin;
use Illuminate\Support\Facades\Notification;
use Spatie\Activitylog\Models\Activity;

it('uses a generic error for a wrong password and for an unknown email', function (): void {
    $admin = createAdmin();

    $wrongPassword = $this->post(adminUrl('login'), ['email' => $admin->email, 'password' => 'wrong-password']);
    $unknownEmail = $this->post(adminUrl('login'), ['email' => 'nobody@example.com', 'password' => 'wrong-password']);

    $wrongPassword->assertSessionHasErrors(['email' => 'These credentials do not match our records.']);
    $unknownEmail->assertSessionHasErrors(['email' => 'These credentials do not match our records.']);
    $this->assertGuest('admin');
});

it('requires the second factor before authenticating', function (): void {
    $admin = createAdmin();

    $this->post(adminUrl('login'), ['email' => $admin->email, 'password' => 'Correct-Horse-B4ttery!'])
        ->assertRedirect(adminUrl('two-factor/challenge'));

    $this->assertGuest('admin');
    $this->get(adminUrl('dashboard'))->assertRedirect(adminUrl('login'));
});

it('signs in with password + TOTP, regenerates the session and alerts on a new device', function (): void {
    $admin = createAdmin();

    $this->post(adminUrl('login'), ['email' => $admin->email, 'password' => 'Correct-Horse-B4ttery!']);
    $sessionIdAfterPassword = session()->getId();

    $this->post(adminUrl('two-factor/challenge'), ['code' => currentOtp($admin->two_factor_secret)])
        ->assertRedirect(adminUrl('dashboard'));

    $this->assertAuthenticatedAs($admin, 'admin');
    expect(session()->getId())->not->toBe($sessionIdAfterPassword);
    Notification::assertSentTo($admin, NewDeviceLogin::class);
    expect(Activity::where('event', 'admin.login.succeeded')->exists())->toBeTrue();
    $this->get(adminUrl('dashboard'))->assertOk()->assertSee('Dashboard');
});

it('rejects an invalid TOTP code', function (): void {
    $admin = createAdmin();

    $this->post(adminUrl('login'), ['email' => $admin->email, 'password' => 'Correct-Horse-B4ttery!']);
    $this->post(adminUrl('two-factor/challenge'), ['code' => '000000'])->assertSessionHasErrors('code');

    $this->assertGuest('admin');
    expect($admin->fresh()->failed_login_attempts)->toBe(1);
});

it('logs failed sign-ins to the audit log', function (): void {
    $this->post(adminUrl('login'), ['email' => 'nobody@example.com', 'password' => 'nope']);

    expect(Activity::where('event', 'admin.login.failed')->count())->toBe(1);
});

it('refuses inactive accounts with the same generic error', function (): void {
    $admin = createAdmin(attributes: []);
    $admin->forceFill(['is_active' => false])->save();

    $this->post(adminUrl('login'), ['email' => $admin->email, 'password' => 'Correct-Horse-B4ttery!'])
        ->assertSessionHasErrors(['email' => 'These credentials do not match our records.']);
});

it('invalidates the session on logout', function (): void {
    $admin = createAdmin();

    actingAsAdmin($admin)->post(adminUrl('logout'))->assertRedirect(adminUrl('login'));

    $this->assertGuest('admin');
});

it('redirects an authenticated admin away from the login page', function (): void {
    actingAsAdmin(createAdmin())->get(adminUrl('login'))->assertRedirect(adminUrl('dashboard'));
});

it('stores passwords with argon2id', function (): void {
    expect(createAdmin()->password)->toStartWith('$argon2id$');
});
