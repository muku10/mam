<?php

use App\Services\Auth\TwoFactorService;

it('forces 2FA enrolment on first sign-in and shows 8 recovery codes once', function (): void {
    $admin = createAdmin(state: fn ($f) => $f->withoutTwoFactor());

    $this->post(adminUrl('login'), ['email' => $admin->email, 'password' => 'Correct-Horse-B4ttery!'])
        ->assertRedirect(adminUrl('two-factor/setup'));

    $this->get(adminUrl('two-factor/setup'))->assertOk()->assertSee('data:image/svg+xml;base64,', false);
    $secret = session('admin.2fa_setup_secret');

    $this->post(adminUrl('two-factor/setup'), ['code' => currentOtp($secret)])
        ->assertRedirect(adminUrl('two-factor/recovery-codes'));

    $this->assertAuthenticatedAs($admin, 'admin');
    $admin->refresh();
    expect($admin->hasTwoFactorEnabled())->toBeTrue()
        ->and($admin->two_factor_recovery_codes)->toHaveCount(8)
        // Secret is encrypted at rest.
        ->and(DB::table('admins')->where('id', $admin->id)->value('two_factor_secret'))->not->toBe($secret);

    $this->get(adminUrl('two-factor/recovery-codes'))->assertOk()->assertSee('Save your recovery codes');
    // Flash data: not shown a second time.
    $this->get(adminUrl('two-factor/recovery-codes'))->assertRedirect(adminUrl('dashboard'));
});

it('rejects a wrong code during enrolment', function (): void {
    $admin = createAdmin(state: fn ($f) => $f->withoutTwoFactor());
    $this->post(adminUrl('login'), ['email' => $admin->email, 'password' => 'Correct-Horse-B4ttery!']);
    $this->get(adminUrl('two-factor/setup'));

    $this->post(adminUrl('two-factor/setup'), ['code' => '123456'])->assertSessionHasErrors('code');
    $this->assertGuest('admin');
});

it('accepts a recovery code exactly once', function (): void {
    $service = app(TwoFactorService::class);
    $codes = $service->generateRecoveryCodes();
    $admin = createAdmin();
    $admin->forceFill(['two_factor_recovery_codes' => $codes['hashed']])->save();

    $this->post(adminUrl('login'), ['email' => $admin->email, 'password' => 'Correct-Horse-B4ttery!']);
    $this->post(adminUrl('two-factor/challenge'), ['recovery_code' => $codes['plain'][0]])->assertRedirect(adminUrl('dashboard'));
    expect($admin->fresh()->two_factor_recovery_codes)->toHaveCount(7);

    $this->post(adminUrl('logout'));
    $this->post(adminUrl('login'), ['email' => $admin->email, 'password' => 'Correct-Horse-B4ttery!']);
    $this->post(adminUrl('two-factor/challenge'), ['recovery_code' => $codes['plain'][0]])->assertSessionHasErrors('code');
    $this->assertGuest('admin');
});

it('prevents TOTP replay within the same time step', function (): void {
    $admin = createAdmin();
    $service = app(TwoFactorService::class);
    $code = currentOtp($admin->two_factor_secret);

    expect($service->verify($admin, $code))->toBeTrue()
        ->and($service->verify($admin->fresh(), $code))->toBeFalse();
});

it('signs out an authenticated admin that has no 2FA configured', function (): void {
    $admin = createAdmin(state: fn ($f) => $f->withoutTwoFactor());

    actingAsAdmin($admin)->get(adminUrl('dashboard'))->assertRedirect(adminUrl('login'));
    $this->assertGuest('admin');
});

it('expires a pending login after the configured time', function (): void {
    $admin = createAdmin();
    $this->post(adminUrl('login'), ['email' => $admin->email, 'password' => 'Correct-Horse-B4ttery!']);

    $this->travel(11)->minutes();

    $this->post(adminUrl('two-factor/challenge'), ['code' => currentOtp($admin->two_factor_secret)])
        ->assertRedirect(adminUrl('login'));
    $this->assertGuest('admin');
});
