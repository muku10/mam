<?php

declare(strict_types=1);

namespace App\Policies;

use App\Models\Admin;
use App\Models\ContactMessage;

class ContactMessagePolicy
{
    public function viewAny(Admin $actor): bool
    {
        return $actor->hasPermissionTo('messages.view');
    }

    public function view(Admin $actor, ContactMessage $message): bool
    {
        return $actor->hasPermissionTo('messages.view');
    }

    public function delete(Admin $actor, ContactMessage $message): bool
    {
        return $actor->hasPermissionTo('messages.delete');
    }
}
