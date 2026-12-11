<?php

use App\Models\Admin;
use Database\Seeders\RolesAndPermissionsSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Notification;
use PragmaRX\Google2FA\Google2FA;
use Tests\TestCase;

pest()->extend(TestCase::class)
    ->use(RefreshDatabase::class)
    ->beforeEach(function (): void {
        // Front-end assets are not needed to test server behaviour.
        $this->withoutVite();
        // Never call the real HaveIBeenPwned API from tests.
        Http::preventStrayRequests();
        Http::fake(['api.pwnedpasswords.com/*' => fn ($request) => Http::response(pwnedRangeResponse((string) $request->url()), 200)]);
        Notification::fake();
        $this->seed(RolesAndPermissionsSeeder::class);
    })
    ->in('Feature');

/** Admin URL helper (prefix comes from ADMIN_PATH=panel-test in phpunit.xml). */
function adminUrl(string $path = ''): string
{
    return '/'.config('admin.path').($path !== '' ? '/'.ltrim($path, '/') : '');
}

/**
 * @param  array<string, mixed>  $attributes
 */
function createAdmin(string $role = 'super-admin', array $attributes = [], ?callable $state = null): Admin
{
    $factory = Admin::factory();

    if ($state !== null) {
        $factory = $state($factory);
    }

    $admin = $factory->create($attributes);
    $admin->assignRole($role);

    return $admin->refresh();
}

/** Authenticate as a fully signed-in admin (2FA done, session fresh). */
function actingAsAdmin(Admin $admin, bool $passwordConfirmed = false): TestCase
{
    $session = ['admin.last_activity' => now()->getTimestamp()];

    if ($passwordConfirmed) {
        $session['auth.password_confirmed_at'] = now()->getTimestamp();
    }

    return test()->actingAs($admin, 'admin')->withSession($session);
}

function currentOtp(string $secret): string
{
    return (new Google2FA)->getCurrentOtp($secret);
}

/** A time-trap token issued long enough ago to look human. */
function humanFormToken(): string
{
    return Crypt::encryptString((string) now()->subSeconds(10)->getTimestamp());
}

/** Passwords the faked HaveIBeenPwned API reports as breached. */
const BREACHED_PASSWORDS = ['Breached-Passw0rd!'];

function pwnedRangeResponse(string $url): string
{
    $prefix = strtoupper(substr($url, -5));

    return collect(BREACHED_PASSWORDS)
        ->map(fn (string $password) => strtoupper(sha1($password)))
        ->filter(fn (string $hash) => str_starts_with($hash, $prefix))
        ->map(fn (string $hash) => substr($hash, 5).':1000')
        ->implode("\r\n");
}
