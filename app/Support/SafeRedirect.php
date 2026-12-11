<?php

declare(strict_types=1);

namespace App\Support;

use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

/**
 * Open-redirect protection: only same-host URLs inside the admin panel are
 * ever used as redirect targets.
 */
final class SafeRedirect
{
    public static function isSafeAdminUrl(?string $url): bool
    {
        if (! is_string($url) || $url === '' || preg_match('/[\x00-\x1F\x7F\\\\]/', $url) === 1) {
            return false;
        }

        $parts = parse_url($url);
        $app = parse_url((string) url('/'));

        if ($parts === false || $app === false) {
            return false;
        }

        if (isset($parts['host']) && strcasecmp($parts['host'], (string) ($app['host'] ?? '')) !== 0) {
            return false;
        }

        if (! isset($parts['host']) && str_starts_with($url, '//')) {
            return false;
        }

        $path = '/'.ltrim((string) ($parts['path'] ?? ''), '/');
        $prefix = '/'.config('admin.path');

        return $path === $prefix || str_starts_with($path, $prefix.'/');
    }

    /**
     * A public-site page to send the visitor back to (e.g. after the footer
     * newsletter form). Only same-host paths outside the admin panel are
     * accepted; query string and fragment are dropped. Falls back to home.
     */
    public static function publicPage(?string $url): string
    {
        $fallback = route('home');

        if (! is_string($url) || $url === '' || preg_match('/[\x00-\x1F\x7F\\\\]/', $url) === 1) {
            return $fallback;
        }

        $parts = parse_url($url);
        $app = parse_url((string) url('/'));

        if ($parts === false || $app === false || ! isset($parts['host'])
            || strcasecmp($parts['host'], (string) ($app['host'] ?? '')) !== 0
            || self::isSafeAdminUrl($url)) {
            return $fallback;
        }

        $path = '/'.ltrim((string) ($parts['path'] ?? ''), '/');

        return $path === '/newsletter' ? $fallback : url($path);
    }

    public static function intended(Request $request, string $fallbackRoute): RedirectResponse
    {
        $intended = $request->session()->pull('url.intended');

        if (is_string($intended) && self::isSafeAdminUrl($intended)) {
            return redirect()->to($intended);
        }

        return redirect()->route($fallbackRoute);
    }
}
