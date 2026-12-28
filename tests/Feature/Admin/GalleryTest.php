<?php

use App\Models\GalleryCategory;
use App\Models\GalleryPhoto;
use App\Services\Cms\GalleryImageStore;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Spatie\Activitylog\Models\Activity;

beforeEach(fn () => Storage::fake('public'));

/** One category as the Gallery screen sends it. */
function galleryRow(?int $id, string $name, array $photoIds = [], array $details = []): array
{
    return ['id' => $id, 'name' => $name, 'photos' => array_map(fn (int $photo): array => $details + ['id' => $photo, 'title' => '', 'alt' => '', 'is_visible' => true], $photoIds)];
}

function gallerySavePayload(array $categories, array $removedCategories = [], array $removedPhotos = []): array
{
    return ['categories' => $categories, 'removed_categories' => $removedCategories, 'removed_photos' => $removedPhotos];
}

/** @return array<string, list<int>> category name => photo ids, both in saved order */
function savedGallery(): array
{
    return GalleryCategory::query()->ordered()->with('photos')->get()->mapWithKeys(fn ($c) => [$c->name => $c->photos->pluck('id')->all()])->all();
}

it('stores an upload as a large photo and a thumbnail, outside any category', function (): void {
    actingAsAdmin(createAdmin('editor'))
        ->postJson(adminUrl('gallery/photos'), ['photo' => UploadedFile::fake()->image('IMG 1.jpg', 1200, 800)])
        ->assertCreated()
        ->assertJsonStructure(['id', 'thumb', 'url']);

    $photo = GalleryPhoto::sole();
    expect($photo->only('gallery_category_id', 'width', 'height', 'shape'))->toBe(['gallery_category_id' => null, 'width' => 1200, 'height' => 800, 'shape' => 'standard'])
        ->and($photo->path)->toMatch('#^storage/gallery/[0-9a-f-]{36}\.webp$#')
        ->and(getimagesizefromstring(Storage::disk('public')->get(substr($photo->thumb_path, 8)))[0])->toBe(900);
    Storage::disk('public')->assertExists(substr($photo->path, 8));
});

it('rejects files that are not photos or are too large', function (UploadedFile $file): void {
    actingAsAdmin(createAdmin('editor'))->postJson(adminUrl('gallery/photos'), ['photo' => $file])->assertJsonValidationErrors('photo');

    expect(GalleryPhoto::count())->toBe(0)->and(Storage::disk('public')->allFiles())->toBe([]);
})->with([
    'script named .jpg' => fn () => UploadedFile::fake()->createWithContent('x.jpg', '<?php echo 1;'),
    'pdf' => fn () => UploadedFile::fake()->create('a.pdf', 5, 'application/pdf'),
    'too large' => fn () => UploadedFile::fake()->image('a.jpg')->size(8193),
]);

it('applies the server upload limit when it is lower than the site limit', function (): void {
    config(['cms.uploads.max_kilobytes' => 100]);
    expect(GalleryImageStore::maxKilobytes())->toBe(100);

    actingAsAdmin(createAdmin('editor'))->postJson(adminUrl('gallery/photos'), ['photo' => UploadedFile::fake()->image('a.jpg')->size(101)])
        ->assertJsonValidationErrors(['photo' => 'over the 100 KB limit']);

    config(['cms.uploads.max_kilobytes' => PHP_INT_MAX]);
    expect(GalleryImageStore::maxKilobytes())->toBe(intdiv((int) UploadedFile::getMaxFilesize(), 1024));
});

