<?php

use App\Services\Cms\SiteContent;

function classListPayload(array $items): array
{
    return ['content' => [
        'columns' => [['slot' => 'c1', 'label' => 'Subject'], ['slot' => 'c2', 'label' => 'Book'], ['slot' => 'c3', 'label' => 'Publisher']],
        'note' => '',
        'empty_text' => 'Coming soon.',
        'link_text' => 'View the document',
        'items' => array_map(fn (array $item): array => $item + ['rows' => [], 'note' => '', 'url' => ''], $items),
    ]];
}

it('renders each page with one accordion per class', function (string $path, string $title): void {
    $html = (string) $this->get($path)
        ->assertOk()
        ->assertSee("<title>$title | Max Arthur Macauliffe Public School</title>", false)
        ->assertSee('<link rel="canonical" href="'.url($path).'"', false)
        ->assertSeeInOrder(['Nursery', 'Class 12'])
        ->assertSee('will be added soon')
        ->getContent();

    expect(substr_count($html, '<details class="disclosure-accordion"'))->toBe(14)
        ->and(substr_count($html, '<details class="disclosure-accordion" data-accordion open'))->toBe(1);
})->with([['/fee-structure', 'Fee Structure 2025-26'], ['/book-list', 'Book List 2025-26']]);

it('renames the page everywhere from one field', function (): void {
    $payload = ['content' => ['title' => 'Fee Structure 2026-27'] + config('site.fee_page')];
    actingAsAdmin(createAdmin('editor'))->put(adminUrl('content/fee_page'), $payload)->assertSessionHasNoErrors();

    $this->get('/fee-structure')->assertOk()
        ->assertSee('<title>Fee Structure 2026-27 |', false)
        ->assertSee('<h1>Fee Structure 2026-27</h1>', false)
        ->assertDontSee('Fee Structure 2025-26');
    $this->get('/')->assertSee('>Fee Structure 2026-27</a>', false)->assertDontSee('Fee Structure 2025-26');
    $this->get(adminUrl('content'))->assertSee('Fee Structure 2026-27 page');
});

it('builds each table from the rows of its class', function (): void {
    actingAsAdmin(createAdmin('editor'))->put(adminUrl('content/book_list'), classListPayload([
        ['title' => 'Class 1', 'rows' => [
            ['c1' => 'English', 'c2' => 'Marigold', 'c3' => 'NCERT'],
            ['c1' => '', 'c2' => ' '],
            ['c1' => '<b>Hindi</b>', 'c2' => 'Sarangi', 'c3' => ''],
        ]],
        ['title' => 'Class 2', 'url' => 'https://example.org/books.pdf'],
        ['title' => 'Class 3'],
    ]))->assertSessionHasNoErrors();

    $this->get('/book-list')->assertOk()
        ->assertSee('<td>1.</td><td>English</td><td>Marigold</td><td>NCERT</td></tr>', false)
        ->assertSee('<td>2.</td><td>&lt;b&gt;Hindi&lt;/b&gt;</td><td>Sarangi</td><td>—</td></tr>', false)
        ->assertSee('<a href="https://example.org/books.pdf" target="_blank" rel="noopener noreferrer">View the document', false)
        ->assertSeeInOrder(['Class 3', 'Coming soon.']);
});

/** The form as the browser sends it: one JSON field. */
function packedForm(array $content): string
{
    $pairs = [];
    $walk = function (array $node, string $name) use (&$walk, &$pairs): void {
        foreach ($node as $key => $value) {
            is_array($value) ? $walk($value, $name."[$key]") : $pairs[] = [$name."[$key]", (string) $value];
        }
    };
    $walk($content, 'content');

    return (string) json_encode($pairs);
}

it('saves a list longer than the PHP form field limit, in the order shown', function (): void {
    $row = fn (int $n): array => ['c1' => "Subject $n", 'c2' => "Book $n", 'c3' => ''];
    $content = classListPayload(array_map(fn (int $class): array => ['title' => "Class $class", 'rows' => array_map($row, range(1, 40))], range(1, 14)))['content'];
    $content['items'] = [5 => $content['items'][5], 0 => $content['items'][0]] + $content['items'];

    actingAsAdmin(createAdmin('editor'))->put(adminUrl('content/book_list'), ['content_packed' => packedForm($content)])->assertSessionHasNoErrors();

    $items = app(SiteContent::class)->section('book_list')['items'];
    $saved = $row(40) + array_fill_keys(['c4', 'c5', 'c6', 'c7', 'c8'], '');
    expect($items)->toHaveCount(14)
        ->and(array_column(array_slice($items, 0, 3), 'title'))->toBe(['Class 6', 'Class 1', 'Class 2'])
        ->and($items[13]['rows'])->toHaveCount(40)
        ->and($items[13]['rows'][39])->toBe($saved);
});

it('keeps what was typed and opens the class with an error', function (): void {
    $content = classListPayload([['title' => 'Class 1'], ['title' => 'Class 2', 'rows' => [['c1' => 'Maths typed', 'c2' => str_repeat('x', 300)]]]])['content'];

    $html = (string) actingAsAdmin(createAdmin('editor'))->from(adminUrl('content/book_list/edit'))->followingRedirects()
        ->put(adminUrl('content/book_list'), ['content_packed' => packedForm($content)])
        ->assertOk()->assertSee('value="Maths typed"', false)->assertSee('must not be greater than 255')->getContent();
    preg_match_all('/data-repeater-toggle aria-expanded="(true|false)"/', $html, $open);
    expect(array_slice($open[1], 0, 2))->toBe(['false', 'true']);
});

it('follows the columns the admin chose', function (): void {
    $payload = classListPayload([['title' => 'Class 1', 'rows' => [['c1' => 'English', 'c2' => 'Marigold', 'c4' => '120']]]]);
    $payload['content']['columns'] = [['slot' => 'c4', 'label' => 'Price'], ['slot' => 'c1', 'label' => 'Paper']];
    $editor = createAdmin('editor');
    actingAsAdmin($editor)->put(adminUrl('content/book_list'), $payload)->assertSessionHasNoErrors();

    $this->get('/book-list')->assertOk()
        ->assertSee('<th scope="col">S.No</th><th scope="col">Price</th><th scope="col">Paper</th></tr>', false)
        ->assertSee('<td>1.</td><td>120</td><td>English</td></tr>', false);
    actingAsAdmin($editor)->get(adminUrl('content/book_list/edit'))
        ->assertSeeInOrder(['name="content[items][0][rows][0][c4]"', 'name="content[items][0][rows][0][c1]"'], false)
        ->assertDontSee('name="content[items][0][rows][0][c2]"', false);
});

it('refuses columns that are unknown or used twice', function (array $columns): void {
    $payload = classListPayload([['title' => 'Class 1']]);
    $payload['content']['columns'] = $columns;

    actingAsAdmin(createAdmin('editor'))->put(adminUrl('content/book_list'), $payload)->assertSessionHasErrors();
})->with([
    'none' => [[]],
    'unknown slot' => [[['slot' => 'c99', 'label' => 'A']]],
    'same slot twice' => [[['slot' => 'c1', 'label' => 'A'], ['slot' => 'c1', 'label' => 'B']]],
]);

it('refuses a packed form it cannot read', function (string $packed): void {
    actingAsAdmin(createAdmin('editor'))->put(adminUrl('content/book_list'), ['content_packed' => $packed])->assertStatus(422);
})->with(['not json', '[["other[a]","x"]]', '[["content[a]","x"],["content[a][b]","y"]]', '[["content[a]",["x"]]]']);
