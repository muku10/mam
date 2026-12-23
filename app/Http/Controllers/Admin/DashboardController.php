<?php

declare(strict_types=1);

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Admin;
use App\Models\ContactMessage;
use App\Models\NewsletterSubscriber;
use App\Models\Registration;
use App\Models\Resume;
use Illuminate\Contracts\View\View;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Spatie\Activitylog\Models\Activity;

class DashboardController extends Controller
{
    public function __invoke(Request $request): View
    {
        Gate::authorize('view-dashboard');

        /** @var Admin $admin */
        $admin = $request->user('admin');

        $stats = [];

        if ($admin->can('viewAny', NewsletterSubscriber::class)) {
            $stats[] = ['label' => 'Newsletter subscribers', 'value' => NewsletterSubscriber::query()->count(), 'hint' => 'All time'];
            $stats[] = ['label' => 'New this week', 'value' => NewsletterSubscriber::query()->where('created_at', '>=', now()->subWeek())->count(), 'hint' => 'Last 7 days'];
        }

        if ($admin->can('viewAny', ContactMessage::class)) {
            $stats[] = ['label' => 'Unread messages', 'value' => ContactMessage::query()->whereNull('read_at')->count(), 'hint' => ContactMessage::query()->count().' in total'];
        }

        if ($admin->can('viewAny', Registration::class)) {
            $stats[] = ['label' => 'New registrations', 'value' => Registration::query()->whereNull('read_at')->count(), 'hint' => Registration::query()->count().' in total'];
        }

        if ($admin->can('viewAny', Resume::class)) {
            $stats[] = ['label' => 'New resumes', 'value' => Resume::query()->whereNull('read_at')->count(), 'hint' => Resume::query()->count().' in total'];
        }

        if ($admin->can('viewAny', Admin::class)) {
            $stats[] = ['label' => 'Admin accounts', 'value' => Admin::query()->count(), 'hint' => Admin::query()->whereNotNull('locked_at')->count().' locked'];
        }

        if ($admin->can('viewAny', Activity::class)) {
            $stats[] = ['label' => 'Failed sign-ins', 'value' => Activity::query()->where('event', 'admin.login.failed')->where('created_at', '>=', now()->subDay())->count(), 'hint' => 'Last 24 hours'];
        }

        $recentActivity = Activity::query()
            ->where('causer_type', $admin->getMorphClass())
            ->where('causer_id', $admin->id)
            ->latest('id')
            ->limit(8)
            ->get();

        return view('admin.dashboard', [
            'stats' => $stats,
            'recentActivity' => $recentActivity,
            'recoveryCodesLeft' => count($admin->two_factor_recovery_codes ?? []),
        ]);
    }
}