it('copies an existing photo, so deleting the copy leaves the original', function (string $source): void {
    $editor = createAdmin('editor');
    Storage::disk('public')->put('cms/page.jpg', UploadedFile::fake()->image('p.jpg', 40, 30)->getContent());
    Storage::disk('public')->put('gallery/other.jpg', UploadedFile::fake()->image('o.jpg', 40, 30)->getContent());
    GalleryPhoto::factory()->create(['path' => 'storage/gallery/other.jpg', 'title' => 'Relay race']);

    actingAsAdmin($editor)->postJson(adminUrl('gallery/photos'), ['existing' => $source])
        ->assertCreated()
        ->assertJsonPath('title', $source === 'storage/gallery/other.jpg' ? 'Relay race' : '');

    $copy = GalleryPhoto::latest('id')->first();
    expect($copy->path)->not->toBe($source)->toStartWith('storage/gallery/')->and($copy->gallery_category_id)->toBeNull();
    Storage::disk('public')->assertExists([substr($copy->path, 8), substr($copy->thumb_path, 8)]);

    $copy->delete();
    Storage::disk('public')->assertMissing(substr($copy->path, 8))->assertExists(['cms/page.jpg', 'gallery/other.jpg']);
    expect(is_file(public_path('images/site/gallery-1.jpg')))->toBeTrue();
})->with(['images/site/gallery-1.jpg', 'storage/cms/page.jpg', 'storage/gallery/other.jpg']);

it('refuses paths that are not photos on the site', function (string $path): void {
    actingAsAdmin(createAdmin('editor'))->postJson(adminUrl('gallery/photos'), ['existing' => $path])->assertJsonValidationErrors('existing');

    expect(GalleryPhoto::count())->toBe(0);
})->with(['../.env', 'images/site/../../../.env', 'images/site/icon-mail.svg', 'storage/gallery/unknown.jpg', 'https://example.com/a.jpg']);

it('saves new and existing categories with their photos in the given order', function (): void {
    [$a, $b, $c] = GalleryPhoto::factory()->count(3)->unsaved()->create()->pluck('id')->all();
    $sports = GalleryCategory::factory()->create(['name' => 'Sports', 'position' => 1]);

    actingAsAdmin(createAdmin('editor'))->putJson(adminUrl('gallery'), gallerySavePayload([
        galleryRow(null, 'Annual Day', [$c, $a], ['title' => 'On stage', 'description' => 'The final dance.', 'is_visible' => false]),
        galleryRow($sports->id, 'Sports & Games', [$b]),
    ]))->assertOk();

    expect(savedGallery())->toBe(['Annual Day' => [$c, $a], 'Sports & Games' => [$b]])
        ->and($sports->fresh()->slug)->toBe('sports')
        ->and(GalleryPhoto::find($c)->only('title', 'description', 'alt', 'is_visible'))->toBe(['title' => 'On stage', 'description' => 'The final dance.', 'alt' => null, 'is_visible' => false])
        ->and(Activity::where('event', 'gallery.saved')->exists())->toBeTrue();
});

it('deletes removed photos and categories with their files, but keeps a photo moved elsewhere', function (): void {
    $editor = createAdmin('editor');
    $old = GalleryCategory::factory()->create(['name' => 'Old']);
    $new = GalleryCategory::factory()->create(['name' => 'New']);
    foreach (range(1, 3) as $n) {
        actingAsAdmin($editor)->postJson(adminUrl('gallery/photos'), ['photo' => UploadedFile::fake()->image("$n.jpg")])->assertCreated();
    }
    [$moved, $inOld, $removed] = GalleryPhoto::orderBy('id')->get()->all();
    GalleryPhoto::query()->update(['gallery_category_id' => $old->id]);
    $removed->update(['gallery_category_id' => $new->id]);

    actingAsAdmin($editor)->putJson(adminUrl('gallery'), gallerySavePayload([galleryRow($new->id, 'New', [$moved->id])], [$old->id], [$removed->id]))->assertOk();

    expect(savedGallery())->toBe(['New' => [$moved->id]])
        ->and(GalleryPhoto::count())->toBe(1)
        ->and(Storage::disk('public')->allFiles())->toHaveCount(2);
    Storage::disk('public')->assertExists(substr($moved->path, 8));
});

