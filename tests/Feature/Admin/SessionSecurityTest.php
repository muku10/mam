<?php

it('signs the admin out after 30 minutes of inactivity', function (): void {
    $admin = createAdmin();

    $this->actingAs($admin, 'admin')
        ->withSession(['admin.last_activity' => now()->subMinutes(31)->getTimestamp()])
        ->get(adminUrl('dashboard'))
        ->assertRedirect(adminUrl('login'));

    $this->assertGuest('admin');
});

it('keeps an active session alive', function (): void {
    $admin = createAdmin();

    $this->actingAs($admin, 'admin')
        ->withSession(['admin.last_activity' => now()->subMinutes(10)->getTimestamp()])
        ->get(adminUrl('dashboard'))
        ->assertOk();
});

it('signs out an admin whose account was deactivated', function (): void {
    $admin = createAdmin();
    $admin->forceFill(['is_active' => false])->save();

    actingAsAdmin($admin)->get(adminUrl('dashboard'))->assertRedirect(adminUrl('login'));
    $this->assertGuest('admin');
});

it('shows the security page with the sessions section', function (): void {
    actingAsAdmin(createAdmin())->get(adminUrl('security'))->assertOk()->assertSee('Active sessions');
});
