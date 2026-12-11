<?php

declare(strict_types=1);

namespace App\Services\Auth;

use App\Models\Admin;
use App\Notifications\AdminAccountLocked;
use App\Services\Security\AuditLogger;

final class AccountLockout
{
    public function __construct(private readonly AuditLogger $audit) {}

    /** Record a failed password or 2FA attempt; lock the account at the threshold. */
    public function registerFailure(Admin $admin, string $stage): void
    {
        if ($admin->isLocked()) {
            return;
        }

        $attempts = $admin->failed_login_attempts + 1;
        $admin->forceFill(['failed_login_attempts' => $attempts]);

        if ($attempts >= (int) config('admin.lockout_threshold', 10)) {
            $admin->forceFill(['locked_at' => now()])->save();

            $this->audit->log('admin.locked', 'Admin account locked after repeated failed sign-in attempts', subject: $admin, properties: [
                'attempts' => $attempts,
                'stage' => $stage,
            ]);

            $admin->notify(new AdminAccountLocked(ip: (string) request()->ip(), at: now()->toDayDateTimeString()));

            return;
        }

        $admin->saveQuietly();
    }

    public function reset(Admin $admin): void
    {
        if ($admin->failed_login_attempts !== 0) {
            $admin->forceFill(['failed_login_attempts' => 0])->saveQuietly();
        }
    }
}
