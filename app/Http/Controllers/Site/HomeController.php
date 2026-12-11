<?php

declare(strict_types=1);

namespace App\Http\Controllers\Site;

use App\Http\Controllers\Controller;
use App\Services\Cms\SiteContent;
use App\Services\Security\SpamGuard;
use Illuminate\Contracts\View\View;

class HomeController extends Controller
{
    public function __invoke(SpamGuard $spamGuard, SiteContent $content): View
    {
        // Defaults from config/site.php, overridden by admin edits (cached).
        ['site' => $site, 'visible' => $visible] = $content->resolve();

        return view('site.home', [
            'site' => $site,
            'visible' => $visible,
            'formToken' => $spamGuard->token(),
        ]);
    }
}
