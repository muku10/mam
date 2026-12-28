<?php

declare(strict_types=1);

namespace App\Actions\Cms;

use App\Models\Admin;
use App\Models\GalleryCategory;
use App\Models\GalleryPhoto;
use App\Services\Security\AuditLogger;
use Illuminate\Support\Facades\DB;

/** Saves the admin's Gallery screen: categories, their photos and the order of both. */
final class SaveGallery
{
    public function __construct(private readonly AuditLogger $audit) {}

    /**
     * @param  array{categories: list<array{id?: int|null, name: string, photos: list<array{id: int, title?: string|null, description?: string|null, alt?: string|null, is_visible: bool}>}>, removed_categories: list<int>, removed_photos: list<int>}  $data
     */
    public function save(Admin $actor, array $data): void
    {
        $removed = DB::transaction(function () use ($data): array {
            $categories = GalleryCategory::query()->get()->keyBy('id');
            $photos = GalleryPhoto::query()->get()->keyBy('id');

            foreach ($data['categories'] as $index => $row) {
                // A category another admin has just deleted is created again.
                $category = $categories->get($row['id'] ?? 0) ?? new GalleryCategory;
                $category->fill(['name' => $row['name'], 'position' => $index + 1])->save();

                foreach ($row['photos'] as $position => $item) {
                    $photos->get($item['id'])?->update([
                        'gallery_category_id' => $category->id,
                        'position' => $position + 1,
                        'title' => $item['title'] ?? null,
                        'description' => $item['description'] ?? null,
                        'alt' => $item['alt'] ?? null,
                        'is_visible' => $item['is_visible'],
                    ]);
                }
            }

            // After the moves above, so a photo dragged out of a removed category is kept.
            $gone = $photos->filter(fn (GalleryPhoto $photo): bool => in_array($photo->id, $data['removed_photos'], false)
                || in_array($photo->gallery_category_id, $data['removed_categories'], false)
                || ($photo->gallery_category_id === null && $photo->created_at?->lt(now()->subDay())));
            $gone->each->delete();

            $dropped = $categories->only($data['removed_categories']);
            $dropped->each->delete();

            return ['categories' => $dropped->pluck('name')->values()->all(), 'photos' => $gone->count()];
        });

        $this->audit->log('gallery.saved', 'Gallery saved', causer: $actor, properties: [
            'attributes' => ['categories' => array_column($data['categories'], 'name')],
            'old' => ['removed_categories' => $removed['categories'], 'removed_photos' => $removed['photos']],
        ], logName: 'admin');
    }
}
