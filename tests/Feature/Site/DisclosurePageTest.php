<?php

it('renders the disclosure page with every table', function (): void {
    $this->get('/mandatory-public-disclosure')
        ->assertOk()
        ->assertSee('<title>Mandatory Public Disclosure | Max Arthur Macauliffe Public School</title>', false)
        ->assertSee('<link rel="canonical" href="'.url('/mandatory-public-disclosure').'"', false)
        ->assertSeeInOrder(['A – General Information', '1630775', 'B – Documents and Information', 'C – Result and Academic', 'Result Class X', 'Result Class XII', 'D – Staff (Teaching)', 'E – School Infrastructure'])
        ->assertSee('<a href="mailto:samrala.mam@gmail.com">samrala.mam@gmail.com', false)
        ->assertSee('<td>PGT</td><td>40</td>', false)
        ->assertSee('<td>Chemistry</td><td>174.28</td>', false);
});

it('links the page from the top bar', function (): void {
    $this->get('/mandatory-public-disclosure')
        ->assertSee('<a href="/mandatory-public-disclosure" class="active" aria-current="page">Mandatory Public Disclosure</a>', false);
});

it('shows a link, text or dash depending on what the admin filled in', function (): void {
    actingAsAdmin(createAdmin('editor'))->put(adminUrl('content/disclosure_documents'), ['content' => [
        'heading' => 'B – Documents',
        'rows' => [
            ['label' => 'Fire certificate', 'value' => '', 'url' => 'https://example.org/fire.pdf'],
            ['label' => '<b>NOC</b>', 'value' => 'Not applicable', 'url' => ''],
            ['label' => 'SMC list', 'value' => '', 'url' => ''],
        ],
    ]])->assertSessionHasNoErrors();

    $html = (string) preg_replace('/\s+/', ' ', (string) $this->get('/mandatory-public-disclosure')->assertOk()->getContent());

    expect($html)->toContain('<a href="https://example.org/fire.pdf" target="_blank" rel="noopener noreferrer">View<span class="sr-only"> Fire certificate</span>')
        ->toMatch('#&lt;b&gt;NOC&lt;/b&gt;</td> <td>\s*Not applicable\s*</td>#')
        ->toMatch('#SMC list</td> <td>\s*—\s*</td>#');
});

it('rejects unsafe document links', function (): void {
    actingAsAdmin(createAdmin('editor'))->put(adminUrl('content/disclosure_documents'), ['content' => [
        'heading' => 'B', 'rows' => [['label' => 'NOC', 'value' => '', 'url' => 'javascript:alert(1)']],
    ]])->assertSessionHasErrors('content.rows.0.url');
});
