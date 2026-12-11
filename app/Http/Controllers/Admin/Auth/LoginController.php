<?php

declare(strict_types=1);

namespace App\Http\Controllers\Admin\Auth;

use App\Actions\Auth\AttemptAdminLogin;
use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\Auth\LoginRequest;
use App\Models\Admin;
use App\Services\Auth\PendingLogin;
use App\Services\Security\AuditLogger;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\ValidationException;

class LoginController extends Controller
{
    public function create(PendingLogin $pending): View
    {
        $pending->clear();

        return view('admin.auth.login');
    }

    public function store(LoginRequest $request, AttemptAdminLogin $attempt, PendingLogin $pending): RedirectResponse
    {
        $admin = $attempt((string) $request->validated('email'), (string) $request->validated('password'));

        if ($admin === null) {
            // One generic message for every failure reason.
            throw ValidationException::withMessages([
                'email' => 'These credentials do not match our records.',
            ]);
        }

        $request->session()->regenerate();
        $pending->start($admin);

        return $admin->hasTwoFactorEnabled()
            ? redirect()->route('admin.two-factor.challenge')
            : redirect()->route('admin.two-factor.setup');
    }

    public function destroy(Request $request, AuditLogger $audit): RedirectResponse
    {
        $admin = $request->user('admin');

        Auth::guard('admin')->logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        if ($admin instanceof Admin) {
            $audit->log('admin.logout', 'Admin signed out', causer: $admin, subject: $admin);
        }

        return redirect()->route('admin.login')->with('status', 'You have been signed out.');
    }
}
