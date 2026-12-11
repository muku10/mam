<?php

it('renders the school objectives page with both lists and the curriculum card', function (): void {
    $this->get('/school-objectives')
        ->assertOk()
        ->assertSee('<title>School Objectives | Max Arthur Macauliffe Public School</title>', false)
        ->assertSee('<link rel="canonical" href="'.url('/school-objectives').'"', false)
        ->assertSee('<strong aria-current="page">School Objectives</strong>', false)
        ->assertSee('<li>To Raise achievement of all students in Academics and sports.</li>', false)
        ->assertSee('class="icon-callout icon-callout-lg"', false)
        ->assertSee('<h2>The Curriculum</h2>', false)
        ->assertSee('id="syllabus"', false)
        ->assertSee('<li>We follow the prescribed syllabus of CBSE.</li>', false);
});

it('sends the strict security headers', function (): void {
    expect($this->get('/school-objectives')->headers->get('Content-Security-Policy'))->toContain("script-src 'self' 'nonce-");
});

it('links School Objectives and Our Syllabus from the menu and footer', function (): void {
    $this->get('/school-objectives')->assertSee('<a href="/school-objectives" class="active" aria-current="page">School Objectives</a>', false);
    $this->get('/')
        ->assertSee('href="/school-objectives"', false)
        ->assertSee('href="/school-objectives#syllabus"', false);
});

it('lets the admin edit a list and hide sections', function (): void {
    $editor = createAdmin('editor');

    actingAsAdmin($editor)->patch(adminUrl('content/objectives_curriculum/visibility'), ['visible' => 0]);
    actingAsAdmin($editor)->put(adminUrl('content/objectives_syllabus'), [
        'is_visible' => '1',
        'content' => [
            'title' => 'Syllabus',
            'points' => "First point\n\n  Second <b>point</b>  \n",
            'image' => 'images/site/syllabus-outdoor.jpg',
            'image_alt' => 'Lesson',
        ],
    ])->assertSessionHasNoErrors();

    $this->get('/school-objectives')
        ->assertOk()
        ->assertDontSee('The Curriculum')
        ->assertSee('<li>First point</li>', false)
        ->assertSee('<li>Second &lt;b&gt;point&lt;/b&gt;</li>', false);
});

it('rejects more than 12 points', function (): void {
    actingAsAdmin(createAdmin('editor'))->put(adminUrl('content/objectives_list'), [
        'is_visible' => '1',
        'content' => [
            'title' => 'Objectives',
            'points' => implode("\n", array_map(fn (int $i): string => "Point $i", range(1, 13))),
            'image' => 'images/site/about.png',
            'image_alt' => 'Children',
        ],
    ])->assertSessionHasErrors('content.points');
});
