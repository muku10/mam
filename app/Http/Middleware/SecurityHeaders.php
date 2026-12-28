<?php

declare(strict_types=1);

namespace App\Http\Middleware;

use App\Services\Security\Recaptcha;
use App\Support\SiteImage;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Vite;
use Illuminate\Support\Str;
use Symfony\Component\HttpFoundation\Response;

/**
 * Applies HTTP hardening headers to every response, including a nonce-based
 * Content-Security-Policy (no 'unsafe-inline'). The nonce is handed to Vite
 * so @vite tags receive it automatically.
 */
class SecurityHeaders
{
    public function __construct(private readonly Recaptcha $recaptcha) {}

    public function handle(Request $request, Closure $next): Response
    {
        $nonce = Vite::useCspNonce(Str::random(32));

        /** @var Response $response */
        $response = $next($request);

        $headers = $response->headers;

        $headers->set('Content-Security-Policy', $this->contentSecurityPolicy((string) $nonce, $request->routeIs(...Recaptcha::PAGES) && $this->recaptcha->enabled(), $request->routeIs('contact')));
        $headers->set('X-Content-Type-Options', 'nosniff');
        $headers->set('X-Frame-Options', 'DENY');
        $headers->set('Referrer-Policy', 'strict-origin-when-cross-origin');
        $headers->set('Permissions-Policy', 'camera=(), microphone=(), geolocation=(), payment=(), usb=(), interest-cohort=()');
        $headers->set('Cross-Origin-Opener-Policy', 'same-origin');
        $headers->set('Cross-Origin-Resource-Policy', 'same-origin');
        $headers->set('X-Permitted-Cross-Domain-Policies', 'none');
        $headers->remove('X-Powered-By');

        if ($request->isSecure() || app()->isProduction()) {
            $headers->set('Strict-Transport-Security', 'max-age=31536000; includeSubDomains');
        }

        return $response;
    }

    private function contentSecurityPolicy(string $nonce, bool $withRecaptcha, bool $withMap): string
    {
        $script = ["'self'", "'nonce-{$nonce}'"];
        $style = ["'self'", "'nonce-{$nonce}'"];
        $connect = ["'self'"];

        // Allow the Vite dev server only while it is running locally.
        if (! app()->isProduction() && Vite::isRunningHot()) {
            $hot = rtrim((string) file_get_contents(public_path('hot')));
            $ws = (string) preg_replace('#^http#', 'ws', $hot);
            $script[] = $hot;
            $style[] = $hot;
            $connect[] = $hot;
            $connect[] = $ws;
        }

        // Google's reCAPTCHA, only on the pages with a form that uses it.
        $frame = ["'none'"];

        if ($withRecaptcha) {
            $script[] = 'https://www.google.com/recaptcha/';
            $script[] = 'https://www.gstatic.com/recaptcha/';
            $connect[] = 'https://www.google.com/recaptcha/';
            $frame = ['https://www.google.com/recaptcha/', 'https://recaptcha.google.com/recaptcha/'];
        }

        // The Google map on the Contact page; it runs inside its own frame.
        if ($withMap) {
            $frame = [...array_diff($frame, ["'none'"]), 'https://www.google.com/maps', 'https://www.google.com/maps/'];
        }

        $directives = [
            "default-src 'self'",
            'script-src '.implode(' ', $script),
            'style-src '.implode(' ', $style),
            rtrim("img-src 'self' data: blob: ".SiteImage::remoteOrigin()),
            "font-src 'self'",
            'connect-src '.implode(' ', $connect),
            'frame-src '.implode(' ', $frame),
            "form-action 'self'",
            "frame-ancestors 'none'",
            "base-uri 'self'",
            "object-src 'none'",
            "manifest-src 'self'",
            "worker-src 'self'",
        ];

        if (app()->isProduction()) {
            $directives[] = 'upgrade-insecure-requests';
        }

        return implode('; ', $directives);
    }
}
