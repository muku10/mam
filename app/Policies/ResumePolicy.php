<?php

declare(strict_types=1);

namespace App\Policies;

use App\Models\Admin;
use App\Models\Resume;

class ResumePolicy
{
    public function viewAny(Admin $actor): bool
    {
        return $actor->hasPermissionTo('resumes.view');
    }

    /** Also covers downloading the uploaded file. */
    public function view(Admin $actor, Resume $resume): bool
    {
        return $actor->hasPermissionTo('resumes.view');
    }

    public function delete(Admin $actor, Resume $resume): bool
    {
        return $actor->hasPermissionTo('resumes.delete');
    }
}
