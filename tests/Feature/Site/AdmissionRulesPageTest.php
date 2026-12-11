<?php

it('renders the admission rules page with numbered sections and both list styles', function (): void {
    $this->get('/admission-rules')
        ->assertOk()
        ->assertSee('<title>Admission Rules | Max Arthur Macauliffe Public School</title>', false)
        ->assertSee('<link rel="canonical" href="'.url('/admission-rules').'"', false)
        ->assertSee('class="page-hero page-hero-short"', false)
        ->assertSee('<strong aria-current="page">Admission Rules</strong>', false)
        ->assertSee('<h2 id="academics">1. ACADEMICS :</h2>', false)
        ->assertSee('<h2 id="admission-regulations">2. ADMISSION REGULATIONS :</h2>', false)
        ->assertSee('<h2 id="documents-required-at-the-time-of-admission">3. DOCUMENTS REQUIRED AT THE TIME OF ADMISSION :</h2>', false)
        ->assertSee('Regional &amp; National language', false)
        ->assertSee('<ul class="doc-list doc-list-bullets">', false)
        ->assertSee('<ol class="doc-list doc-list-letters" type="A">', false)
        ->assertSee('<li>Original Birth Certificate</li>', false);
});

it('sends the strict security headers', function (): void {
    expect($this->get('/admission-rules')->headers->get('Content-Security-Policy'))->toContain("script-src 'self' 'nonce-");
});

it('links Admission Rules from the menu and footer', function (): void {
    $this->get('/admission-rules')->assertSee('<a href="/admission-rules" class="active" aria-current="page">Admission Rules</a>', false);
    expect(substr_count($this->get('/')->getContent(), 'href="/admission-rules"'))->toBeGreaterThanOrEqual(2);
});

it('lets the admin add, reorder and restyle sections', function (): void {
    actingAsAdmin(createAdmin('editor'))->put(adminUrl('content/admission_rules'), [
        'content' => ['sections' => [
            'b' => ['title' => 'Fees', 'text' => '', 'list_style' => 'numbers', 'points' => "Pay by the **10th**\n<script>x</script>"],
            'a' => ['title' => 'Uniform', 'text' => "First para.\n\nSecond para.", 'list_style' => 'bullets', 'points' => ''],
        ]],
    ])->assertSessionHasNoErrors();

    $this->get('/admission-rules')
        ->assertOk()
        ->assertSee('<h2 id="fees">1. Fees :</h2>', false)
        ->assertSee('<ol class="doc-list doc-list-numbers" type="1">', false)
        ->assertSee('<li>Pay by the <strong>10th</strong></li>', false)
        ->assertSee('&lt;script&gt;x&lt;/script&gt;', false)
        ->assertSee('<h2 id="uniform">2. Uniform :</h2>', false)
        ->assertSee('<p>Second para.</p>', false)
        ->assertDontSee('ACADEMICS');
});

it('rejects an unknown list style and an empty page', function (array $sections, string $error): void {
    actingAsAdmin(createAdmin('editor'))->put(adminUrl('content/admission_rules'), ['content' => ['sections' => $sections]])
        ->assertSessionHasErrors($error);
})->with([
    'bad style' => [['a' => ['title' => 'X', 'text' => '', 'list_style' => 'roman', 'points' => 'One']], 'content.sections.a.list_style'],
    'no sections' => [[], 'content.sections'],
]);
