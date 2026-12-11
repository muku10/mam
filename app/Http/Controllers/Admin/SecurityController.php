<?php

declare(strict_types=1);

namespace App\Http\Controllers\Admin;

use App\Actions\Admin\ChangeAdminPassword;
use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\UpdatePasswordRequest;
use App\Models\Admin;
use App\Services\Auth\AdminSessionManager;
use App\Services\Auth\TwoFactorService;
use App\Services\Security\AuditLogger;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class SecurityController extends Controller
{
    public function __construct(
        private readonly AdminSessionManager $sessions,
        private readonly AuditLogger $audit,
    ) {}

    public function index(Request $request): View
    {
        /** @var Admin $admin */
        $admin = $request->user('admin');

        return view('admin.security.index', [
            'admin' => $admin,
            'sessions' => $this->sessions->forAdmin($admin, $request->session()->getId()),
            'recoveryCodesLeft' => count($admin->two_factor_recovery_codes ?? []),
        ]);
    }

    public function updatePassword(UpdatePasswordRequest $request, ChangeAdminPassword $change): RedirectResponse
    {
        /** @var Admin $admin */
        $admin = $request->user('admin');

        $change($admin, (string) $request->validated('password'));
        $this->sessions->revokeOthers($admin, $request->session()->getId());

        return redirect()->route('admin.security.index')->with('status', 'Password changed. Other sessions were signed out.');
    }

    public function regenerateRecoveryCodes(Request $request, TwoFactorService $twoFactor): RedirectResponse
    {
        /** @var Admin $admin */
        $admin = $request->user('admin');

        $codes = $twoFactor->generateRecoveryCodes();
        $admin->forceFill(['two_factor_recovery_codes' => $codes['hashed']])->saveQuietly();

        $this->audit->log('admin.2fa.recovery_codes_regenerated', 'Recovery codes regenerated', causer: $admin, subject: $admin);

        $request->session()->flash('admin.recovery_codes', $codes['plain']);

        return redirect()->route('admin.two-factor.recovery-codes');
    }

    public function revokeSession(Request $request, string $session): RedirectResponse
    {
        /** @var Admin $admin */
        $admin = $request->user('admin');

        if (hash_equals($request->session()->getId(), $session)) {
            return back()->withErrors(['session' => 'Use "Sign out" to end your current session.']);
        }

        if ($this->sessions->revoke($admin, $session)) {
            $this->audit->log('admin.session.revoked', 'Admin revoked one of their sessions', causer: $admin, subject: $admin);
        }

        return redirect()->route('admin.security.index')->with('status', 'Session signed out.');
    }

    public function revokeOtherSessions(Request $request): RedirectResponse
    {
        /** @var Admin $admin */
        $admin = $request->user('admin');

        $count = $this->sessions->revokeOthers($admin, $request->session()->getId());
        $this->audit->log('admin.session.revoked_others', 'Admin signed out all other sessions', causer: $admin, subject: $admin, properties: ['count' => $count]);

        return redirect()->route('admin.security.index')->with('status', 'All other sessions were signed out.');
    }
}
