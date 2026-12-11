<?php

declare(strict_types=1);

namespace App\Policies;

use App\Models\Admin;

class AdminPolicy
{
    public function viewAny(Admin $actor): bool
    {
        return $actor->hasPermissionTo('admins.view');
    }

    public function view(Admin $actor, Admin $admin): bool
    {
        return $actor->hasPermissionTo('admins.view');
    }

    public function create(Admin $actor): bool
    {
        return $actor->hasPermissionTo('admins.create');
    }

    public function update(Admin $actor, Admin $admin): bool
    {
        return $actor->hasPermissionTo('admins.update');
    }

    /** Password / 2FA reset and unlock: never on your own account from here. */
    public function manageSecurity(Admin $actor, Admin $admin): bool
    {
        return $actor->hasPermissionTo('admins.update') && ! $actor->is($admin);
    }

    public function delete(Admin $actor, Admin $admin): bool
    {
        if (! $actor->hasPermissionTo('admins.delete') || $actor->is($admin)) {
            return false;
        }

        // Never delete the last super-admin.
        return ! ($admin->hasRole('super-admin') && Admin::role('super-admin')->count() <= 1);
    }
}
