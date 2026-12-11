<?php

use App\Models\NewsletterSubscriber;
use App\Models\SiteSection;
use App\Support\RichText;

it('renders the about page with its own title, canonical URL and breadcrumb', function (): void {
    $this->get('/about')
        ->assertOk()
        ->assertSee('<title>About School | Max Arthur Macauliffe Public School</title>', false)
        ->assertSee('<link rel="canonical" href="'.url('/about').'"', false)
        ->assertSee('aria-label="Breadcrumb"', false)
        ->assertSee('HISTORY')
        ->assertSee('OUR EDUCATION SYSTEM')
        ->assertSee('<strong>S. Davinder Singh s/o S. Jagir Singh</strong>', false);
});

it('sends the same security headers as the homepage', function (): void {
    $response = $this->get('/about');

    expect($response->headers->get('Content-Security-Policy'))->toContain("script-src 'self' 'nonce-")
        ->and($response->headers->get('X-Frame-Options'))->toBe('DENY')
        ->and($response->headers->get('X-Content-Type-Options'))->toBe('nosniff');
});

it('marks About School as the current page in the menu', function (): void {
    $this->get('/about')->assertSee('<a href="/about" class="active" aria-current="page">About School</a>', false);
    $this->get('/')->assertDontSee('aria-current="page">About School', false);
});

it('links to the about page from the navigation and footer', function (): void {
    $this->get('/')->assertSee('href="/about"', false);
});

it('shows admin edits and hides sections that are switched off', function (): void {
    $editor = createAdmin('editor');

    actingAsAdmin($editor)->patch(adminUrl('content/about_education/visibility'), ['visible' => 0]);
    $this->get('/about')->assertOk()->assertDontSee('OUR EDUCATION SYSTEM')->assertSee('HISTORY');

    actingAsAdmin($editor)->put(adminUrl('content/about_history'), [
        'is_visible' => '1',
        'content' => [
            'title' => 'OUR STORY',
            'paragraphs' => "First **bold** part.\n\nSecond <script>alert(1)</script> part.",
            'image' => 'images/site/about-history.jpg',
            'image_alt' => 'Building',
        ],
    ])->assertSessionHasNoErrors();

    expect(SiteSection::where('key', 'about_history')->first()->content['paragraphs'])->toHaveCount(2);

    $this->get('/about')
        ->assertSee('OUR STORY')
        ->assertSee('First <strong>bold</strong> part.', false)
        ->assertSee('&lt;script&gt;alert(1)&lt;/script&gt;', false)
        ->assertDontSee('<script>alert(1)</script>', false);
});

it('only turns **text** into <strong> and escapes everything else', function (string $input, string $expected): void {
    expect(RichText::inline($input))->toBe($expected);
})->with([
    ['plain', 'plain'],
    ['a **b** c', 'a <strong>b</strong> c'],
    ['<b onmouseover=x>hi</b>', '&lt;b onmouseover=x&gt;hi&lt;/b&gt;'],
    ['**<img src=x onerror=alert(1)>**', '<strong>&lt;img src=x onerror=alert(1)&gt;</strong>'],
    ['un**closed', 'un**closed'],
    ['"quotes" & ampersands', '"quotes" &amp; ampersands'],   // quotes are safe in text content
]);

it('returns newsletter subscribers to the page they subscribed from', function (): void {
    $this->from('/about')
        ->post('/newsletter', ['email' => 'parent@example.org', 'form_token' => humanFormToken()])
        ->assertRedirect(url('/about').'#footer');

    expect(NewsletterSubscriber::count())->toBe(1);
});

it('never redirects newsletter subscribers off-site or into the admin panel', function (string $from): void {
    $this->from($from)
        ->post('/newsletter', ['email' => 'parent@example.org', 'form_token' => humanFormToken()])
        ->assertRedirect(route('home').'#footer');
})->with(['https://evil.example/phish', '//evil.example', 'http://localhost/panel-test/dashboard']);

it('treats a non-URL referrer as a path on this site', function (): void {
    $location = $this->from('javascript:alert(1)')
        ->post('/newsletter', ['email' => 'parent@example.org', 'form_token' => humanFormToken()])
        ->headers->get('Location');

    expect($location)->toStartWith('http://localhost/');
});
