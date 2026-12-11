<?php

declare(strict_types=1);

namespace App\Actions\Auth;

use App\Models\Admin;
use App\Services\Auth\AccountLockout;
use App\Services\Auth\DeviceRecognizer;
use App\Services\Auth\PendingLogin;
use App\Services\Security\AuditLogger;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

/**
 * Finalises a login after BOTH factors have been verified.
 */
final class CompleteAdminLogin
{
    public function __construct(
        private readonly PendingLogin $pending,
        private readonly AccountLockout $lockout,
        private readonly DeviceRecognizer $devices,
        private readonly AuditLogger $audit,
    ) {}

    public function __invoke(Admin $admin, Request $request, string $method): void
    {
        $this->pending->clear();

        Auth::guard('admin')->login($admin);
        $request->session()->regenerate();
        $request->session()->put('admin.last_activity', now()->getTimestamp());

        $this->lockout->reset($admin);

        $admin->forceFill([
            'last_login_at' => now(),
            'last_login_ip' => $request->ip(),
        ])->saveQuietly();

        $newDevice = $this->devices->handle($admin, $request);

        $this->audit->log('admin.login.succeeded', 'Admin signed in', causer: $admin, subject: $admin, properties: [
            'second_factor' => $method,
            'new_device' => $newDevice,
        ]);
    }
}
