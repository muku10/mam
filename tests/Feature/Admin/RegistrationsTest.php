<?php

use App\Models\Registration;
use Illuminate\Support\Facades\Storage;
use Spatie\Activitylog\Models\Activity;

beforeEach(fn () => Storage::fake('local'));

function storedRegistration(array $attributes = []): Registration
{
    $registration = Registration::factory()->withFiles()->create($attributes);
    Storage::disk('local')->put($registration->photo_path, 'photo');
    Storage::disk('local')->put($registration->dmc_path, 'dmc');

    return $registration;
}

it('lists registrations with a new badge in the sidebar and a dashboard count', function (): void {
    storedRegistration(['full_name' => 'Gurleen Kaur']);
    storedRegistration(['full_name' => 'Ritesh Singh'])->forceFill(['read_at' => now()])->save();
    $editor = createAdmin('editor');

    actingAsAdmin($editor)->get(adminUrl('registrations'))
        ->assertOk()
        ->assertSee('1<span class="sr-only"> unread</span>', false)
        ->assertSee('Gurleen Kaur')
        ->assertSee('Ritesh Singh');

    actingAsAdmin($editor)->get(adminUrl('dashboard'))->assertSee('New registrations');
});

it('searches by student, father or mobile', function (string $term): void {
    storedRegistration(['full_name' => 'Gurleen Kaur', 'father_name' => 'Baldev Singh', 'father_mobile' => '9000000001']);
    storedRegistration(['full_name' => 'Ritesh Sharma', 'father_name' => 'Anil Sharma', 'father_mobile' => '9000000002']);

    actingAsAdmin(createAdmin('editor'))->get(adminUrl('registrations?q='.$term))
        ->assertSee('Gurleen Kaur')->assertDontSee('Ritesh Sharma');
})->with(['Gurleen', 'Baldev', '9000000001']);

it('shows all details escaped and marks the registration read', function (): void {
    $registration = storedRegistration(['aadhaar_number' => '123456789012', 'medical_history' => '<script>alert(1)</script>']);

    actingAsAdmin(createAdmin('editor'))->get(adminUrl("registrations/{$registration->id}"))
        ->assertOk()
        ->assertSee('1234 5678 9012')
        ->assertSee('&lt;script&gt;alert(1)&lt;/script&gt;', false)
        ->assertDontSee('<script>alert(1)</script>', false)
        ->assertSee(route('admin.registrations.download', [$registration, 'dmc']), false);

    expect($registration->fresh()->read_at)->not->toBeNull();
});

it('downloads each file with a safe name', function (string $file, string $extension): void {
    $registration = storedRegistration(['full_name' => 'Gurleen Kaur']);

    $response = actingAsAdmin(createAdmin('editor'))->get(adminUrl("registrations/{$registration->id}/{$file}"))
        ->assertOk()
        ->assertDownload("registration-{$registration->reference}-gurleen-kaur-{$file}.{$extension}");

    expect($response->streamedContent())->toBe($file);
})->with([['photo', 'jpg'], ['dmc', 'pdf']]);

it('returns 404 for a file that was not uploaded', function (): void {
    $registration = Registration::factory()->create();

    actingAsAdmin(createAdmin('editor'))->get(adminUrl("registrations/{$registration->id}/photo"))->assertNotFound();
});

it('deletes the registration and its files after confirming the password, and audits it', function (): void {
    $registration = storedRegistration();
    $editor = createAdmin('editor');

    actingAsAdmin($editor)->delete(adminUrl("registrations/{$registration->id}"))->assertRedirect(route('admin.password.confirm'));
    expect(Registration::count())->toBe(1);

    actingAsAdmin($editor, passwordConfirmed: true)->delete(adminUrl("registrations/{$registration->id}"))
        ->assertRedirect(route('admin.registrations.index'));

    expect(Registration::count())->toBe(0)
        ->and(Storage::disk('local')->allFiles())->toBe([])
        ->and(Activity::where('event', 'registration.deleted')->exists())->toBeTrue();
});

it('hides registrations from viewers', function (): void {
    $registration = storedRegistration();
    $viewer = createAdmin('viewer');

    foreach (['registrations', "registrations/{$registration->id}", "registrations/{$registration->id}/dmc"] as $path) {
        actingAsAdmin($viewer)->get(adminUrl($path))->assertForbidden();
    }
    actingAsAdmin($viewer, passwordConfirmed: true)->delete(adminUrl("registrations/{$registration->id}"))->assertForbidden();
    actingAsAdmin($viewer)->get(adminUrl('dashboard'))->assertDontSee('registrations');

    expect(Registration::count())->toBe(1);
});

it('keeps registrations and files behind the admin login', function (string $path): void {
    $registration = storedRegistration();

    $this->get(adminUrl(str_replace('{id}', (string) $registration->id, $path)))->assertRedirect(route('admin.login'));
})->with(['registrations', 'registrations/{id}', 'registrations/{id}/photo']);
