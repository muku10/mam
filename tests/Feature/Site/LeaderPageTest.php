<?php

use App\Models\SiteSection;

it('renders the visionary leader page', function (): void {
    $this->get('/visionary-leader')
        ->assertOk()
        ->assertSee('<title>Our Visionary Leader | Max Arthur Macauliffe Public School</title>', false)
        ->assertSee('<link rel="canonical" href="'.url('/visionary-leader').'"', false)
        ->assertSee('<strong aria-current="page">Our Visionary Leader</strong>', false)
        ->assertSee('Late. S. Jagir Singh')
        ->assertSee('27 June 1913 To 16 Feb 2004')
        ->assertSee('class="quote-box"', false)
        ->assertSee('A Pray for all')
        ->assertSee('images/site/leader-jagir-singh.jpg', false);
});

it('sends the strict security headers', function (): void {
    expect($this->get('/visionary-leader')->headers->get('Content-Security-Policy'))->toContain("script-src 'self' 'nonce-");
});

it('marks the leader page as current and links to it from the menu', function (): void {
    $this->get('/visionary-leader')->assertSee('<a href="/visionary-leader" class="active" aria-current="page">Our Visionary Leader</a>', false);
    $this->get('/')->assertSee('href="/visionary-leader"', false);
});

it('hides the prayer card and the empty quote box when the admin switches them off', function (): void {
    $editor = createAdmin('editor');

    actingAsAdmin($editor)->patch(adminUrl('content/leader_prayer/visibility'), ['visible' => 0]);

    actingAsAdmin($editor)->put(adminUrl('content/leader_profile'), [
        'content' => [
            'image' => 'images/site/leader-jagir-singh.jpg',
            'image_alt' => 'Founder',
            'name' => 'Founder <b>name</b>',
            'dates' => '',
            'title' => 'Hello',
            'intro' => '',
            'quote' => '',
            'paragraphs' => "One **bold** line.\n\nTwo.",
        ],
    ])->assertSessionHasNoErrors();

    expect(SiteSection::where('key', 'leader_profile')->first()->content)
        ->intro->toBe([])
        ->quote->toBe('');

    $this->get('/visionary-leader')
        ->assertOk()
        ->assertDontSee('A Pray for all')
        ->assertDontSee('class="quote-box"', false)
        ->assertSee('Founder &lt;b&gt;name&lt;/b&gt;', false)
        ->assertSee('One <strong>bold</strong> line.', false);
});

it('lists the page in the admin with a view link', function (): void {
    actingAsAdmin(createAdmin('viewer'))->get(adminUrl('content'))
        ->assertOk()
        ->assertSee('Our Visionary Leader page')
        ->assertSee('href="'.route('leader').'"', false);
});
