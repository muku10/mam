<?php

declare(strict_types=1);

namespace App\Http\Controllers\Site;

use App\Http\Controllers\Controller;
use Illuminate\Http\Response;

class RobotsController extends Controller
{
    public function __invoke(): Response
    {
        $lines = ['User-agent: *'];

        if (! app()->isProduction()) {
            $lines[] = 'Disallow: /';
        } else {
            if (config('admin.robots_disallow')) {
                $lines[] = 'Disallow: /'.config('admin.path').'/';
            }
            $lines[] = 'Disallow: /newsletter';
        }

        return response(implode("\n", $lines)."\n", 200, ['Content-Type' => 'text/plain; charset=UTF-8']);
    }
}
