<?php

use App\Models\SiteSection;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Spatie\Activitylog\Models\Activity;

/** Upload a photo into the about_history section and return its path. */
function uploadAboutPhoto(mixed $admin): string
{
    actingAsAdmin($admin)->put(adminUrl('content/about_history'), [
        'is_visible' => '1',
        'content' => ['title' => 'HISTORY', 'paragraphs' => 'Text.', 'image' => 'images/site/about-history.jpg', 'image_alt' => 'Photo'],
        'files' => ['image' => UploadedFile::fake()->image('a.jpg', 120, 80)],
    ])->assertSessionHasNoErrors();

    return SiteSection::where('key', 'about_history')->first()->content['image'];
}

it('shows the media page in the sidebar with uploads, design images and where they are used', function (): void {
    Storage::fake('public');
    $editor = createAdmin('editor');
    $path = uploadAboutPhoto($editor);

    actingAsAdmin($editor)->get(adminUrl('media'))
        ->assertOk()
        ->assertSee('href="'.route('admin.media.index').'"', false)
        ->assertSee('Uploaded photos (1)')
        ->assertSee(basename($path))
        ->assertSee('120 × 80 px')
        ->assertSee('About School › About page – History')
        ->assertSee(route('admin.content.edit', 'about_history'), false)
        ->assertSee('crest.png')
        ->assertSee(route('admin.media.destroy', basename($path)), false);
});

it('lets viewers look but not delete', function (): void {
    Storage::fake('public');
    $path = uploadAboutPhoto(createAdmin('editor'));
    $this->flushSession();
    $viewer = createAdmin('viewer');

    actingAsAdmin($viewer)->get(adminUrl('media'))->assertOk()->assertSee(basename($path))->assertDontSee('data-confirm', false);
    actingAsAdmin($viewer, passwordConfirmed: true)->delete(adminUrl('media/'.basename($path)))->assertForbidden();
    expect(Storage::disk('public')->exists(substr($path, 8)))->toBeTrue();
});

it('deletes a used upload after password confirmation and puts the original photo back', function (): void {
    Storage::fake('public');
    $editor = createAdmin('editor');
    $path = uploadAboutPhoto($editor);

    actingAsAdmin($editor)->delete(adminUrl('media/'.basename($path)))->assertRedirect(route('admin.password.confirm'));
    expect(Storage::disk('public')->exists(substr($path, 8)))->toBeTrue();

    actingAsAdmin($editor, passwordConfirmed: true)->delete(adminUrl('media/'.basename($path)))
        ->assertRedirect(route('admin.media.index'))
        ->assertSessionHas('status', fn (string $s): bool => str_contains($s, 'original photo is back on'));

    expect(Storage::disk('public')->exists(substr($path, 8)))->toBeFalse()
        ->and(SiteSection::where('key', 'about_history')->first()->content['image'])->toBe(config('site.about_history.image'))
        ->and(Activity::where('event', 'media.deleted')->exists())->toBeTrue();

    $this->get('/about')->assertOk()->assertDontSee($path);
});

it('falls back to the first original row photo for list items, then the crest', function (): void {
    Storage::fake('public');
    $editor = createAdmin('editor');
    Storage::disk('public')->put('cms/shared.jpg', UploadedFile::fake()->image('s.jpg', 10, 10)->getContent());
    $items = config('site.gallery.images');
    $items[] = ['src' => 'storage/cms/shared.jpg', 'alt' => 'New'];
    SiteSection::create(['key' => 'gallery', 'content' => ['images' => $items], 'is_visible' => true]);
    SiteSection::create(['key' => 'seo', 'content' => ['og_image' => 'storage/cms/shared.jpg'] + config('site.seo'), 'is_visible' => true]);
    config(['site.seo.og_image' => null]);

    actingAsAdmin($editor, passwordConfirmed: true)->delete(adminUrl('media/shared.jpg'))->assertRedirect(route('admin.media.index'));

    expect(last(SiteSection::where('key', 'gallery')->first()->content['images'])['src'])->toBe($items[0]['src'])
        ->and(SiteSection::where('key', 'seo')->first()->content['og_image'])->toBe('images/site/crest.png');
});

it('refuses missing files and paths outside the uploads folder', function (string $file, int $status): void {
    Storage::fake('public');

    actingAsAdmin(createAdmin('editor'), passwordConfirmed: true)->delete(adminUrl('media/'.$file))->assertStatus($status);
})->with([
    'missing upload' => ['nope.jpg', 404],
    'traversal' => ['..%2F..%2F.env', 404],
    'design photo name' => ['crest.svg', 404],
]);
