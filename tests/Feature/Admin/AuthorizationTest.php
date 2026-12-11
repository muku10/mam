<?php

use App\Models\Admin;
use App\Models\NewsletterSubscriber;
use Spatie\Activitylog\Models\Activity;

it('allows a super-admin into every module', function (string $path): void {
    actingAsAdmin(createAdmin('super-admin'))->get(adminUrl($path))->assertOk();
})->with(['dashboard', 'admins', 'admins/create', 'subscribers', 'audit-log', 'profile', 'security']);

it('returns 403 for modules outside the role', function (string $role, string $path): void {
    actingAsAdmin(createAdmin($role))->get(adminUrl($path))->assertForbidden();
})->with([
    ['editor', 'admins'],
    ['editor', 'admins/create'],
    ['editor', 'audit-log'],
    ['viewer', 'admins'],
    ['viewer', 'audit-log'],
]);

it('lets editors and viewers read the subscriber inbox', function (string $role): void {
    actingAsAdmin(createAdmin($role))->get(adminUrl('subscribers'))->assertOk();
})->with(['editor', 'viewer']);

it('forbids a viewer from deleting subscribers', function (): void {
    $subscriber = NewsletterSubscriber::create(['email' => 'p@example.com']);

    actingAsAdmin(createAdmin('viewer'), passwordConfirmed: true)
        ->delete(adminUrl("subscribers/{$subscriber->id}"))
        ->assertForbidden();

    expect($subscriber->fresh())->not->toBeNull();
});

it('forbids editors from managing other admins (no IDOR)', function (): void {
    $other = createAdmin('viewer');

    actingAsAdmin(createAdmin('editor'), passwordConfirmed: true)
        ->put(adminUrl("admins/{$other->id}"), ['name' => 'Hacked', 'email' => $other->email, 'role' => 'super-admin'])
        ->assertForbidden();

    expect($other->fresh()->name)->not->toBe('Hacked')
        ->and($other->fresh()->hasRole('super-admin'))->toBeFalse();
});

it('prevents deleting yourself or the last super-admin', function (): void {
    $super = createAdmin('super-admin');

    actingAsAdmin($super, passwordConfirmed: true)->delete(adminUrl("admins/{$super->id}"))->assertForbidden();
    expect(Admin::count())->toBe(1);
});

it('logs role changes with before and after values', function (): void {
    $super = createAdmin('super-admin');
    $target = createAdmin('viewer');

    actingAsAdmin($super, passwordConfirmed: true)
        ->put(adminUrl("admins/{$target->id}"), ['name' => $target->name, 'email' => $target->email, 'role' => 'editor', 'is_active' => '1'])
        ->assertRedirect(adminUrl('admins'));

    expect($target->fresh()->hasRole('editor'))->toBeTrue();
    $activity = Activity::where('event', 'admin.role.changed')->sole();
    expect($activity->getProperty('old.role'))->toBe('viewer')
        ->and($activity->getProperty('attributes.role'))->toBe('editor')
        ->and($activity->getProperty('ip'))->not->toBeNull();
});

it('creates an admin with a temporary password that must be changed', function (): void {
    actingAsAdmin(createAdmin('super-admin'))
        ->post(adminUrl('admins'), ['name' => 'New Editor', 'email' => 'New@Example.com', 'role' => 'editor'])
        ->assertRedirect(adminUrl('admins'))
        ->assertSessionHas('temporary_password');

    $admin = Admin::where('email', 'new@example.com')->sole();
    expect($admin->must_change_password)->toBeTrue()
        ->and($admin->hasRole('editor'))->toBeTrue()
        ->and($admin->hasTwoFactorEnabled())->toBeFalse();
});
