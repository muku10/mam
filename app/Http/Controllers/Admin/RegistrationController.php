<?php

declare(strict_types=1);

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Admin;
use App\Models\Registration;
use App\Services\Security\AuditLogger;
use App\Support\PrivateUpload;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\StreamedResponse;

/** Admission requests from the public Online Registration form. */
class RegistrationController extends Controller
{
    public function index(Request $request): View
    {
        Gate::authorize('viewAny', Registration::class);

        $search = $request->string('q')->limit(100, '')->trim()->value();

        return view('admin.registrations.index', [
            'registrations' => Registration::query()->search($search)->latest('id')->paginate(25)->withQueryString(),
            'search' => $search,
        ]);
    }

    public function show(Registration $registration): View
    {
        Gate::authorize('view', $registration);

        if ($registration->read_at === null) {
            $registration->forceFill(['read_at' => now()])->save();
        }

        return view('admin.registrations.show', ['registration' => $registration]);
    }

    /**
     * The only way to reach an uploaded file: authorised admins, as a download.
     *
     * @param  'photo'|'dmc'  $file  limited by the route
     */
    public function download(Registration $registration, string $file): StreamedResponse
    {
        Gate::authorize('view', $registration);

        $disk = Storage::disk(PrivateUpload::DISK);
        $path = $registration->filePath($file);
        abort_if($path === null || ! $disk->exists($path), 404);

        return $disk->download($path, $registration->downloadName($file));
    }

    public function destroy(Request $request, Registration $registration, AuditLogger $audit): RedirectResponse
    {
        Gate::authorize('delete', $registration);

        /** @var Admin $actor */
        $actor = $request->user('admin');
        $old = ['reference' => $registration->reference, 'class' => $registration->class];
        $registration->delete();

        $audit->log('registration.deleted', 'Registration deleted', causer: $actor, properties: ['old' => $old], logName: 'admin');

        return redirect()->route('admin.registrations.index')->with('status', 'Registration deleted.');
    }
}
