<?php

use App\Models\Registration;
use App\Models\Resume;
use App\Services\Cms\GalleryImageStore;
use App\Services\Cms\SiteContent;
use App\Services\Cms\SiteImageStore;
use App\Support\ImageSanitizer;
use App\Support\PrivateUpload;
use App\Support\SiteImage;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;
use Illuminate\Support\Facades\Storage;
use League\Flysystem\FilesystemException;

/*
| Scheduled maintenance. Run the scheduler every minute in production:
|   * * * * * php /path/to/artisan schedule:run >> /dev/null 2>&1
*/

// Delete audit-log rows older than ACTIVITYLOG_RETENTION_DAYS.
Schedule::command('activitylog:clean --force')->daily()->at('02:30');

// Prune old failed jobs.
Schedule::command('queue:prune-failed --hours=720')->daily();

// Saving content already deletes uploads nothing uses. This is a manual
// sweep for leftovers (e.g. a save that failed after its upload was stored).
Artisan::command('cms:prune-uploads {--dry-run : List unused uploads without deleting them}', function (SiteContent $content, SiteImageStore $images): int {
    $referenced = $content->uploadsInUse();
    $unused = array_values(array_map(
        fn (string $file): string => 'storage/'.$file,
        array_filter(SiteImage::disk()->files($images->directory()), fn (string $file): bool => ! in_array('storage/'.$file, $referenced, true)),
    ));

    if ($this->option('dry-run')) {
        $this->table(['Unused upload'], array_map(fn (string $path): array => [$path], $unused));
        $this->info(count($unused).' unused upload(s). Nothing deleted.');

        return 0;
    }

    $this->info($images->prune($referenced).' unused upload(s) deleted.');

    return 0;
})->purpose('Delete CMS image uploads that no section uses');

// Copies design photos, and the images uploaded so far, to the bucket. Run it
// before setting UPLOADS_DISK=wasabi; deploy.sh repeats the design photos, which
// change with the code. Nothing is deleted, and it can be run again.
Artisan::command('cms:copy-uploads-to-wasabi {--design-only : Only the design photos that ship with the code}', function (SiteImageStore $images): int {
    $local = Storage::disk('public');
    $bucket = Storage::disk('wasabi')->getDriver();
    $files = [];

    foreach (glob(public_path('images/site/*')) ?: [] as $file) {
        $target = SiteImage::bucketPath('images/site/'.basename($file));

        if ($target !== null) {
            $image = ImageSanitizer::reencode($file, 1920, [IMAGETYPE_JPEG, IMAGETYPE_PNG, IMAGETYPE_WEBP], webp: true);
            $files[$target] = $image['bytes'] ?? throw new RuntimeException("$file is not a readable image.");
        }
    }

    if (! $this->option('design-only')) {
        foreach ([...$local->allFiles($images->directory()), ...$local->allFiles(GalleryImageStore::DIRECTORY)] as $file) {
            $files[$file] = null;   // read when it is copied
        }
    }

    $copied = 0;

    try {
        foreach ($files as $target => $bytes) {
            $bytes ??= (string) $local->get($target);

            if ($bucket->fileExists($target) && $bucket->checksum($target) === md5($bytes)) {
                continue;
            }

            $bucket->write($target, $bytes);
            $this->line('Copied '.$target);
            $copied++;
        }
    } catch (FilesystemException $exception) {
        $this->error('Stopped: '.$exception->getMessage());

        return 1;
    }

    $this->info("$copied image(s) copied, ".(count($files) - $copied).' already there. The files on this server were kept.');

    return 0;
})->purpose('Copy the images on this server to the Wasabi bucket');

// Moves earlier resumes and admission documents to the bucket. Each file is
// read back and compared before the one on this server is deleted.
Artisan::command('documents:move-to-wasabi', function (): int {
    if (PrivateUpload::diskName() !== 'wasabi_documents') {
        $this->error('Set DOCUMENTS_DISK=wasabi in .env first (and run php artisan optimize on the live site).');

        return 1;
    }

    $local = Storage::disk('local');
    $bucket = Storage::disk('wasabi_documents')->getDriver();
    $moved = 0;

    try {
        foreach ([...$local->allFiles(Resume::DIRECTORY), ...$local->allFiles(Registration::DIRECTORY)] as $file) {
            $bytes = (string) $local->get($file);
            $bucket->write($file, $bytes);

            if ($bucket->read($file) !== $bytes || ! $local->delete($file)) {
                $this->error("Stopped at $file: the copy differs or the file here could not be deleted.");

                return 1;
            }

            $moved++;
        }
    } catch (FilesystemException $exception) {
        $this->error('Stopped: '.$exception->getMessage());

        return 1;
    }

    $this->info("$moved document(s) moved.");

    return 0;
})->purpose('Move resumes and admission documents on this server to the Wasabi bucket');
