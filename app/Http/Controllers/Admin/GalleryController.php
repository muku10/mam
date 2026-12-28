<?php

declare(strict_types=1);

namespace App\Http\Controllers\Admin;

use App\Actions\Cms\SaveGallery;
use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\Gallery\SaveGalleryRequest;
use App\Http\Requests\Admin\Gallery\UploadGalleryPhotoRequest;
use App\Models\Admin;
use App\Models\GalleryCategory;
use App\Models\GalleryPhoto;
use App\Services\Cms\GalleryImageStore;
use App\Services\Cms\SiteContent;
use App\Services\Cms\SiteImageStore;
use App\Support\SiteImage;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Gate;

/** The Gallery page's categories, each with its own set of photos. */
class GalleryController extends Controller
{
    public function index(SiteContent $content, SiteImageStore $siteImages): View
    {
        Gate::authorize('viewAny', GalleryCategory::class);

        $categories = GalleryCategory::query()->ordered()->with('photos')->get();

        return view('admin.gallery.index', [
            'categories' => $categories,
            'library' => Gate::allows('update', GalleryCategory::class)
                ? $this->library($categories, $siteImages->library($content->uploadsInUse()))
                : [],
        ]);
    }

    /** Stores one photo, uploaded or copied from the site. It joins a category, and the website, when the gallery is saved. */
    public function upload(UploadGalleryPhotoRequest $request, GalleryImageStore $images): JsonResponse
    {
        $file = $request->file('photo');

        if ($file instanceof UploadedFile) {
            $photo = GalleryPhoto::create($images->store($file, 'photo'));
        } else {
            $path = $request->string('existing')->value();
            // A gallery photo keeps its caption in the copy.
            $details = GalleryPhoto::query()->where('path', $path)->first()?->only('title', 'description', 'alt') ?? [];
            $photo = GalleryPhoto::create($details + $images->copy($path));
        }

        return response()->json([
            'id' => $photo->id,
            'thumb' => SiteImage::url($photo->thumb_path),
            'url' => SiteImage::url($photo->path),
            'title' => (string) $photo->title,
            'description' => (string) $photo->description,
            'alt' => (string) $photo->alt,
        ], 201);
    }

    public function update(SaveGalleryRequest $request, SaveGallery $action): JsonResponse
    {
        /** @var Admin $actor */
        $actor = $request->user('admin');
        /** @var array{categories: list<array{id?: int|null, name: string, photos: list<array{id: int, title?: string|null, description?: string|null, alt?: string|null, is_visible: bool}>}>, removed_categories: list<int>, removed_photos: list<int>} $gallery */
        $gallery = $request->validated();
        $action->save($actor, $gallery);

        // Shown after the page reloads itself.
        $request->session()->flash('status', 'Gallery saved.');

        return response()->json(['saved' => true]);
    }

    /**
     * Photos for the "Choose existing" picker, by heading.
     *
     * @param  Collection<int, GalleryCategory>  $categories
     * @param  array{uploads: list<string>, photos: list<string>, icons: list<string>}  $siteImages
     * @return array<string, list<array{path: string, thumb: string, name: string}>>
     */
    private function library(Collection $categories, array $siteImages): array
    {
        $item = fn (string $path): array => ['path' => $path, 'thumb' => $path, 'name' => basename($path)];
        $groups = [];

        foreach ($categories as $category) {
            $groups['Gallery: '.$category->name] = array_values($category->photos->map(fn (GalleryPhoto $photo): array => [
                'path' => $photo->path, 'thumb' => $photo->thumb_path, 'name' => $photo->title ?? basename($photo->path),
            ])->all());
        }

        return array_filter($groups + [
            'Uploaded photos on other pages' => array_map($item, $siteImages['uploads']),
            'Site photos' => array_map($item, $siteImages['photos']),
        ]);
    }
}
