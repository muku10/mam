<?php

declare(strict_types=1);

namespace App\Actions\Admin;

use App\Models\Admin;
use App\Services\Auth\AdminSessionManager;
use App\Services\Security\AuditLogger;

final class DeleteAdmin
{
    public function __construct(
        private readonly AdminSessionManager $sessions,
        private readonly AuditLogger $audit,
    ) {}

    public function __invoke(Admin $admin, Admin $actor): void
    {
        $snapshot = ['name' => $admin->name, 'email' => $admin->email, 'role' => $admin->primaryRole()];

        $this->sessions->revokeOthers($admin);
        $admin->delete();

        $this->audit->log('admin.deleted', 'Admin account deleted', causer: $actor, properties: ['old' => $snapshot], logName: 'admin');
    }
}
