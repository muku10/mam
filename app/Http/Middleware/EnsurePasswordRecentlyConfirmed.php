<?php

declare(strict_types=1);

namespace App\Http\Middleware;

use App\Support\SafeRedirect;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Requires a fresh password confirmation before sensitive actions. Works for
 * GET pages and for POST/PUT/DELETE handlers (the admin is sent back to the
 * page they came from after confirming).
 */
class EnsurePasswordRecentlyConfirmed
{
    public function handle(Request $request, Closure $next): Response
    {
        $confirmedAt = (int) $request->session()->get('auth.password_confirmed_at', 0);

        if (now()->getTimestamp() - $confirmedAt <= (int) config('auth.password_timeout', 900)) {
            return $next($request);
        }

        $return = $request->isMethod('GET') ? $request->fullUrl() : url()->previous();

        if (SafeRedirect::isSafeAdminUrl($return)) {
            $request->session()->put('url.intended', $return);
        }

        return redirect()->route('admin.password.confirm')
            ->with('status', 'Please confirm your password to continue.');
    }
}
