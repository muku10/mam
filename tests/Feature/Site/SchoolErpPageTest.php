<?php

it('renders the School ERP page with every section', function (): void {
    $this->get('/school-erp-software')
        ->assertOk()
        ->assertSee('<title>School ERP Software | Max Arthur Macauliffe Public School</title>', false)
        ->assertSee('<link rel="canonical" href="'.url('/school-erp-software').'"', false)
        ->assertSeeInOrder(['Affiliated to CBSE', '1000+', 'System Overview', 'Parent Portal', 'Enterprise Management', 'Bus Location Tracking', 'Unified Digital Ecosystem', 'Frequently Asked Questions'])
        ->assertSee('<a class="erp-action" href="/online-registration">', false)
        ->assertDontSee('style="', false);
});

it('links the page from the top bar and the mobile menu', function (): void {
    $html = (string) $this->get('/school-erp-software')->getContent();

    expect(substr_count($html, 'href="/school-erp-software"'))->toBe(2);
});

it('lets the admin edit the questions, escaped, and hide a section', function (): void {
    $editor = createAdmin('editor');
    actingAsAdmin($editor)->put(adminUrl('content/erp_faq'), ['is_visible' => '1', 'content' => [
        'eyebrow' => 'FAQ', 'title' => 'Questions', 'text' => 'Intro',
        'items' => [['question' => 'Is it <b>free</b>?', 'answer' => 'Yes.'], ['question' => 'Second?', 'answer' => 'No.']],
    ]])->assertSessionHasNoErrors();
    actingAsAdmin($editor)->patch(adminUrl('content/erp_stats/visibility'), ['visible' => 0])->assertRedirect();

    $this->get('/school-erp-software')
        ->assertOk()
        ->assertSee('<details open><summary>Is it &lt;b&gt;free&lt;/b&gt;?</summary><p>Yes.</p></details>', false)
        ->assertSee('<details><summary>Second?</summary>', false)
        ->assertDontSee('1000+');
});
