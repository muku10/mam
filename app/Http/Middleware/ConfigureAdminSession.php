<?php

declare(strict_types=1);

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Global middleware (runs before StartSession). Requests to the admin panel
 * get their own session cookie: SameSite=Strict, path-scoped to the admin
 * prefix, HttpOnly, Secure in production, and a 30-minute lifetime. The
 * public site keeps its own Lax cookie and never receives the admin one.
 */
class ConfigureAdminSession
{
    public function handle(Request $request, Closure $next): Response
    {
        $prefix = (string) config('admin.path');

        if ($request->is($prefix, $prefix.'/*')) {
            // Cookie attributes are read from config when StartSession writes the cookie.
            config([
                'session.cookie' => config('admin.session_cookie'),
                'session.same_site' => 'strict',
                'session.path' => '/'.$prefix,
                'session.http_only' => true,
                'session.lifetime' => (int) config('admin.idle_timeout', 30),
                'session.expire_on_close' => true,
            ]);

            // The store reads its cookie name once, when created: rename it in place.
            app('session')->driver()->setName((string) config('admin.session_cookie'));
        }

        return $next($request);
    }
}
