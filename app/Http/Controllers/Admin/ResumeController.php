<?php

declare(strict_types=1);

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Admin;
use App\Models\Resume;
use App\Services\Security\AuditLogger;
use App\Support\PrivateUpload;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\StreamedResponse;

/** Job applications from the public Resume form. */
class ResumeController extends Controller
{
    public function index(Request $request): View
    {
        Gate::authorize('viewAny', Resume::class);

        $search = $request->string('q')->limit(100, '')->trim()->value();

        return view('admin.resumes.index', [
            'resumes' => Resume::query()->search($search)->latest('id')->paginate(25)->withQueryString(),
            'search' => $search,
        ]);
    }

    public function show(Resume $resume): View
    {
        Gate::authorize('view', $resume);

        if ($resume->read_at === null) {
            $resume->forceFill(['read_at' => now()])->save();
        }

        // "Reply" opens the admin's own mail app, addressed to the applicant.
        $reply = 'mailto:'.rawurlencode($resume->email).'?subject='.rawurlencode('Your application: '.$resume->applied_for);

        return view('admin.resumes.show', ['resume' => $resume, 'replyUrl' => $reply]);
    }

    /** The only way to reach an uploaded file: signed-in admins, as a download. */
    public function download(Resume $resume): StreamedResponse
    {
        Gate::authorize('view', $resume);

        $disk = Storage::disk(PrivateUpload::DISK);
        abort_unless($disk->exists($resume->file_path), 404);

        return $disk->download($resume->file_path, $resume->download_name);
    }

    public function destroy(Request $request, Resume $resume, AuditLogger $audit): RedirectResponse
    {
        Gate::authorize('delete', $resume);

        /** @var Admin $actor */
        $actor = $request->user('admin');
        $old = ['email' => $resume->email, 'applied_for' => $resume->applied_for];
        $resume->delete();

        $audit->log('resume.deleted', 'Resume deleted', causer: $actor, properties: ['old' => $old], logName: 'admin');

        return redirect()->route('admin.resumes.index')->with('status', 'Resume deleted.');
    }
}
