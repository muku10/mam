<?php

use App\Models\GalleryPhoto;
use App\Models\Resume;
use App\Services\Cms\GalleryImageStore;
use App\Services\Cms\SiteImageStore;
use App\Support\PrivateUpload;
use App\Support\SiteImage;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;

beforeEach(function () {
    Storage::fake('public');
    Storage::fake('wasabi');
    Storage::fake('local');
    Storage::fake('wasabi_documents');
    config(['cms.uploads.disk' => 'wasabi']);
});

it('stores uploads in the bucket only and keeps just the path', function () {
    $cms = app(SiteImageStore::class)->store(UploadedFile::fake()->image('a.jpg', 60, 40), 'photo');
    $gallery = app(GalleryImageStore::class)->store(UploadedFile::fake()->image('b.jpg', 60, 40), 'photo');
    $copy = app(GalleryImageStore::class)->copy($cms);

    expect($cms)->toStartWith('storage/cms/')->and($gallery['path'])->toStartWith('storage/gallery/')
        ->and(Storage::disk('public')->allFiles())->toBe([]);
    Storage::disk('wasabi')->assertExists(array_map(
        fn (string $path): string => substr($path, 8),
        [$cms, $gallery['path'], $gallery['thumb_path'], $copy['path'], $copy['thumb_path']],
    ));
});

it('deletes the files in the bucket with the photo', function () {
    $photo = GalleryPhoto::create(app(GalleryImageStore::class)->store(UploadedFile::fake()->image('b.jpg', 60, 40), 'photo'));

    $photo->delete();

    expect(Storage::disk('wasabi')->allFiles())->toBe([]);
});

it('links uploads and design photos to the bucket, and the logo and icons to the site', function () {
    expect(SiteImage::url('storage/cms/a.jpg'))->toContain('cms/a.jpg?')
        ->and(SiteImage::url('images/site/hero.jpg'))->toContain('site/hero.webp?')
        ->and(SiteImage::url('images/site/crest.png'))->toBe(asset('images/site/crest.png'))
        ->and(SiteImage::url('images/site/icon-mail.svg'))->toBe(asset('images/site/icon-mail.svg'));

    config(['cms.uploads.disk' => 'public']);
    expect(SiteImage::url('storage/cms/a.jpg'))->toBe(asset('storage/cms/a.jpg'));
});

it('lets pages load images from the bucket only while it is in use', function () {
    $origin = 'https://schooldeeds-mam.s3.ap-southeast-1.wasabisys.com';
    config(['filesystems.disks.wasabi.bucket' => 'schooldeeds-mam', 'filesystems.disks.wasabi.endpoint' => 'https://s3.ap-southeast-1.wasabisys.com']);

    expect($this->get('/gallery')->assertOk()->headers->get('Content-Security-Policy'))->toContain("img-src 'self' data: blob: $origin;");

    config(['cms.uploads.disk' => 'public']);
    expect($this->get('/gallery')->headers->get('Content-Security-Policy'))->not->toContain('wasabisys');
});

it('refuses a page image the bucket did not accept', function () {
    $disk = Mockery::mock(Storage::disk('wasabi'))->makePartial();
    $disk->shouldReceive('put')->andReturnFalse();
    Storage::set('wasabi', $disk);

    app(SiteImageStore::class)->store(UploadedFile::fake()->image('a.jpg', 60, 40), 'photo');
})->throws(ValidationException::class, 'could not be stored');

it('copies earlier uploads to the bucket, keeps the originals and can run again', function () {
    Storage::disk('public')->put('cms/a.jpg', 'one');
    Storage::disk('public')->put('gallery/thumbs/b.jpg', 'two');

    $this->artisan('cms:copy-uploads-to-wasabi --design-only')->assertSuccessful();
    Storage::disk('wasabi')->assertExists('site/hero.webp')->assertMissing(['site/crest.webp', 'cms/a.jpg']);

    $this->artisan('cms:copy-uploads-to-wasabi')->expectsOutputToContain('2 image(s) copied')->assertSuccessful();
    $this->artisan('cms:copy-uploads-to-wasabi')->expectsOutputToContain('0 image(s) copied')->assertSuccessful();

    Storage::disk('wasabi')->assertExists(['cms/a.jpg', 'gallery/thumbs/b.jpg']);
    Storage::disk('public')->assertExists(['cms/a.jpg', 'gallery/thumbs/b.jpg']);
});

it('names the setting when the uploads disk is misspelled', function () {
    config(['cms.uploads.disk' => 'wasibi']);

    SiteImage::url('storage/cms/a.jpg');
})->throws(InvalidArgumentException::class, 'UPLOADS_DISK in .env is "wasibi"');

it('keeps new documents in the private bucket folder and sends them only to signed-in admins', function () {
    config(['cms.documents.disk' => 'wasabi']);
    $path = PrivateUpload::store(UploadedFile::fake()->image('cv.jpg', 60, 40), Resume::DIRECTORY);
    $resume = Resume::factory()->create(['file_path' => $path]);

    Storage::disk('wasabi_documents')->assertExists($path);
    expect(Storage::disk('local')->allFiles())->toBe([])->and(Storage::disk('wasabi')->allFiles())->toBe([]);

    $url = route('admin.resumes.download', $resume);
    $this->get($url)->assertRedirect();
    actingAsAdmin(createAdmin())->get($url)->assertOk()->assertDownload();

    $resume->delete();
    Storage::disk('wasabi_documents')->assertMissing($path);
});

it('moves earlier documents only once the setting is on', function () {
    Storage::disk('local')->put('resumes/a.pdf', 'cv');
    Storage::disk('local')->put('registrations/b.jpg', 'dmc');

    $this->artisan('documents:move-to-wasabi')->assertFailed();
    Storage::disk('local')->assertExists(['resumes/a.pdf', 'registrations/b.jpg']);

    config(['cms.documents.disk' => 'wasabi']);
    $this->artisan('documents:move-to-wasabi')->expectsOutputToContain('2 document(s) moved')->assertSuccessful();

    Storage::disk('wasabi_documents')->assertExists(['resumes/a.pdf', 'registrations/b.jpg']);
    expect(Storage::disk('local')->allFiles())->toBe([]);
});

it('never stores documents on a disk that is not private', function () {
    config(['cms.documents.disk' => 'public']);

    PrivateUpload::diskName();
})->throws(InvalidArgumentException::class, 'DOCUMENTS_DISK');
