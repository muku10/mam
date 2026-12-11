<?php

use App\Models\NewsletterSubscriber;
use App\Models\SiteSection;

it('renders the inspiration page with its own title, canonical URL and breadcrumb', function (): void {
    $this->get('/inspiration')
        ->assertOk()
        ->assertSee('<title>Our Inspiration | Max Arthur Macauliffe Public School</title>', false)
        ->assertSee('<link rel="canonical" href="'.url('/inspiration').'"', false)
        ->assertSee('<strong aria-current="page">Our Inspiration</strong>', false)
        ->assertSee('<strong>Translator of Sikh Scriptures:-</strong>', false)
        ->assertSee('<strong>Place of Honour:-</strong>', false)
        ->assertSee('images/site/macauliffe-portrait.jpg', false);
});

it('sends the strict security headers', function (): void {
    $response = $this->get('/inspiration');

    expect($response->headers->get('Content-Security-Policy'))->toContain("script-src 'self' 'nonce-")
        ->and($response->headers->get('X-Frame-Options'))->toBe('DENY');
});

it('marks Our Inspiration as the current page and links to it site-wide', function (): void {
    $this->get('/inspiration')->assertSee('<a href="/inspiration" class="active" aria-current="page">Our Inspiration</a>', false);
    $this->get('/')->assertSee('href="/inspiration"', false)->assertDontSee('aria-current="page">Our Inspiration', false);
});

it('shows admin edits and escapes everything except **bold**', function (): void {
    actingAsAdmin(createAdmin('editor'))->put(adminUrl('content/inspiration_profile'), [
        'is_visible' => '1',
        'content' => [
            'title' => 'The man behind our name',
            'paragraphs' => "A **bold** start.\n\n<img src=x onerror=alert(1)>",
            'image' => 'images/site/macauliffe-portrait.jpg',
            'image_alt' => 'Portrait',
        ],
    ])->assertSessionHasNoErrors();

    expect(SiteSection::where('key', 'inspiration_profile')->first()->content['paragraphs'])->toHaveCount(2);

    $this->get('/inspiration')
        ->assertSee('The man behind our name')
        ->assertSee('A <strong>bold</strong> start.', false)
        ->assertDontSee('<img src=x', false);
});

it('lists the page in the admin with a view link', function (): void {
    $viewer = createAdmin('viewer');

    actingAsAdmin($viewer)->get(adminUrl('content'))
        ->assertOk()
        ->assertSee('Our Inspiration page')
        ->assertSee('href="'.route('inspiration').'"', false);

    actingAsAdmin($viewer)->get(adminUrl('content/inspiration_profile/edit'))
        ->assertOk()
        ->assertSee('href="'.route('inspiration').'"', false);
});

it('returns newsletter subscribers to the inspiration page', function (): void {
    $this->from('/inspiration')
        ->post('/newsletter', ['email' => 'parent@example.org', 'form_token' => humanFormToken()])
        ->assertRedirect(url('/inspiration').'#footer');

    expect(NewsletterSubscriber::count())->toBe(1);
});
