<?php

it('renders the homepage', function (): void {
    $this->get('/')
        ->assertOk()
        ->assertSee('Max Arthur Macauliffe Public School')
        ->assertSee('Learning with')
        ->assertSee('FROM THE DESK OF')
        ->assertSee('Subscribe newsletter');
});

it('sends the security headers', function (): void {
    $response = $this->get('/');

    $csp = (string) $response->headers->get('Content-Security-Policy');

    expect($csp)
        ->toContain("default-src 'self'")
        ->toMatch("/script-src 'self' 'nonce-[A-Za-z0-9]{32}'/")
        ->toContain("frame-ancestors 'none'")
        ->not->toContain('unsafe-inline')
        ->not->toContain('unsafe-eval');

    $response->assertHeader('X-Content-Type-Options', 'nosniff')
        ->assertHeader('X-Frame-Options', 'DENY')
        ->assertHeader('Referrer-Policy', 'strict-origin-when-cross-origin')
        ->assertHeader('Cross-Origin-Opener-Policy', 'same-origin')
        ->assertHeaderMissing('X-Powered-By');

    expect((string) $response->headers->get('Permissions-Policy'))
        ->toContain('camera=()')->toContain('microphone=()')->toContain('geolocation=()');
});

it('sends HSTS over HTTPS', function (): void {
    $this->get('https://localhost/')
        ->assertHeader('Strict-Transport-Security', 'max-age=31536000; includeSubDomains');
});

it('uses the CSP nonce on the page', function (): void {
    $response = $this->get('/');
    preg_match("/'nonce-([A-Za-z0-9]+)'/", (string) $response->headers->get('Content-Security-Policy'), $m);

    $response->assertSee('nonce="'.$m[1].'"', false);
});

it('includes SEO basics', function (): void {
    $this->get('/')
        ->assertSee('<meta name="description"', false)
        ->assertSee('<link rel="canonical" href="http://localhost/"', false)
        ->assertSee('property="og:title"', false)
        ->assertSee('property="og:image"', false)
        ->assertSee('rel="icon"', false);
});

it('does not set an XSRF-TOKEN cookie and never links to the admin panel', function (): void {
    $response = $this->get('/');

    $response->assertCookieMissing('XSRF-TOKEN');
    $response->assertDontSee(config('admin.path'));
});

it('serves a robots.txt', function (): void {
    $this->get('/robots.txt')->assertOk()->assertHeader('Content-Type', 'text/plain; charset=UTF-8')->assertSee('User-agent: *');
});

it('shows the custom 404 page', function (): void {
    $this->get('/does-not-exist')->assertNotFound()->assertSee('Page not found');
});

it('has a loader that waits for the banner and carries the CSP nonce', function (string $path): void {
    $response = $this->get($path)->assertOk();
    preg_match("/'nonce-([A-Za-z0-9]+)'/", (string) $response->headers->get('Content-Security-Policy'), $m);
    $html = (string) $response->getContent();

    expect(substr_count($html, 'data-banner'))->toBe(1)
        ->and($html)->toMatch('#<script nonce="'.$m[1].'">[^<]*is-loading#');
})->with(['/', '/about', '/gallery', '/fee-structure', '/contact']);
