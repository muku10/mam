<?php

declare(strict_types=1);

namespace App\Http\Middleware;

use App\Models\Admin;
use App\Services\Security\AuditLogger;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

/** Signs the admin out after config('admin.idle_timeout') minutes of inactivity. */
class AdminIdleTimeout
{
    public function __construct(private readonly AuditLogger $audit) {}

    public function handle(Request $request, Closure $next): Response
    {
        $guard = Auth::guard('admin');

        if ($guard->check()) {
            $last = (int) $request->session()->get('admin.last_activity', now()->getTimestamp());
            $timeout = (int) config('admin.idle_timeout', 30) * 60;

            if (now()->getTimestamp() - $last > $timeout) {
                $admin = $guard->user();
                $guard->logout();
                $request->session()->invalidate();
                $request->session()->regenerateToken();

                if ($admin instanceof Admin) {
                    $this->audit->log('admin.session.expired', 'Admin session expired after inactivity', causer: $admin, subject: $admin);
                }

                return redirect()->route('admin.login')->with('status', 'Your session expired due to inactivity. Please sign in again.');
            }

            $request->session()->put('admin.last_activity', now()->getTimestamp());
        }

        return $next($request);
    }
}
