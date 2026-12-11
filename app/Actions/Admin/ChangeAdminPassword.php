<?php

declare(strict_types=1);

namespace App\Actions\Admin;

use App\Models\Admin;
use App\Services\Security\AuditLogger;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;

final class ChangeAdminPassword
{
    public function __construct(private readonly AuditLogger $audit) {}

    /**
     * @param  bool  $requireChangeOnNextLogin  true when a super-admin sets a temporary password
     */
    public function __invoke(Admin $admin, string $password, ?Admin $actor = null, bool $requireChangeOnNextLogin = false): void
    {
        DB::transaction(function () use ($admin, $password, $requireChangeOnNextLogin): void {
            $hash = Hash::make($password);

            $admin->forceFill([
                'password' => $hash,
                'password_changed_at' => now(),
                'must_change_password' => $requireChangeOnNextLogin,
            ])->saveQuietly();

            $admin->passwordHistories()->create(['password' => $hash]);

            $keep = $admin->passwordHistories()->latest('id')->limit((int) config('admin.password_history', 5))->pluck('id');
            $admin->passwordHistories()->whereNotIn('id', $keep)->delete();
        });

        $self = $actor === null || $actor->is($admin);

        $this->audit->log(
            $self ? 'admin.password.changed' : 'admin.password.reset',
            $self ? 'Admin changed their password' : 'Super-admin reset an admin password',
            causer: $actor ?? $admin,
            subject: $admin,
        );
    }
}
