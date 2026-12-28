<?php

declare(strict_types=1);

namespace App\Policies;

use App\Models\Admin;

/** The gallery is saved as a whole, so there are no per-category abilities. */
class GalleryCategoryPolicy
{
    public function viewAny(Admin $actor): bool
    {
        return $actor->hasPermissionTo('gallery.view');
    }

    public function update(Admin $actor): bool
    {
        return $actor->hasPermissionTo('gallery.update');
    }

    public function delete(Admin $actor): bool
    {
        return $actor->hasPermissionTo('gallery.delete');
    }
}
