<?php

declare(strict_types=1);

namespace App\Http\Middleware;

use App\Models\Admin;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/** Forces admins with a temporary password to choose a new one first. */
class EnsurePasswordIsChanged
{
    public function handle(Request $request, Closure $next): Response
    {
        $admin = $request->user('admin');

        if ($admin instanceof Admin && $admin->must_change_password) {
            return redirect()->route('admin.password.force');
        }

        return $next($request);
    }
}
