<?php

use App\Http\Middleware\AdminIdleTimeout;
use App\Http\Middleware\AdminResponseHeaders;
use App\Http\Middleware\ConfigureAdminSession;
use App\Http\Middleware\EnsureAdminAccountIsValid;
use App\Http\Middleware\EnsurePasswordIsChanged;
use App\Http\Middleware\EnsurePasswordRecentlyConfirmed;
use App\Http\Middleware\PreventRequestForgery;
use App\Http\Middleware\SecurityHeaders;
use App\Http\Middleware\TrustProxies;
use Illuminate\Cookie\Middleware\AddQueuedCookiesToResponse;
use Illuminate\Cookie\Middleware\EncryptCookies;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Foundation\Http\Middleware\PreventRequestForgery as FrameworkPreventRequestForgery;
use Illuminate\Http\Middleware\TrustProxies as FrameworkTrustProxies;
use Illuminate\Http\Request;
use Illuminate\Routing\Middleware\SubstituteBindings;
use Illuminate\Session\Middleware\AuthenticateSession;
use Illuminate\Session\Middleware\StartSession;
use Illuminate\Support\Facades\Route;
use Illuminate\View\Middleware\ShareErrorsFromSession;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        commands: __DIR__.'/../routes/console.php',
        // No default /up health route: unused default routes are disabled.
        then: function (): void {
            Route::middleware('admin')
                ->prefix((string) config('admin.path'))
                ->name('admin.')
                ->group(base_path('routes/admin.php'));
        },
    )
    ->withMiddleware(function (Middleware $middleware): void {
        $middleware->replace(FrameworkTrustProxies::class, TrustProxies::class);
        $middleware->prepend(ConfigureAdminSession::class);
        $middleware->append(SecurityHeaders::class);

        $middleware->web(replace: [
            FrameworkPreventRequestForgery::class => PreventRequestForgery::class,
        ]);

        // Admin panel stack: isolated session cookie, CSRF, session
        // authentication (logs out other devices on password change),
        // noindex/no-store headers and a general rate limit.
        $middleware->group('admin', [
            EncryptCookies::class,
            AddQueuedCookiesToResponse::class,
            StartSession::class,
            ShareErrorsFromSession::class,
            PreventRequestForgery::class,
            SubstituteBindings::class,
            AuthenticateSession::class,
            AdminResponseHeaders::class,
            'throttle:admin',
        ]);

        $middleware->alias([
            'admin.idle' => AdminIdleTimeout::class,
            'admin.valid' => EnsureAdminAccountIsValid::class,
            'admin.password.changed' => EnsurePasswordIsChanged::class,
            'admin.confirm' => EnsurePasswordRecentlyConfirmed::class,
        ]);

        $middleware->redirectGuestsTo(fn () => route('admin.login'));
        $middleware->redirectUsersTo(fn () => route('admin.dashboard'));
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        $exceptions->shouldRenderJsonWhen(
            fn (Request $request) => $request->expectsJson(),
        );

        $exceptions->dontFlash(['current_password', 'password', 'password_confirmation', 'code', 'recovery_code']);
    })->create();
