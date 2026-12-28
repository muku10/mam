<?php

declare(strict_types=1);

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Spatie\Permission\PermissionRegistrar;

/**
 * Idempotent. Add permissions for new admin modules here (see README).
 */
class RolesAndPermissionsSeeder extends Seeder
{
    /** @var array<string, list<string>> */
    public const MATRIX = [
        'super-admin' => [
            'dashboard.view',
            'content.view', 'content.update',
            'gallery.view', 'gallery.update', 'gallery.delete',
            'admins.view', 'admins.create', 'admins.update', 'admins.delete',
            'subscribers.view', 'subscribers.delete',
            'messages.view', 'messages.delete',
            'resumes.view', 'resumes.delete',
            'registrations.view', 'registrations.delete',
            'audit.view',
        ],
        'editor' => [
            'dashboard.view',
            'content.view', 'content.update',
            'gallery.view', 'gallery.update', 'gallery.delete',
            'subscribers.view', 'subscribers.delete',
            'messages.view', 'messages.delete',
            'resumes.view', 'resumes.delete',
            'registrations.view', 'registrations.delete',
        ],
        'viewer' => [
            'dashboard.view',
            'content.view',
            'gallery.view',
            'subscribers.view',
            'messages.view',
            'resumes.view',
            // No registrations.view: they hold children's Aadhaar numbers and medical history.
        ],
    ];

    public function run(): void
    {
        app(PermissionRegistrar::class)->forgetCachedPermissions();

        $all = array_values(array_unique(array_merge(...array_values(self::MATRIX))));

        foreach ($all as $permission) {
            Permission::findOrCreate($permission, 'admin');
        }

        foreach (self::MATRIX as $role => $permissions) {
            Role::findOrCreate($role, 'admin')->syncPermissions($permissions);
        }

        app(PermissionRegistrar::class)->forgetCachedPermissions();
    }
}
