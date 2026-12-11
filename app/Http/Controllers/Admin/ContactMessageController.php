<?php

declare(strict_types=1);

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Admin;
use App\Models\ContactMessage;
use App\Services\Security\AuditLogger;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;

/** Inbox for the public Contact Us form. */
class ContactMessageController extends Controller
{
    public function index(Request $request): View
    {
        Gate::authorize('viewAny', ContactMessage::class);

        $search = $request->string('q')->limit(100, '')->trim()->value();

        return view('admin.messages.index', [
            'messages' => ContactMessage::query()->search($search)->latest('id')->paginate(25)->withQueryString(),
            'search' => $search,
        ]);
    }

    public function show(ContactMessage $message): View
    {
        Gate::authorize('view', $message);

        if ($message->read_at === null) {
            $message->forceFill(['read_at' => now()])->save();
        }

        // "Reply" opens the admin's own mail app, addressed to the visitor.
        $reply = 'mailto:'.rawurlencode($message->email).'?subject='.rawurlencode('Re: '.$message->subject);

        return view('admin.messages.show', ['message' => $message, 'replyUrl' => $reply]);
    }

    public function destroy(Request $request, ContactMessage $message, AuditLogger $audit): RedirectResponse
    {
        Gate::authorize('delete', $message);

        /** @var Admin $actor */
        $actor = $request->user('admin');
        $old = ['email' => $message->email, 'subject' => $message->subject];
        $message->delete();

        $audit->log('message.deleted', 'Contact message deleted', causer: $actor, properties: ['old' => $old], logName: 'admin');

        return redirect()->route('admin.messages.index')->with('status', 'Message deleted.');
    }
}
