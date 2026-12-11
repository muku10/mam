<?php

declare(strict_types=1);

namespace App\Actions\Admin;

use App\Models\Admin;
use App\Services\Auth\AdminSessionManager;
use App\Services\Security\AuditLogger;
use App\Support\PasswordGenerator;

/**
 * Super-admin recovery operations for another admin account.
 */
final class ResetAdminSecurity
{
    public function __construct(
        private readonly ChangeAdminPassword $changePassword,
        private readonly AdminSessionManager $sessions,
        private readonly AuditLogger $audit,
    ) {}

    /** @return string the one-time temporary password */
    public function resetPassword(Admin $admin, Admin $actor): string
    {
        $password = PasswordGenerator::generate();
        ($this->changePassword)($admin, $password, $actor, requireChangeOnNextLogin: true);
        $this->sessions->revokeOthers($admin);

        return $password;
    }

    /** Clears 2FA; the admin must enrol again at next sign-in. */
    public function resetTwoFactor(Admin $admin, Admin $actor): void
    {
        $admin->forceFill([
            'two_factor_secret' => null,
            'two_factor_recovery_codes' => null,
            'two_factor_confirmed_at' => null,
            'two_factor_last_timestep' => null,
        ])->saveQuietly();

        $this->sessions->revokeOthers($admin);
        $this->audit->log('admin.2fa.reset', 'Super-admin reset an admin\'s two-factor authentication', causer: $actor, subject: $admin);
    }

    public function unlock(Admin $admin, Admin $actor): void
    {
        $admin->forceFill(['locked_at' => null, 'failed_login_attempts' => 0])->saveQuietly();
        $this->audit->log('admin.unlocked', 'Admin account unlocked', causer: $actor, subject: $admin);
    }
}
