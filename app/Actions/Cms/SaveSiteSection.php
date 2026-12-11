<?php

declare(strict_types=1);

namespace App\Actions\Cms;

use App\Models\Admin;
use App\Models\SiteSection;
use App\Services\Cms\SiteContent;
use App\Services\Cms\SiteImageStore;
use App\Services\Security\AuditLogger;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;

final class SaveSiteSection
{
    public function __construct(
        private readonly SiteContent $content,
        private readonly SiteImageStore $images,
        private readonly AuditLogger $audit,
    ) {}

    /**
     * @param  array<string, mixed>  $input  validated "content" input
     * @param  array<string, mixed>|null  $files  uploaded "files" input
     */
    public function save(Admin $actor, string $key, array $input, ?array $files, ?bool $visible): SiteSection
    {
        $definition = $this->content->definition($key) ?? throw new \InvalidArgumentException("Unknown section [$key].");
        $before = $this->content->section($key);

        $content = $this->content->normalize(
            $definition['fields'],
            $input,
            $files,
            $before,
            fn (UploadedFile $file, string $field): string => $this->images->store($file, $field),
        );

        $section = DB::transaction(function () use ($actor, $key, $content, $visible): SiteSection {
            $section = SiteSection::query()->firstOrNew(['key' => $key]);
            $section->fill(['content' => $content, 'updated_by' => $actor->id]);

            if ($visible !== null) {
                $section->is_visible = $visible;
            }

            $section->save();

            return $section;
        });

        $changed = array_keys(array_filter(
            $content,
            fn (mixed $value, string $field): bool => ($before[$field] ?? null) !== $value,
            ARRAY_FILTER_USE_BOTH,
        ));

        $this->audit->log('content.updated', 'Site content updated: '.$definition['label'], causer: $actor, subject: $section, properties: [
            'section' => $key,
            'changed_fields' => $changed,
            'visible' => $section->is_visible,
        ], logName: 'admin');

        $this->afterChange();

        return $section;
    }

    public function setVisibility(Admin $actor, string $key, bool $visible): void
    {
        $definition = $this->content->definition($key) ?? throw new \InvalidArgumentException("Unknown section [$key].");

        $section = SiteSection::query()->firstOrNew(['key' => $key]);
        $section->fill(['is_visible' => $visible, 'updated_by' => $actor->id])->save();

        $this->audit->log('content.visibility', ($visible ? 'Section shown: ' : 'Section hidden: ').$definition['label'], causer: $actor, subject: $section, properties: [
            'section' => $key,
            'visible' => $visible,
        ], logName: 'admin');

        $this->afterChange();
    }

    public function reset(Admin $actor, string $key): void
    {
        $definition = $this->content->definition($key) ?? throw new \InvalidArgumentException("Unknown section [$key].");

        SiteSection::query()->where('key', $key)->delete();

        $this->audit->log('content.reset', 'Site content reset to default: '.$definition['label'], causer: $actor, properties: [
            'section' => $key,
        ], logName: 'admin');

        $this->afterChange();
    }

    /**
     * Clear the cache and delete uploads no section uses any more (a replaced
     * or removed photo, or one only a reset section used). An upload still
     * used anywhere on the site is kept, so it stays in the image library.
     */
    private function afterChange(): void
    {
        $this->content->forget();
        $this->images->prune($this->content->uploadsInUse());
    }
}
