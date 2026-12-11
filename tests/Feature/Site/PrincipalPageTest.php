<?php

it('renders the principal message page as a card with its own text', function (): void {
    $this->get('/principal-message')
        ->assertOk()
        ->assertSee('<title>Principal Message | Max Arthur Macauliffe Public School</title>', false)
        ->assertSee('<link rel="canonical" href="'.url('/principal-message').'"', false)
        ->assertSee('<strong aria-current="page">Principal Message</strong>', false)
        ->assertSee('class="grid principal-card"', false)
        ->assertSee('FROM THE DESK OF<br />PRINCIPAL', false)
        ->assertSee('Thank you for choosing Max Arthur Macauliffe Public School');
});

it('keeps the page-only greeting off the homepage', function (): void {
    $this->get('/')
        ->assertOk()
        ->assertSee('FROM THE DESK OF<br />PRINCIPAL', false)
        ->assertDontSee('Thank you for choosing Max Arthur Macauliffe Public School')
        ->assertDontSee('principal-card', false);
});

it('marks the page as current and links to it from the menu', function (): void {
    $this->get('/principal-message')->assertSee('<a href="/principal-message" class="active" aria-current="page">Principal Message</a>', false);
    $this->get('/')->assertSee('href="/principal-message"', false);
});

it('keeps the page message separate from the homepage message', function (): void {
    $editor = createAdmin('editor');

    actingAsAdmin($editor)->put(adminUrl('content/principal_page_message'), [
        'content' => [
            'image' => 'images/site/principal.jpg',
            'image_alt' => 'Principal',
            'kicker' => 'Kicker',
            'title' => "A NEW\nTITLE",
            'paragraphs' => "A **page-only** message.\n\n<script>x</script>",
        ],
    ])->assertSessionHasNoErrors();

    $this->get('/principal-message')
        ->assertOk()
        ->assertSee('A NEW<br />TITLE', false)
        ->assertSee('A <strong>page-only</strong> message.', false)
        ->assertDontSee('<script>x</script>', false)
        ->assertDontSee('Thank you for choosing');

    // Homepage block keeps its own text, and hiding it there leaves the page alone.
    $this->get('/')->assertSee('FROM THE DESK OF<br />PRINCIPAL', false)->assertDontSee('page-only');

    actingAsAdmin($editor)->patch(adminUrl('content/principal/visibility'), ['visible' => 0]);
    $this->get('/')->assertDontSee('FROM THE DESK OF<br />PRINCIPAL', false);
    $this->get('/principal-message')->assertSee('A <strong>page-only</strong> message.', false);
});

it('sends the strict security headers', function (): void {
    expect($this->get('/principal-message')->headers->get('Content-Security-Policy'))->toContain("script-src 'self' 'nonce-");
});
