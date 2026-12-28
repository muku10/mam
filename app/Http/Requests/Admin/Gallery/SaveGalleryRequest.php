<?php

declare(strict_types=1);

namespace App\Http\Requests\Admin\Gallery;

use App\Models\GalleryCategory;
use Illuminate\Foundation\Http\FormRequest;

/**
 * The whole gallery as JSON: categories in order, each with its photos in
 * order. Removals are listed explicitly, so photos another admin added in the
 * meantime are left alone.
 */
class SaveGalleryRequest extends FormRequest
{
    public function authorize(): bool
    {
        $admin = $this->user('admin');

        if (! ($admin?->can('update', GalleryCategory::class) ?? false)) {
            return false;
        }

        $removes = $this->input('removed_categories', []) !== [] || $this->input('removed_photos', []) !== [];

        return ! $removes || $admin->can('delete', GalleryCategory::class);
    }

    /** @return array<string, mixed> */
    public function rules(): array
    {
        return [
            'categories' => ['present', 'array', 'max:100'],
            'categories.*.id' => ['nullable', 'integer', 'distinct'],
            'categories.*.name' => ['required', 'string', 'max:60', 'distinct:ignore_case'],
            'categories.*.photos' => ['present', 'array', 'max:500'],
            'categories.*.photos.*.id' => ['required', 'integer'],
            'categories.*.photos.*.title' => ['nullable', 'string', 'max:120'],
            'categories.*.photos.*.description' => ['nullable', 'string', 'max:1000'],
            'categories.*.photos.*.alt' => ['nullable', 'string', 'max:160'],
            'categories.*.photos.*.is_visible' => ['required', 'boolean'],
            'removed_categories' => ['present', 'array'],
            'removed_categories.*' => ['integer'],
            'removed_photos' => ['present', 'array'],
            'removed_photos.*' => ['integer'],
        ];
    }

    /** @return array<string, string> */
    public function messages(): array
    {
        return [
            'categories.*.name.required' => 'Give this category a name.',
            'categories.*.name.distinct' => 'Two categories have this name.',
        ];
    }

    /** @return array<string, string> */
    public function attributes(): array
    {
        return [
            'categories.*.name' => 'category name',
            'categories.*.photos' => 'photos',
            'categories.*.photos.*.title' => 'caption',
            'categories.*.photos.*.description' => 'photo text',
            'categories.*.photos.*.alt' => 'alt text',
        ];
    }
}
