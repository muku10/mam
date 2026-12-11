<?php

it('renders the vision & mission page', function (): void {
    $this->get('/vision-mission')
        ->assertOk()
        ->assertSee('<title>Our Vision &amp; Mission | Max Arthur Macauliffe Public School</title>', false)
        ->assertSee('<link rel="canonical" href="'.url('/vision-mission').'"', false)
        ->assertSee('<strong aria-current="page">Our Vision &amp; Mission</strong>', false)
        ->assertSee('Our Vision-Focusing Future')
        ->assertSee('<p class="highlight">To create new benchmarks', false)
        ->assertSee('<p class="highlight highlight-gold">Enjoy the pleasure of winning', false)
        ->assertSee('class="split-row reverse"', false);
});

it('sends the strict security headers', function (): void {
    expect($this->get('/vision-mission')->headers->get('Content-Security-Policy'))->toContain("script-src 'self' 'nonce-");
});

it('marks the page as current and links to it from the menu', function (): void {
    $this->get('/vision-mission')->assertSee('<a href="/vision-mission" class="active" aria-current="page">Our Vision &amp; Mission</a>', false);
    $this->get('/')->assertSee('href="/vision-mission"', false);
});

it('lets the admin hide the mission, drop the highlight and edit the vision', function (): void {
    $editor = createAdmin('editor');

    actingAsAdmin($editor)->patch(adminUrl('content/mission_statement/visibility'), ['visible' => 0]);
    actingAsAdmin($editor)->put(adminUrl('content/vision_statement'), [
        'is_visible' => '1',
        'content' => [
            'title' => 'Looking ahead',
            'highlight' => '',
            'paragraphs' => "A **bold** aim.\n\n<script>x</script>",
            'image' => 'images/site/vision-students.jpg',
            'image_alt' => 'Students',
        ],
    ])->assertSessionHasNoErrors();

    $this->get('/vision-mission')
        ->assertOk()
        ->assertSee('Looking ahead')
        ->assertSee('A <strong>bold</strong> aim.', false)
        ->assertDontSee('<script>x</script>', false)
        ->assertDontSee('class="highlight', false)
        ->assertDontSee('Our Mission');
});

it('lists the page in the admin with a view link', function (): void {
    actingAsAdmin(createAdmin('viewer'))->get(adminUrl('content'))
        ->assertOk()
        ->assertSee('Our Vision &amp; Mission page', false)
        ->assertSee('href="'.route('vision').'"', false);
});

it('escapes page titles exactly once, including admin-edited ones', function (): void {
    actingAsAdmin(createAdmin('editor'))->put(adminUrl('content/vision_page'), [
        'content' => [
            'title' => 'Vision "&" <Mission>',
            'meta_description' => 'Tom\'s <b>page</b>',
            'image' => 'images/site/about-hero.jpg',
            'image_alt' => 'Students',
        ],
    ])->assertSessionHasNoErrors();

    $this->get('/vision-mission')
        ->assertSee('<title>Vision &quot;&amp;&quot; &lt;Mission&gt; | Max Arthur Macauliffe Public School</title>', false)
        ->assertSee('<meta name="description" content="Tom&#039;s &lt;b&gt;page&lt;/b&gt;" />', false)
        ->assertDontSee('&amp;amp;', false)
        ->assertDontSee('<Mission>', false);
});
