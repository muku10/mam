<?php

use App\Actions\Admin\ChangeAdminPassword;
use Illuminate\Support\Facades\Hash;

it('forces a password change before using the panel', function (): void {
    $admin = createAdmin(state: fn ($f) => $f->mustChangePassword());

    actingAsAdmin($admin)->get(adminUrl('dashboard'))->assertRedirect(adminUrl('password/change'));
    actingAsAdmin($admin)->get(adminUrl('password/change'))->assertOk();
});

it('rejects weak passwords', function (string $password): void {
    $admin = createAdmin(state: fn ($f) => $f->mustChangePassword());

    actingAsAdmin($admin)->put(adminUrl('password/change'), [
        'current_password' => 'Correct-Horse-B4ttery!',
        'password' => $password,
        'password_confirmation' => $password,
    ])->assertSessionHasErrors('password');
})->with([
    'too short' => 'Sh0rt!pass',
    'no symbol' => 'NoSymbolsHere1234',
    'no number' => 'No-Numbers-Here!!',
    'no upper case' => 'all-lower-case-1!',
]);

it('rejects passwords found in data breaches', function (): void {
    // "Breached-Passw0rd!" is listed in BREACHED_PASSWORDS (tests/Pest.php).
    $admin = createAdmin(state: fn ($f) => $f->mustChangePassword());

    actingAsAdmin($admin)->put(adminUrl('password/change'), [
        'current_password' => 'Correct-Horse-B4ttery!',
        'password' => 'Breached-Passw0rd!',
        'password_confirmation' => 'Breached-Passw0rd!',
    ])->assertSessionHasErrors('password');
});

it('blocks reuse of any of the last 5 passwords', function (): void {
    $admin = createAdmin();
    $change = app(ChangeAdminPassword::class);
    $change($admin, 'Old-Password-0ne!');
    $change($admin, 'Old-Password-Tw0!');

    actingAsAdmin($admin)->put(adminUrl('security/password'), [
        'current_password' => 'Old-Password-Tw0!',
        'password' => 'Old-Password-0ne!',
        'password_confirmation' => 'Old-Password-0ne!',
    ])->assertSessionHasErrors('password');
});

it('accepts a strong new password, records history and clears the flag', function (): void {
    $admin = createAdmin(state: fn ($f) => $f->mustChangePassword());

    actingAsAdmin($admin)->put(adminUrl('password/change'), [
        'current_password' => 'Correct-Horse-B4ttery!',
        'password' => 'A-Brand-New-Pa55phrase!',
        'password_confirmation' => 'A-Brand-New-Pa55phrase!',
    ])->assertRedirect(adminUrl('dashboard'));

    $admin->refresh();
    expect($admin->must_change_password)->toBeFalse()
        ->and($admin->passwordHistories()->count())->toBe(1)
        ->and(Hash::check('A-Brand-New-Pa55phrase!', $admin->password))->toBeTrue();
});

it('keeps only the last 5 password hashes', function (): void {
    $admin = createAdmin();
    $change = app(ChangeAdminPassword::class);

    foreach (range(1, 7) as $i) {
        $change($admin, "Rotating-Passw0rd-{$i}!");
    }

    expect($admin->passwordHistories()->count())->toBe(5);
});
