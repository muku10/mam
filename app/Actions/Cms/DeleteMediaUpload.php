<?php

declare(strict_types=1);

namespace App\Actions\Cms;

use App\Models\Admin;
use App\Models\SiteSection;
use App\Rules\SiteImagePath;
use App\Services\Cms\SiteContent;
use App\Services\Security\AuditLogger;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;

/**
 * Deletes one CMS upload from the Media page. Every section that still uses
 * it gets the original design photo for that field back (or the school crest
 * when the field has no original photo), so no page shows a broken image.
 */
final class DeleteMediaUpload
{
    public const FALLBACK = 'images/site/crest.png';

    public function __construct(
        private readonly SiteContent $content,
        private readonly AuditLogger $audit,
    ) {}

    /**
     * @param  string  $path  e.g. storage/cms/abc.jpg
     * @return list<string> keys of the sections that used it
     */
    public function delete(Admin $actor, string $path): array
    {
        $changed = DB::transaction(function () use ($actor, $path): array {
            $changed = [];

            foreach (SiteSection::query()->lockForUpdate()->get() as $section) {
                if (! is_array($section->content)) {
                    continue;
                }

                $content = $this->replace($section->content, $path, $this->content->defaults($section->key), []);

                if ($content !== $section->content) {
                    $section->fill(['content' => $content, 'updated_by' => $actor->id])->save();
                    $changed[] = $section->key;
                }
            }

            return $changed;
        });

        Storage::disk('public')->delete(substr($path, strlen('storage/')));
        $this->content->forget();

        $this->audit->log('media.deleted', 'Image deleted: '.basename($path), causer: $actor, properties: [
            'path' => $path,
            'sections' => $changed,
        ], logName: 'admin');

        return $changed;
    }

    /**
     * @param  array<mixed>  $node
     * @param  array<string, mixed>  $defaults
     * @param  list<int|string>  $trail
     * @return array<mixed>
     */
    private function replace(array $node, string $path, array $defaults, array $trail): array
    {
        foreach ($node as $key => $value) {
            if (is_array($value)) {
                $node[$key] = $this->replace($value, $path, $defaults, [...$trail, $key]);
            } elseif ($value === $path) {
                $node[$key] = $this->fallback($defaults, [...$trail, $key]);
            }
        }

        return $node;
    }

    /**
     * The original photo at the same place, else the same field of the first
     * original row (for list items added later), else the crest.
     *
     * @param  array<string, mixed>  $defaults
     * @param  list<int|string>  $trail
     */
    private function fallback(array $defaults, array $trail): string
    {
        $firstRow = array_map(fn (int|string $segment): int|string => is_int($segment) ? 0 : $segment, $trail);

        foreach ([$trail, $firstRow] as $candidate) {
            $value = data_get($defaults, $candidate);

            if (is_string($value) && str_starts_with($value, 'images/site/') && SiteImagePath::passes($value)) {
                return $value;
            }
        }

        return self::FALLBACK;
    }
}
