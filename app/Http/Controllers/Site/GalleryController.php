<?php

declare(strict_types=1);

namespace App\Http\Controllers\Site;

use App\Http\Controllers\Controller;
use App\Models\GalleryCategory;
use App\Services\Cms\SiteContent;
use App\Services\Security\SpamGuard;
use Illuminate\Contracts\View\View;
use Illuminate\Http\Request;

/**
 * Gallery page. /gallery?category={slug} opens one category; the page always
 * holds every photo, so the filter works without another request.
 */
class GalleryController extends Controller
{
    public function __invoke(Request $request, SpamGuard $spamGuard, SiteContent $content): View
    {
        ['site' => $site, 'visible' => $visible] = $content->resolve();

        $categories = GalleryCategory::query()
            ->ordered()
            ->with(['photos' => fn ($query) => $query->where('is_visible', true)->chaperone('category')])
            ->get()
            ->filter(fn (GalleryCategory $category): bool => $category->photos->isNotEmpty());

        return view('site.gallery', [
            'site' => $site,
            'visible' => $visible,
            'formToken' => $spamGuard->token(),
            'categories' => $categories,
            'current' => $categories->firstWhere('slug', $request->query('category')),
        ]);
    }
}
