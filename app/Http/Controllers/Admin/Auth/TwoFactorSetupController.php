<?php

declare(strict_types=1);

namespace App\Http\Controllers\Admin\Auth;

use App\Actions\Auth\CompleteAdminLogin;
use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\Auth\TwoFactorCodeRequest;
use App\Models\Admin;
use App\Services\Auth\PendingLogin;
use App\Services\Auth\TwoFactorService;
use App\Services\Security\AuditLogger;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;

/**
 * Enrolment (forced on first sign-in, before the admin is authenticated)
 * and re-configuration (from Security settings, after password confirmation).
 */
class TwoFactorSetupController extends Controller
{
    private const SECRET_KEY = 'admin.2fa_setup_secret';

    public function __construct(
        private readonly TwoFactorService $twoFactor,
        private readonly AuditLogger $audit,
    ) {}

    /** Forced enrolment for a pending (password-verified) login. */
    public function create(Request $request, PendingLogin $pending): View|RedirectResponse
    {
        $admin = $pending->admin();

        if ($admin === null) {
            return redirect()->route('admin.login');
        }

        if ($admin->hasTwoFactorEnabled()) {
            return redirect()->route('admin.two-factor.challenge');
        }

        return $this->setupView($request, $admin, route('admin.two-factor.setup.store'), 'POST', enrolment: true);
    }

    public function store(TwoFactorCodeRequest $request, PendingLogin $pending, CompleteAdminLogin $complete): RedirectResponse
    {
        $admin = $pending->admin();

        if ($admin === null || $admin->hasTwoFactorEnabled()) {
            return redirect()->route('admin.login');
        }

        $codes = $this->confirm($request, $admin, (string) $request->validated('code'));
        $complete($admin, $request, 'totp_enrolment');
        $request->session()->flash('admin.recovery_codes', $codes);

        return redirect()->route('admin.two-factor.recovery-codes');
    }

    /** Re-configure 2FA with a new authenticator (authenticated + confirmed). */
    public function edit(Request $request): View
    {
        /** @var Admin $admin */
        $admin = $request->user('admin');

        return $this->setupView($request, $admin, route('admin.security.two-factor.update'), 'PUT', enrolment: false);
    }

    public function update(TwoFactorCodeRequest $request): RedirectResponse
    {
        /** @var Admin $admin */
        $admin = $request->user('admin');

        $codes = $this->confirm($request, $admin, (string) $request->validated('code'));
        $request->session()->flash('admin.recovery_codes', $codes);

        return redirect()->route('admin.two-factor.recovery-codes');
    }

    /** Shows freshly generated recovery codes exactly once. */
    public function recoveryCodes(Request $request): View|RedirectResponse
    {
        $codes = $request->session()->get('admin.recovery_codes');

        if (! is_array($codes) || $codes === []) {
            return redirect()->route('admin.dashboard');
        }

        return view('admin.auth.recovery-codes', ['codes' => $codes]);
    }

    private function setupView(Request $request, Admin $admin, string $action, string $method, bool $enrolment): View
    {
        $secret = $request->session()->get(self::SECRET_KEY);

        if (! is_string($secret) || $secret === '') {
            $secret = $this->twoFactor->generateSecret();
            $request->session()->put(self::SECRET_KEY, $secret);
        }

        return view('admin.auth.two-factor-setup', [
            'qrCode' => $this->twoFactor->qrCodeDataUri($admin->email, $secret),
            'secret' => trim(chunk_split($secret, 4, ' ')),
            'action' => $action,
            'method' => $method,
            'enrolment' => $enrolment,
        ]);
    }

    /**
     * @return list<string> plain recovery codes (shown once)
     */
    private function confirm(Request $request, Admin $admin, string $code): array
    {
        $secret = $request->session()->get(self::SECRET_KEY);

        if (! is_string($secret)) {
            throw ValidationException::withMessages(['code' => 'Your setup session expired. Please reload the page.']);
        }

        $timestep = $this->twoFactor->verifySecret($secret, $code);

        if ($timestep === null) {
            $this->audit->log('admin.2fa.setup_failed', 'Invalid code during two-factor setup', subject: $admin);

            throw ValidationException::withMessages(['code' => 'The code is invalid. Please try again.']);
        }

        $codes = $this->twoFactor->generateRecoveryCodes();

        $admin->forceFill([
            'two_factor_secret' => $secret,
            'two_factor_confirmed_at' => now(),
            'two_factor_last_timestep' => $timestep,
            'two_factor_recovery_codes' => $codes['hashed'],
        ])->saveQuietly();

        $request->session()->forget(self::SECRET_KEY);

        $this->audit->log('admin.2fa.enabled', 'Two-factor authentication configured', causer: $admin, subject: $admin);

        return $codes['plain'];
    }
}
