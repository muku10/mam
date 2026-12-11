<?php

declare(strict_types=1);

namespace App\Actions\Auth;

use App\Models\Admin;
use App\Services\Auth\AccountLockout;
use App\Services\Security\AuditLogger;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

/**
 * Verifies an email/password pair. Returns the admin only when the password
 * is correct AND the account is active and unlocked. Always performs one
 * hash verification so response time does not reveal whether the email
 * exists (no user enumeration).
 */
final class AttemptAdminLogin
{
    public function __construct(
        private readonly AccountLockout $lockout,
        private readonly AuditLogger $audit,
    ) {}

    public function __invoke(string $email, string $password): ?Admin
    {
        $email = Str::lower(trim($email));
        $admin = Admin::query()->where('email', $email)->first();

        // Constant work: verify against a dummy hash when the account is unknown.
        $hash = $admin !== null ? $admin->password : $this->dummyHash();
        $passwordValid = Hash::check($password, $hash);

        if ($admin === null) {
            $this->audit->log('admin.login.failed', 'Failed admin sign-in (unknown account)', properties: ['email' => $email, 'reason' => 'unknown_account']);

            return null;
        }

        if (! $admin->is_active || $admin->isLocked()) {
            $this->audit->log('admin.login.failed', 'Failed admin sign-in (account unavailable)', subject: $admin, properties: [
                'reason' => $admin->isLocked() ? 'locked' : 'inactive',
            ]);

            return null;
        }

        if (! $passwordValid) {
            $this->lockout->registerFailure($admin, 'password');
            $this->audit->log('admin.login.failed', 'Failed admin sign-in (wrong password)', subject: $admin, properties: ['reason' => 'password']);

            return null;
        }

        if (Hash::needsRehash($admin->password)) {
            $admin->forceFill(['password' => $password])->saveQuietly();
        }

        return $admin;
    }

    private function dummyHash(): string
    {
        static $hash = null;

        return $hash ??= Hash::make(Str::random(40));
    }
}
