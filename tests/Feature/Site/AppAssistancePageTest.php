<?php

use App\Support\RichText;

it('renders the app assistance page with the login steps and the app illustration', function (): void {
    $this->get('/app-assistance')
        ->assertOk()
        ->assertSee('<title>App Assistance | Max Arthur Macauliffe Public School</title>', false)
        ->assertSee('<link rel="canonical" href="'.url('/app-assistance').'"', false)
        ->assertSee('class="page-hero page-hero-short"', false)
        ->assertSee('<main class="doc-page doc-page-split">', false)
        ->assertSee('<h2>SCHOOLDEEDS ON PARENT APP</h2>', false)
        ->assertSee('<h3>How to LOG IN SCHOOLDEEDS PARENT APP?</h3>', false)
        ->assertSee('<li>Install and open the <a href="#">Mobile App</a>.</li>', false)
        ->assertSee('<p><strong>Note :</strong> This process is a one-time procedure.</p>', false)
        ->assertSee('role="img" aria-label="Illustration of the SchoolDeeds parent app"', false);
});

it('sends the strict security headers', function (): void {
    expect($this->get('/app-assistance')->headers->get('Content-Security-Policy'))->toContain("script-src 'self' 'nonce-");
});

it('links App Assistance from the menu and footer', function (): void {
    $this->get('/app-assistance')->assertSee('<a href="/app-assistance" class="active" aria-current="page">App Assistance</a>', false);
    expect(substr_count($this->get('/')->getContent(), 'href="/app-assistance"'))->toBeGreaterThanOrEqual(2);
});

it('lets the admin edit the guide with bold and safe links only', function (): void {
    actingAsAdmin(createAdmin('editor'))->put(adminUrl('content/app_assistance_guide'), [
        'content' => [
            'title' => 'Parent app',
            'subtitle' => '',
            'steps' => "Download from [Play Store](https://play.google.com/store/search?q=SchoolDeeds)\nAvoid [this](javascript:alert(1))",
            'notes' => '',
        ],
    ])->assertSessionHasNoErrors();

    $this->get('/app-assistance')
        ->assertOk()
        ->assertSee('<h2>Parent app</h2>', false)
        ->assertDontSee('<h3>', false)
        ->assertSee('<a href="https://play.google.com/store/search?q=SchoolDeeds">Play Store</a>', false)
        ->assertSee('Avoid [this](javascript:alert(1))', false)
        ->assertDontSee('href="javascript', false);
});

it('turns [text](url) into a link only for safe urls', function (string $input, string $expected): void {
    expect(RichText::inline($input))->toBe($expected);
})->with([
    'local' => ['Open the [app](/school-erp)', 'Open the <a href="/school-erp">app</a>'],
    'https with query' => ['[t](https://a.test/?a=1&b=2)', '<a href="https://a.test/?a=1&amp;b=2">t</a>'],
    'mailto' => ['[mail](mailto:a@b.co)', '<a href="mailto:a@b.co">mail</a>'],
    'bold inside' => ['[**b**](#top)', '<a href="#top"><strong>b</strong></a>'],
    'javascript' => ['[x](javascript:alert(1))', '[x](javascript:alert(1))'],
    'protocol-relative' => ['[x](//evil.test)', '[x](//evil.test)'],
    'quote in url' => ['[x](/a"onclick=b)', '[x](/a"onclick=b)'],
]);
