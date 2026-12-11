<?php

declare(strict_types=1);

namespace App\Policies;

use App\Models\Admin;
use App\Models\SiteSection;

class SiteSectionPolicy
{
    public function viewAny(Admin $actor): bool
    {
        return $actor->hasPermissionTo('content.view');
    }

    public function update(Admin $actor, ?SiteSection $section = null): bool
    {
        return $actor->hasPermissionTo('content.update');
    }
}
