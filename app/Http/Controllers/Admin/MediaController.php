<?php

declare(strict_types=1);

namespace App\Http\Controllers\Admin;

use App\Actions\Cms\DeleteMediaUpload;
use App\Http\Controllers\Controller;
use App\Models\Admin;
use App\Models\SiteSection;
use App\Services\Cms\SiteContent;
use App\Services\Cms\SiteImageStore;
use App\Support\SiteImage;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;

/** Media page: every image the site can use, where it is used, and deleting uploads. */
class MediaController extends Controller
{
    public function index(SiteContent $content, SiteImageStore $images): View
    {
        Gate::authorize('viewAny', SiteSection::class);

        $usage = $content->imageUsage();

        // Pixel sizes only for files on this server: a bucket would have to send every photo.
        $uploads = array_map(fn (array $upload): array => $this->item(
            $upload['path'],
            $upload['size'],
            SiteImage::isRemote($upload['path']) ? null : SiteImage::disk()->path(substr($upload['path'], strlen('storage/'))),
            $usage,
            $content,
        ), $images->uploads());

        $bundled = collect(glob(public_path('images/site/*.{jpg,jpeg,png,webp,svg}'), GLOB_BRACE) ?: [])
            ->sort()
            ->map(fn (string $file): array => $this->item('images/site/'.basename($file), (int) @filesize($file), $file, $usage, $content))
            ->values()->all();

        return view('admin.media.index', [
            'uploads' => $uploads,
            'bundled' => $bundled,
            'canDelete' => Gate::allows('update', SiteSection::class),
        ]);
    }

    public function destroy(Request $request, string $file, SiteImageStore $images, DeleteMediaUpload $action): RedirectResponse
    {
        Gate::authorize('update', SiteSection::class);

        $relative = $images->directory().'/'.$file;
        abort_unless(SiteImage::disk()->exists($relative), 404);

        /** @var Admin $actor */
        $actor = $request->user('admin');
        $changed = $action->delete($actor, 'storage/'.$relative);

        $labels = array_map(fn (string $key): string => (string) (config("cms.sections.$key.label") ?? $key), $changed);

        return redirect()->route('admin.media.index')->with('status', $changed === []
            ? 'Image deleted.'
            : 'Image deleted. The original photo is back on: '.implode(', ', $labels).'.');
    }

    /**
     * @param  array<string, list<string>>  $usage
     * @return array{path: string, name: string, size: int, width: int|null, height: int|null, svg: bool, used: list<array{label: string, url: string}>}
     */
    private function item(string $path, int $size, ?string $absolute, array $usage, SiteContent $content): array
    {
        $info = $absolute === null || str_ends_with($path, '.svg') ? false : @getimagesize($absolute);
        $groups = $content->groups();

        return [
            'path' => $path,
            'name' => basename($path),
            'size' => $size,
            'width' => $info !== false ? $info[0] : null,
            'height' => $info !== false ? $info[1] : null,
            'svg' => str_ends_with($path, '.svg'),
            'used' => array_map(fn (string $key): array => [
                'label' => $groups[$content->groupOf($key)]['menu'].' › '.(string) ($content->definition($key)['label'] ?? $key),
                'url' => route('admin.content.edit', $key),
            ], $usage[$path] ?? []),
        ];
    }
}
