<?php

use App\Models\Resume;
use Illuminate\Support\Facades\Storage;
use Spatie\Activitylog\Models\Activity;

beforeEach(fn () => Storage::fake('local'));

function storedResume(array $attributes = []): Resume
{
    $resume = Resume::factory()->create($attributes);
    Storage::disk('local')->put($resume->file_path, '%PDF-1.4 test');

    return $resume;
}

it('lists resumes with a new badge in the sidebar and a dashboard count', function (): void {
    storedResume(['full_name' => 'Gurleen Kaur']);
    storedResume(['full_name' => 'Ritesh Singh'])->forceFill(['read_at' => now()])->save();
    $editor = createAdmin('editor');

    actingAsAdmin($editor)->get(adminUrl('resumes'))
        ->assertOk()
        ->assertSee('1<span class="sr-only"> unread</span>', false)
        ->assertSee('Gurleen Kaur')
        ->assertSee('Ritesh Singh');

    actingAsAdmin($editor)->get(adminUrl('dashboard'))->assertSee('New resumes');
});

it('searches by name, position or subject', function (string $term): void {
    storedResume(['full_name' => 'Gurleen Kaur', 'applied_for' => 'Librarian', 'teaching_subject' => 'Other']);
    storedResume(['full_name' => 'Ritesh Singh']);

    actingAsAdmin(createAdmin('viewer'))->get(adminUrl('resumes?q='.$term))
        ->assertSee('Gurleen Kaur')->assertDontSee('Ritesh Singh');
})->with(['Gurleen', 'Librarian', 'Other']);

it('shows a resume escaped and marks it read', function (): void {
    $resume = storedResume(['remarks' => '<script>alert(1)</script>']);

    actingAsAdmin(createAdmin('viewer'))->get(adminUrl("resumes/{$resume->id}"))
        ->assertOk()
        ->assertSee('&lt;script&gt;alert(1)&lt;/script&gt;', false)
        ->assertDontSee('<script>alert(1)</script>', false)
        ->assertSee(route('admin.resumes.download', $resume), false)
        ->assertDontSee('Delete this resume');

    expect($resume->fresh()->read_at)->not->toBeNull();
});

it('serves the file only as a download with a safe name', function (): void {
    $resume = storedResume(['full_name' => 'Gurleen Kaur']);

    actingAsAdmin(createAdmin('viewer'))->get(adminUrl("resumes/{$resume->id}/file"))
        ->assertOk()
        ->assertDownload('resume-'.str_pad((string) $resume->id, 5, '0', STR_PAD_LEFT).'-gurleen-kaur.pdf');
});

it('returns 404 when the file is missing', function (): void {
    $resume = Resume::factory()->create();

    actingAsAdmin(createAdmin('viewer'))->get(adminUrl("resumes/{$resume->id}/file"))->assertNotFound();
});

it('deletes the resume and its file after confirming the password, and audits it', function (): void {
    $resume = storedResume();
    $editor = createAdmin('editor');

    actingAsAdmin($editor)->delete(adminUrl("resumes/{$resume->id}"))->assertRedirect(route('admin.password.confirm'));
    Storage::disk('local')->assertExists($resume->file_path);

    actingAsAdmin($editor, passwordConfirmed: true)->delete(adminUrl("resumes/{$resume->id}"))
        ->assertRedirect(route('admin.resumes.index'));

    expect(Resume::count())->toBe(0)
        ->and(Activity::where('event', 'resume.deleted')->exists())->toBeTrue();
    Storage::disk('local')->assertMissing($resume->file_path);
});

it('forbids a viewer from deleting resumes', function (): void {
    $resume = storedResume();

    actingAsAdmin(createAdmin('viewer'), passwordConfirmed: true)->delete(adminUrl("resumes/{$resume->id}"))->assertForbidden();

    expect(Resume::count())->toBe(1);
});

it('forbids admins without the permission', function (string $path): void {
    $resume = storedResume();
    $admin = createAdmin('viewer');
    $admin->roles()->first()->revokePermissionTo('resumes.view');

    actingAsAdmin($admin)->get(adminUrl(str_replace('{id}', (string) $resume->id, $path)))->assertForbidden();
})->with(['resumes', 'resumes/{id}', 'resumes/{id}/file']);

it('keeps resumes and files behind the admin login', function (string $path): void {
    $resume = storedResume();

    $this->get(adminUrl(str_replace('{id}', (string) $resume->id, $path)))->assertRedirect(route('admin.login'));
})->with(['resumes', 'resumes/{id}', 'resumes/{id}/file']);
