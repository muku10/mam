<?php

declare(strict_types=1);

namespace App\Http\Middleware;

use Illuminate\Foundation\Http\Middleware\PreventRequestForgery as Middleware;

/**
 * CSRF protection (session token + Sec-Fetch-Site origin check). The
 * XSRF-TOKEN cookie is disabled: no JavaScript client needs it, so the
 * public homepage does not set an unnecessary cookie.
 */
class PreventRequestForgery extends Middleware
{
    protected $addHttpCookie = false;
}
