<?php

declare(strict_types=1);

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use Illuminate\Contracts\View\View;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Spatie\Activitylog\Models\Activity;

/** Read-only view of the activity log (super-admins only). */
class AuditLogController extends Controller
{
    public function index(Request $request): View
    {
        Gate::authorize('viewAny', Activity::class);

        $log = $request->string('log')->value();
        $event = $request->string('event')->limit(100, '')->value();

        $activities = Activity::query()
            ->with('causer')
            ->when(in_array($log, ['security', 'admin'], true), fn ($q) => $q->where('log_name', $log))
            ->when($event !== '', fn ($q) => $q->where('event', 'like', addcslashes($event, '%_\\').'%'))
            ->latest('id')
            ->paginate(50)
            ->withQueryString();

        return view('admin.audit-log.index', [
            'activities' => $activities,
            'log' => $log,
            'event' => $event,
        ]);
    }

    public function show(Activity $activity): View
    {
        Gate::authorize('view', $activity);

        $activity->load(['causer', 'subject']);

        return view('admin.audit-log.show', ['activity' => $activity]);
    }
}
