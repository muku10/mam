<?php

use App\Services\Cms\SiteContent;
use App\Services\Cms\SiteImageStore;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;
use Illuminate\Support\Facades\Storage;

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
        array_filter(Storage::disk('public')->files($images->directory()), fn (string $file): bool => ! in_array('storage/'.$file, $referenced, true)),
    ));

    if ($this->option('dry-run')) {
        $this->table(['Unused upload'], array_map(fn (string $path): array => [$path], $unused));
        $this->info(count($unused).' unused upload(s). Nothing deleted.');

        return 0;
    }

    $this->info($images->prune($referenced).' unused upload(s) deleted.');

    return 0;
})->purpose('Delete CMS image uploads that no section uses');
