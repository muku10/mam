<?php

declare(strict_types=1);

namespace Database\Factories;

use App\Models\GalleryCategory;
use App\Models\GalleryPhoto;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<GalleryPhoto>
 */
class GalleryPhotoFactory extends Factory
{
    protected $model = GalleryPhoto::class;

    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'gallery_category_id' => GalleryCategory::factory(),
            'title' => fake()->sentence(3),
            'path' => 'images/site/gallery-1.jpg',
            'thumb_path' => 'images/site/gallery-1.jpg',
            'width' => 800,
            'height' => 1200,
        ];
    }

    public function hidden(): static
    {
        return $this->state(['is_visible' => false]);
    }

    /** Uploaded, but the gallery was not saved yet. */
    public function unsaved(): static
    {
        return $this->state(['gallery_category_id' => null]);
    }
}