it('never deletes what is only missing from the form', function (): void {
    $photo = GalleryPhoto::factory()->create();
    $pending = GalleryPhoto::factory()->unsaved()->create();

    actingAsAdmin(createAdmin('editor'))->putJson(adminUrl('gallery'), gallerySavePayload([]))->assertOk();

    expect($photo->fresh())->not->toBeNull()->and($pending->fresh())->not->toBeNull();
});

it('clears uploads left unsaved for a day', function (): void {
    $this->travel(-25)->hours();
    $abandoned = GalleryPhoto::factory()->unsaved()->create();
    $this->travelBack();

    actingAsAdmin(createAdmin('editor'))->putJson(adminUrl('gallery'), gallerySavePayload([]))->assertOk();

    expect($abandoned->fresh())->toBeNull();
});

it('needs a different name for every category', function (array $names, string $error): void {
    actingAsAdmin(createAdmin('editor'))
        ->putJson(adminUrl('gallery'), gallerySavePayload(array_map(fn (string $name): array => galleryRow(null, $name), $names)))
        ->assertJsonValidationErrors($error);

    expect(GalleryCategory::count())->toBe(0);
})->with([
    'empty' => [['Sports', ''], 'categories.1.name'],
    'repeated' => [['Sports', 'sports'], 'categories.1.name'],
]);

it('gives similar names their own link', function (): void {
    actingAsAdmin(createAdmin('editor'))->putJson(adminUrl('gallery'), gallerySavePayload([galleryRow(null, 'Annual Day'), galleryRow(null, 'Annual Day!')]))->assertOk();

    expect(GalleryCategory::orderBy('id')->pluck('slug')->all())->toBe(['annual-day', 'annual-day-2']);
});

it('keeps gallery photos when unused page images are pruned', function (): void {
    actingAsAdmin(createAdmin('editor'))->postJson(adminUrl('gallery/photos'), ['photo' => UploadedFile::fake()->image('a.jpg')])->assertCreated();

    $this->artisan('cms:prune-uploads')->assertSuccessful();

    Storage::disk('public')->assertExists(substr(GalleryPhoto::sole()->path, 8));
});

it('shows the editor to editors and a read-only list to viewers', function (): void {
    $photo = GalleryPhoto::factory()->create(['title' => 'Relay race']);

    actingAsAdmin(createAdmin('editor'))->get(adminUrl('gallery'))->assertOk()
        ->assertSee('data-gallery-editor', false)->assertSee('data-path="images/site/gallery-1.jpg"', false)->assertSee('data-id="'.$photo->id.'"', false)->assertSee('Relay race');
    $this->flushSession();
    actingAsAdmin(createAdmin('viewer'))->get(adminUrl('gallery'))->assertOk()
        ->assertSee('Relay race')->assertDontSee('data-gallery-editor', false)->assertDontSee('data-item-remove', false);
});

it('stops viewers from changing the gallery', function (): void {
    $viewer = createAdmin('viewer');

    actingAsAdmin($viewer)->postJson(adminUrl('gallery/photos'), ['photo' => UploadedFile::fake()->image('a.jpg')])->assertForbidden();
    actingAsAdmin($viewer)->putJson(adminUrl('gallery'), gallerySavePayload([galleryRow(null, 'Mine')]))->assertForbidden();

    expect(GalleryPhoto::count() + GalleryCategory::count())->toBe(0);
});

it('needs the delete permission to remove anything', function (): void {
    $photo = GalleryPhoto::factory()->create();
    $editor = createAdmin('editor');
    $editor->roles()->first()->revokePermissionTo('gallery.delete');

    actingAsAdmin($editor)->putJson(adminUrl('gallery'), gallerySavePayload([], [], [$photo->id]))->assertForbidden();
    actingAsAdmin($editor)->putJson(adminUrl('gallery'), gallerySavePayload([galleryRow($photo->gallery_category_id, 'Renamed', [$photo->id])]))->assertOk();

    expect($photo->fresh())->not->toBeNull();
});

it('keeps the gallery admin behind the login', function (): void {
    $this->get(adminUrl('gallery'))->assertRedirect(route('admin.login'));
});
