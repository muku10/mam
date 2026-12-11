<?php

declare(strict_types=1);

namespace App\Http\Controllers\Admin\Auth;

use App\Actions\Auth\CompleteAdminLogin;
use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\Auth\TwoFactorChallengeRequest;
use App\Services\Auth\AccountLockout;
use App\Services\Auth\PendingLogin;
use App\Services\Auth\TwoFactorService;
use App\Services\Security\AuditLogger;
use App\Support\SafeRedirect;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Validation\ValidationException;

class TwoFactorChallengeController extends Controller
{
    public function create(PendingLogin $pending): View|RedirectResponse
    {
        $admin = $pending->admin();

        if ($admin === null || ! $admin->hasTwoFactorEnabled()) {
            return redirect()->route('admin.login');
        }

        return view('admin.auth.two-factor-challenge');
    }

    public function store(
        TwoFactorChallengeRequest $request,
        PendingLogin $pending,
        TwoFactorService $twoFactor,
        AccountLockout $lockout,
        CompleteAdminLogin $complete,
        AuditLogger $audit,
    ): RedirectResponse {
        $admin = $pending->admin();

        if ($admin === null || ! $admin->hasTwoFactorEnabled()) {
            return redirect()->route('admin.login')->with('status', 'Your sign-in attempt expired. Please start again.');
        }

        $code = $request->validated('code');
        $recovery = $request->validated('recovery_code');

        if (is_string($recovery) && $recovery !== '') {
            $valid = $twoFactor->useRecoveryCode($admin, $recovery);
            $method = 'recovery_code';
        } else {
            $valid = is_string($code) && $twoFactor->verify($admin, $code);
            $method = 'totp';
        }

        if (! $valid) {
            $lockout->registerFailure($admin, '2fa');
            $audit->log('admin.2fa.failed', 'Failed two-factor verification', subject: $admin, properties: ['method' => $method]);

            if ($admin->fresh()?->isLocked()) {
                $pending->clear();

                return redirect()->route('admin.login')->withErrors(['email' => 'These credentials do not match our records.']);
            }

            throw ValidationException::withMessages(['code' => 'The code is invalid. Please try again.']);
        }

        $complete($admin, $request, $method);

        if ($method === 'recovery_code') {
            $audit->log('admin.2fa.recovery_code_used', 'Recovery code used to sign in', causer: $admin, subject: $admin, properties: [
                'remaining' => count($admin->two_factor_recovery_codes ?? []),
            ]);
        }

        return SafeRedirect::intended($request, 'admin.dashboard');
    }
}
