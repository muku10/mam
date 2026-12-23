<?php

declare(strict_types=1);

namespace App\Policies;

use App\Models\Admin;
use App\Models\Registration;

/** Children's personal data: the "viewer" role has neither permission. */
class RegistrationPolicy
{
    public function viewAny(Admin $actor): bool
    {
        return $actor->hasPermissionTo('registrations.view');
    }

    /** Also covers downloading the uploaded files. */
    public function view(Admin $actor, Registration $registration): bool
    {
        return $actor->hasPermissionTo('registrations.view');
    }

    public function delete(Admin $actor, Registration $registration): bool
    {
        return $actor->hasPermissionTo('registrations.delete');
    }
}
