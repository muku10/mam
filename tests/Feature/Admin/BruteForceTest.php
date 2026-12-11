<?php

use App\Notifications\AdminAccountLocked;
use Illuminate\Routing\Middleware\ThrottleRequests;
use Illuminate\Support\Facades\Notification;

it('rate-limits login attempts to 5 per minute per email and IP', function (): void {
    foreach (range(1, 5) as $i) {
        $this->post(adminUrl('login'), ['email' => 'target@example.com', 'password' => 'wrong'])->assertStatus(302);
    }

    $this->post(adminUrl('login'), ['email' => 'target@example.com', 'password' => 'wrong'])->assertStatus(429);
});

it('rate-limits 2FA attempts to 5 per minute', function (): void {
    $admin = createAdmin(attributes: []);
    $admin->forceFill(['failed_login_attempts' => 0])->save();
    $this->post(adminUrl('login'), ['email' => $admin->email, 'password' => 'Correct-Horse-B4ttery!']);

    foreach (range(1, 5) as $i) {
        $this->post(adminUrl('two-factor/challenge'), ['code' => '000000'])->assertStatus(302);
    }

    $this->post(adminUrl('two-factor/challenge'), ['code' => '000000'])->assertStatus(429);
});

it('locks the account after 10 failed attempts and emails the admin', function (): void {
    $this->withoutMiddleware(ThrottleRequests::class);
    $admin = createAdmin();

    foreach (range(1, 10) as $i) {
        $this->post(adminUrl('login'), ['email' => $admin->email, 'password' => 'wrong-password']);
    }

    expect($admin->fresh()->isLocked())->toBeTrue();
    Notification::assertSentTo($admin, AdminAccountLocked::class);

    // Even the correct password is now refused, with the same generic error.
    $this->post(adminUrl('login'), ['email' => $admin->email, 'password' => 'Correct-Horse-B4ttery!'])
        ->assertSessionHasErrors(['email' => 'These credentials do not match our records.']);
    $this->assertGuest('admin');
});

it('lets a super-admin unlock a locked account', function (): void {
    $super = createAdmin();
    $locked = createAdmin('editor', state: fn ($f) => $f->locked());

    actingAsAdmin($super, passwordConfirmed: true)
        ->post(adminUrl("admins/{$locked->id}/unlock"))
        ->assertRedirect();

    expect($locked->fresh()->isLocked())->toBeFalse();
});
