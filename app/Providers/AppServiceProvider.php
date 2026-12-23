<?php

declare(strict_types=1);

namespace App\Providers;

use App\Models\Admin;
use App\Models\SiteSection;
use App\Policies\ActivityPolicy;
use App\Policies\SiteSectionPolicy;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\Request;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Facades\URL;
use Illuminate\Support\ServiceProvider;
use Illuminate\Support\Str;
use Illuminate\Validation\Rules\Password;
use Spatie\Activitylog\Actions\LogActivityAction;
use Spatie\Activitylog\Contracts\Activity as ActivityContract;
use Spatie\Activitylog\Models\Activity;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        // Laravel merges its default "web" guard, "users" provider and
        // password broker into config/auth.php. Remove them so the admin
        // guard is the only guard that exists.
        config([
            'auth.guards' => Arr::only((array) config('auth.guards'), ['admin']),
            'auth.providers' => Arr::only((array) config('auth.providers'), ['admins']),
            'auth.passwords' => [],
        ]);
    }

    public function boot(): void
    {
        Model::shouldBeStrict(! $this->app->isProduction());

        // Force HTTPS and a fixed root URL in production (no Host-header-based URLs).
        if ($this->app->isProduction()) {
            URL::forceHttps();
            URL::forceRootUrl((string) config('app.url'));
        }

        $this->configurePasswords();
        $this->configureRateLimiting();
        $this->configureAuthorization();
        $this->configureAuditLog();
    }

    private function configurePasswords(): void
    {
        Password::defaults(fn () => Password::min(12)
            ->max(128)
            ->mixedCase()
            ->numbers()
            ->symbols()
            ->uncompromised());
    }

    private function configureRateLimiting(): void
    {
        $tooMany = fn (Request $request, array $headers) => response()->view('errors.429', [], 429, $headers);

        // 5 attempts per minute per email + IP.
        RateLimiter::for('admin-login', fn (Request $request) => Limit::perMinute(5)
            ->by(Str::lower((string) $request->input('email')).'|'.$request->ip())
            ->response($tooMany));

        // 5 second-factor / re-authentication attempts per minute per account + IP.
        RateLimiter::for('admin-2fa', function (Request $request) use ($tooMany) {
            $pending = $request->session()->get('admin.pending_login');
            $account = is_array($pending) && isset($pending['id'])
                ? 'pending:'.$pending['id']
                : ($request->user('admin')?->getAuthIdentifier() !== null
                    ? 'admin:'.$request->user('admin')->getAuthIdentifier()
                    : 'session:'.$request->session()->getId());

            return Limit::perMinute(5)->by($account.'|'.$request->ip())->response($tooMany);
        });

        // Public newsletter form: 5 per hour per IP.
        RateLimiter::for('newsletter', fn (Request $request) => Limit::perHour(5)
            ->by((string) $request->ip())
            ->response($tooMany));

        // Public Contact Us form: 5 per hour per IP (50 on a local dev machine, for testing).
        RateLimiter::for('contact', fn (Request $request) => Limit::perHour($this->app->isLocal() ? 50 : 5)
            ->by((string) $request->ip())
            ->response($tooMany));

        // Public Resume form: 5 per hour per IP (50 on a local dev machine, for testing).
        RateLimiter::for('resume', fn (Request $request) => Limit::perHour($this->app->isLocal() ? 50 : 5)
            ->by((string) $request->ip())
            ->response($tooMany));

        // Public Online Registration form: 5 per hour per IP (50 on a local dev machine, for testing).
        RateLimiter::for('registration', fn (Request $request) => Limit::perHour($this->app->isLocal() ? 50 : 5)
            ->by((string) $request->ip())
            ->response($tooMany));

        // Public pages: 60 per minute per IP.
        RateLimiter::for('public', fn (Request $request) => Limit::perMinute(60)
            ->by((string) $request->ip()));

        // Admin panel in general: 120 per minute per admin (or IP when signed out).
        RateLimiter::for('admin', fn (Request $request) => Limit::perMinute(120)
            ->by($request->user('admin')?->getAuthIdentifier() !== null
                ? 'admin:'.$request->user('admin')->getAuthIdentifier()
                : 'ip:'.$request->ip()));
    }

    private function configureAuthorization(): void
    {
        Gate::policy(Activity::class, ActivityPolicy::class);
        Gate::policy(SiteSection::class, SiteSectionPolicy::class);

        Gate::define('view-dashboard', fn (Admin $admin): bool => $admin->hasPermissionTo('dashboard.view'));
    }

    private function configureAuditLog(): void
    {
        // Attach who/where context (IP, user agent) to every activity row.
        LogActivityAction::beforeLogging(function (ActivityContract $activity): void {
            if ($this->app->runningInConsole() && ! $this->app->runningUnitTests()) {
                return;
            }

            /** @var Activity $activity */
            $properties = collect($activity->properties ?? []);

            $activity->properties = $properties->merge([
                'ip' => request()->ip(),
                'user_agent' => Str::limit((string) request()->userAgent(), 255, ''),
            ]);
        });
    }
}
