<?php

declare(strict_types=1);

namespace App\Models;

use App\Services\Cms\GalleryImageStore;
use Database\Factories\GalleryPhotoFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;

/**
 * A photo on the public Gallery page. Its uploaded files are deleted
 * together with the row.
 *
 * @property int $id
 * @property int|null $gallery_category_id null until the gallery is saved
 * @property int $position
 * @property string|null $title
 * @property string|null $description
 * @property string|null $alt
 * @property string $path
 * @property string $thumb_path
 * @property int $width
 * @property int $height
 * @property bool $is_visible
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 * @property-read GalleryCategory|null $category
 * @property-read string $alt_text
 * @property-read string $shape
 */
class GalleryPhoto extends Model
{
    /** @use HasFactory<GalleryPhotoFactory> */
    use HasFactory;

    /** @var list<string> */
    protected $fillable = [
        'gallery_category_id', 'position', 'title', 'description', 'alt', 'path', 'thumb_path', 'width', 'height', 'is_visible',
    ];

    protected $attributes = [
        'is_visible' => true,
    ];

    /** @return array<string, string> */
    protected function casts(): array
    {
        return ['is_visible' => 'boolean', 'width' => 'integer', 'height' => 'integer'];
    }

    protected static function booted(): void
    {
        // Files go last, so a failed save never leaves a photo without its file.
        static::deleted(fn (self $photo) => DB::afterCommit(
            fn () => app(GalleryImageStore::class)->delete($photo->path, $photo->thumb_path),
        ));
    }

    /** @return BelongsTo<GalleryCategory, $this> */
    public function category(): BelongsTo
    {
        return $this->belongsTo(GalleryCategory::class, 'gallery_category_id');
    }

    /** Alt text: never empty, because the photo is a link. */
    public function getAltTextAttribute(): string
    {
        return $this->alt ?: ($this->title ?: $this->category?->name.' photo');
    }

    /** Width class of the photo in the grid (.gallery-tile-{shape}). */
    public function getShapeAttribute(): string
    {
        $ratio = $this->width / max(1, $this->height);

        return match (true) {
            $ratio < 0.85 => 'tall',
            $ratio < 1.2 => 'square',
            $ratio < 1.6 => 'standard',
            default => 'wide',
        };
    }
}
