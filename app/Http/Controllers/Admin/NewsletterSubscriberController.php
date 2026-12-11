<?php

declare(strict_types=1);

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Admin;
use App\Models\NewsletterSubscriber;
use App\Services\Security\AuditLogger;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;

class NewsletterSubscriberController extends Controller
{
    public function index(Request $request): View
    {
        Gate::authorize('viewAny', NewsletterSubscriber::class);

        $search = $request->string('q')->limit(100, '')->trim()->value();

        return view('admin.subscribers.index', [
            'subscribers' => NewsletterSubscriber::query()->search($search)->latest('id')->paginate(25)->withQueryString(),
            'search' => $search,
        ]);
    }

    public function destroy(Request $request, NewsletterSubscriber $subscriber, AuditLogger $audit): RedirectResponse
    {
        Gate::authorize('delete', $subscriber);

        /** @var Admin $actor */
        $actor = $request->user('admin');
        $email = $subscriber->email;
        $subscriber->delete();

        $audit->log('subscriber.deleted', 'Newsletter subscriber deleted', causer: $actor, properties: ['old' => ['email' => $email]], logName: 'admin');

        return redirect()->route('admin.subscribers.index')->with('status', 'Subscriber removed.');
    }
}
