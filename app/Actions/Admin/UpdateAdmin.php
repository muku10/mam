<?php

declare(strict_types=1);

namespace App\Actions\Admin;

use App\Models\Admin;
use App\Services\Auth\AdminSessionManager;
use App\Services\Security\AuditLogger;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

final class UpdateAdmin
{
    public function __construct(
        private readonly AuditLogger $audit,
        private readonly AdminSessionManager $sessions,
    ) {}

    /**
     * Name/email changes are recorded automatically (before/after) by the
     * LogsActivity trait; role and status changes are logged here.
     *
     * @param  array{name: string, email: string, role?: string|null, is_active?: bool|null}  $data
     */
    public function __invoke(Admin $admin, array $data, Admin $actor): void
    {
        DB::transaction(function () use ($admin, $data, $actor): void {
            $admin->fill(['name' => $data['name'], 'email' => Str::lower($data['email'])]);

            if (array_key_exists('is_active', $data) && $data['is_active'] !== null && ! $actor->is($admin)) {
                $admin->forceFill(['is_active' => $data['is_active']]);
            }

            $admin->save();

            if (! empty($data['role']) && ! $actor->is($admin)) {
                $oldRole = $admin->primaryRole();

                if ($oldRole !== $data['role']) {
                    $admin->syncRoles([$data['role']]);
                    $this->audit->log('admin.role.changed', 'Admin role changed', causer: $actor, subject: $admin, properties: [
                        'old' => ['role' => $oldRole],
                        'attributes' => ['role' => $data['role']],
                    ], logName: 'admin');
                }
            }
        });

        if (! $admin->is_active) {
            $this->sessions->revokeOthers($admin);
        }
    }
}
