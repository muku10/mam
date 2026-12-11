<?php

declare(strict_types=1);

namespace App\Policies;

use App\Models\Admin;
use Spatie\Activitylog\Models\Activity;

/** The audit log is read-only: there are no create/update/delete abilities. */
class ActivityPolicy
{
    public function viewAny(Admin $actor): bool
    {
        return $actor->hasPermissionTo('audit.view');
    }

    public function view(Admin $actor, Activity $activity): bool
    {
        return $actor->hasPermissionTo('audit.view');
    }
}
