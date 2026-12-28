<?php

declare(strict_types=1);

namespace App\Http\Requests\Admin\Gallery;

use App\Models\GalleryCategory;
use App\Rules\ExistingPhotoPath;
use App\Services\Cms\GalleryImageStore;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Number;

/** One new photo: either an uploaded file or the path of a photo already on the site. */
class UploadGalleryPhotoRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user('admin')?->can('update', GalleryCategory::class) ?? false;
    }

    /** @return array<string, mixed> */
    public function rules(): array
    {
        return [
            'photo' => ['required_without:existing', 'file', 'image', 'mimes:jpg,jpeg,png,webp', 'max:'.GalleryImageStore::maxKilobytes(), 'dimensions:max_width=8000,max_height=8000'],
            'existing' => ['prohibits:photo', 'string', new ExistingPhotoPath],
        ];
    }

    /** @return array<string, string> */
    public function messages(): array
    {
        $limit = 'The photo is over the '.Number::fileSize(GalleryImageStore::maxKilobytes() * 1024).' limit.';

        // "uploaded": PHP itself refused the file.
        return ['photo.max' => $limit, 'photo.uploaded' => $limit];
    }
}
