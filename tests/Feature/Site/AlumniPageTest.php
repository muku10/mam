<?php

it('renders the alumni page with one card per alumnus', function (): void {
    $response = $this->get('/alumni')
        ->assertOk()
        ->assertSee('<title>Alumni | Max Arthur Macauliffe Public School</title>', false)
        ->assertSee('<link rel="canonical" href="'.url('/alumni').'"', false)
        ->assertSee('class="page-hero page-hero-short"', false)
        ->assertSee('<ul class="people-grid" aria-label="Alumni achievements">', false)
        ->assertSee('alt="Mehranjit Singh"', false)
        ->assertSee('<h2>Ritesh Singh</h2>', false)
        ->assertSee('<p>Final year B.Tech, NIT Jalandhar</p>', false);

    expect(substr_count($response->getContent(), 'class="person-card"'))->toBe(4);
});

it('sends the strict security headers', function (): void {
    expect($this->get('/alumni')->headers->get('Content-Security-Policy'))->toContain("script-src 'self' 'nonce-");
});

it('links Alumni from the School menu', function (): void {
    $this->get('/alumni')->assertSee('<a href="/alumni" class="active" aria-current="page">Alumni</a>', false);
    $this->get('/')->assertSee('href="/alumni"', false);
});

it('lets the admin add alumni, with an optional line and a library photo', function (): void {
    actingAsAdmin(createAdmin('editor'))->put(adminUrl('content/alumni_list'), [
        'content' => ['people' => [
            'a' => ['photo' => 'images/site/principal.jpg', 'name' => 'A <b>Student</b>', 'text' => ''],
            'b' => ['photo' => 'images/site/gallery-1.jpg', 'name' => 'Second', 'text' => 'IIT Delhi'],
        ]],
    ])->assertSessionHasNoErrors();

    $response = $this->get('/alumni')
        ->assertOk()
        ->assertSee('<h2>A &lt;b&gt;Student&lt;/b&gt;</h2>', false)
        ->assertSee('<p>IIT Delhi</p>', false)
        ->assertDontSee('Mehranjit Singh');

    expect(substr_count($response->getContent(), 'class="person-card"'))->toBe(2);
});

it('requires a name and a photo for every card', function (): void {
    actingAsAdmin(createAdmin('editor'))->put(adminUrl('content/alumni_list'), [
        'content' => ['people' => ['a' => ['photo' => '', 'name' => '', 'text' => 'x']]],
    ])->assertSessionHasErrors(['content.people.a.name', 'content.people.a.photo']);
});
