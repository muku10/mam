<?php

declare(strict_types=1);

namespace App\Http\Controllers\Site;

use App\Http\Controllers\Controller;
use App\Services\Cms\SiteContent;
use App\Services\Security\SpamGuard;
use Illuminate\Contracts\View\View;
use Illuminate\Http\Request;

/**
 * Shared controller for simple content pages (About, Our Inspiration, …).
 * The route name picks the view: route "about" renders site/about.blade.php.
 * Route names come from routes/web.php only, never from user input.
 */
class PageController extends Controller
{
    public function __invoke(Request $request, SpamGuard $spamGuard, SiteContent $content): View
    {
        $name = (string) $request->route()?->getName();
        abort_unless(preg_match('/^[a-z][a-z0-9_-]*$/', $name) === 1 && view()->exists('site.'.$name), 404);

        // Defaults from config/site.php, overridden by admin edits (cached).
        ['site' => $site, 'visible' => $visible] = $content->resolve();

        $formToken = $spamGuard->token();

        return view('site.'.$name, [
            'site' => $site,
            'visible' => $visible,
            'formToken' => $formToken,
            'formCode' => $spamGuard->code($formToken),
        ]);
    }
}
