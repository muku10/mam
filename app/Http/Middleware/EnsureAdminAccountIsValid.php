<?php

declare(strict_types=1);

namespace App\Http\Middleware;

use App\Models\Admin;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

/**
 * Defence in depth: an authenticated admin must still be active, unlocked
 * and enrolled in 2FA. Otherwise the session is terminated.
 */
class EnsureAdminAccountIsValid
{
    public function handle(Request $request, Closure $next): Response
    {
        $admin = $request->user('admin');

        if ($admin instanceof Admin && (! $admin->is_active || $admin->isLocked() || ! $admin->hasTwoFactorEnabled())) {
            Auth::guard('admin')->logout();
            $request->session()->invalidate();
            $request->session()->regenerateToken();

            return redirect()->route('admin.login')->with('status', 'Please sign in again.');
        }

        return $next($request);
    }
}
