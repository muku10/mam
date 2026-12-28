<?php

use App\Models\SiteSection;
use App\Services\Cms\SiteContent;
use App\Services\Cms\SiteImageStore;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Spatie\Activitylog\Models\Activity;

/** Must match config/cms.php (checked by the first test below). */
const CMS_SECTIONS = ['hero', 'about', 'academics', 'campus', 'news', 'principal', 'birthdays', 'gallery', 'admission', 'about_page', 'about_history', 'about_education', 'inspiration_page', 'inspiration_profile', 'leader_page', 'leader_profile', 'leader_prayer', 'vision_page', 'vision_statement', 'mission_statement', 'principal_page', 'principal_page_message', 'objectives_page', 'objectives_list', 'objectives_curriculum', 'objectives_syllabus', 'admission_rules_page', 'admission_rules', 'app_assistance_page', 'app_assistance_guide', 'alumni_page', 'alumni_list', 'gallery_page', 'gallery_intro', 'contact_page', 'resume_page', 'registration_page', 'disclosure_page', 'disclosure_general', 'disclosure_documents', 'disclosure_academic', 'disclosure_class_x', 'disclosure_class_xii', 'disclosure_staff', 'disclosure_infrastructure', 'fee_page', 'fee_list', 'book_page', 'book_list', 'erp_page', 'erp_intro', 'erp_stats', 'erp_overview', 'erp_parents', 'erp_operations', 'erp_modules', 'erp_ecosystem', 'erp_faq', 'topbar', 'navigation', 'contact', 'social', 'footer', 'seo'];

it('covers every CMS section in the dataset', function (): void {
    expect(array_keys(config('cms.sections')))->toBe(CMS_SECTIONS);
});

/** Current merged content of a section, as the edit form would submit it. */
function heroPayload(array $overrides = []): array
{
    $hero = config('site.hero');

    return array_replace_recursive([
        'is_visible' => '1',
        'content' => [
            'image' => $hero['image'],
            'image_alt' => $hero['image_alt'],
            'title' => implode("\n", $hero['title']),
            'text' => $hero['text'],
            'crest_alt' => $hero['crest_alt'],
            'cta' => $hero['cta'],
        ],
    ], $overrides);
}

function galleryPayload(array $images): array
{
    $gallery = config('site.gallery');

    return ['is_visible' => '1', 'content' => [
        'eyebrow' => $gallery['eyebrow'],
        'title' => implode("\n", $gallery['title']),
        'text' => $gallery['text'],
        'cta' => $gallery['cta'],
        'images' => $images,
    ]];
}

it('requires sign-in for every content route', function (): void {
    $this->get(adminUrl('content'))->assertRedirect(route('admin.login'));
    $this->put(adminUrl('content/hero'), heroPayload())->assertRedirect(route('admin.login'));
    expect(SiteSection::count())->toBe(0);
});

it('lets every role view content but only editors and super admins change it', function (): void {
    $viewer = createAdmin('viewer');
    actingAsAdmin($viewer)->get(adminUrl('content'))->assertOk()->assertSee('Homepage');
    actingAsAdmin($viewer)->get(adminUrl('content/page/page'))->assertOk()->assertSee('Hero banner');
    actingAsAdmin($viewer)->get(adminUrl('content/hero/edit'))->assertOk()->assertSee('read-only');
    actingAsAdmin($viewer)->put(adminUrl('content/hero'), heroPayload())->assertForbidden();
    actingAsAdmin($viewer)->patch(adminUrl('content/hero/visibility'), ['visible' => 0])->assertForbidden();
    expect(SiteSection::count())->toBe(0);

    $this->flushSession();
    actingAsAdmin(createAdmin('editor'))->put(adminUrl('content/hero'), heroPayload())->assertRedirect(adminUrl('content/hero/edit'));
    $this->flushSession();
    actingAsAdmin(createAdmin('super-admin'))->put(adminUrl('content/hero'), heroPayload())->assertRedirect(adminUrl('content/hero/edit'));
});

it('returns 404 for unknown sections', function (): void {
    $editor = createAdmin('editor');
    actingAsAdmin($editor)->get(adminUrl('content/nope/edit'))->assertNotFound();
    actingAsAdmin($editor)->put(adminUrl('content/nope'), heroPayload())->assertNotFound();
});

it('publishes edited text to the homepage and audits it', function (): void {
    $this->get('/')->assertSee('Learning with');

    actingAsAdmin($editor = createAdmin('editor'))
        ->put(adminUrl('content/hero'), heroPayload(['content' => ['title' => "Admissions open\nfor 2027", 'text' => 'Visit us <b>today</b>.']]))
        ->assertSessionHasNoErrors();

    expect(SiteSection::where('key', 'hero')->first()->content['title'])->toBe(['Admissions open', 'for 2027']);

    $this->get('/')
        ->assertSee('Admissions open<br />for 2027', false)
        ->assertSee('Visit us &lt;b&gt;today&lt;/b&gt;.', false)   // escaped, never rendered as HTML
        ->assertDontSee('Learning with');

    $activity = Activity::where('event', 'content.updated')->latest('id')->first();
    expect($activity->causer_id)->toBe($editor->id)
        ->and($activity->properties['changed_fields'])->toContain('title', 'text');
});

it('hides and shows a section', function (): void {
    $editor = createAdmin('editor');
    $this->get('/')->assertSee('id="news"', false);

    actingAsAdmin($editor)->patch(adminUrl('content/news/visibility'), ['visible' => 0])->assertRedirect();
    $this->get('/')->assertOk()->assertDontSee('id="news"', false);

    actingAsAdmin($editor)->patch(adminUrl('content/news/visibility'), ['visible' => 1]);
    $this->get('/')->assertSee('id="news"', false);
});

it('does not allow hiding site-wide sections', function (): void {
    actingAsAdmin(createAdmin('editor'))->patch(adminUrl('content/footer/visibility'), ['visible' => 0])->assertNotFound();
});

it('rejects dangerous links', function (string $link): void {
    actingAsAdmin(createAdmin('editor'))
        ->put(adminUrl('content/hero'), heroPayload(['content' => ['cta' => ['url' => $link]]]))
        ->assertSessionHasErrors('content.cta.url');

    expect(SiteSection::count())->toBe(0);
})->with(['javascript:alert(1)', 'JaVaScRiPt:alert(1)', 'data:text/html,<script>', '//evil.example', '/\\evil.example', 'vbscript:x', 'https://']);

it('accepts normal links', function (string $link): void {
    actingAsAdmin(createAdmin('editor'))
        ->put(adminUrl('content/hero'), heroPayload(['content' => ['cta' => ['url' => $link]]]))
        ->assertSessionHasNoErrors();
})->with(['#', '#admission', '/admissions', 'https://example.org/apply?x=1', 'mailto:office@example.org', 'tel:+91 1628 263853']);

it('only accepts known image paths for the current image', function (string $path): void {
    actingAsAdmin(createAdmin('editor'))
        ->put(adminUrl('content/hero'), heroPayload(['content' => ['image' => $path]]))
        ->assertSessionHasErrors('content.image');
})->with(['../.env', 'images/site/../../.env', 'https://evil.example/x.jpg', 'images/site/missing.jpg', 'index.php', 'storage/cms/x.php']);

it('re-encodes uploaded images and stores them under a random name', function (): void {
    Storage::fake('public');

    actingAsAdmin(createAdmin('editor'))
        ->put(adminUrl('content/hero'), heroPayload(['files' => ['image' => UploadedFile::fake()->image('My Photo.png', 3000, 1500)]]))
        ->assertSessionHasNoErrors();

    $path = SiteSection::where('key', 'hero')->first()->content['image'];
    expect($path)->toMatch('#^storage/cms/[a-z0-9]{40}\.webp$#');

    $stored = Storage::disk('public')->path(substr($path, strlen('storage/')));
    [$width, $height] = getimagesize($stored);
    expect([$width, $height])->toBe([2400, 1200]);   // resized to the configured maximum

    $this->get('/')->assertSee($path);
});

it('rejects SVG, non-image and oversized uploads', function (UploadedFile $file): void {
    Storage::fake('public');

    actingAsAdmin(createAdmin('editor'))
        ->put(adminUrl('content/hero'), heroPayload(['files' => ['image' => $file]]))
        ->assertSessionHasErrors('files.image');

    expect(Storage::disk('public')->allFiles())->toBe([]);
})->with([
    'svg' => fn () => UploadedFile::fake()->createWithContent('x.svg', '<svg xmlns="http://www.w3.org/2000/svg"><script>alert(1)</script></svg>'),
    'php disguised as jpg' => fn () => UploadedFile::fake()->createWithContent('x.jpg', '<?php echo 1;'),
    'too large' => fn () => UploadedFile::fake()->image('big.jpg')->size(9000),
]);

it('deletes a replaced upload nothing else uses', function (): void {
    Storage::fake('public');
    $editor = createAdmin('editor');

    actingAsAdmin($editor)->put(adminUrl('content/hero'), heroPayload(['files' => ['image' => UploadedFile::fake()->image('a.jpg', 100, 100)]]));
    $first = SiteSection::where('key', 'hero')->first()->content['image'];

    actingAsAdmin($editor)->put(adminUrl('content/hero'), heroPayload(['files' => ['image' => UploadedFile::fake()->image('b.jpg', 100, 100)]]));
    $second = SiteSection::where('key', 'hero')->first()->content['image'];

    expect(Storage::disk('public')->exists(substr($first, 8)))->toBeFalse()
        ->and(Storage::disk('public')->exists(substr($second, 8)))->toBeTrue()
        ->and(app(SiteImageStore::class)->library(app(SiteContent::class)->uploadsInUse())['uploads'])->toBe([$second]);
});

it('reuses an upload on another page and keeps it while any page uses it', function (): void {
    Storage::fake('public');
    $editor = createAdmin('editor');

    actingAsAdmin($editor)->put(adminUrl('content/hero'), heroPayload(['files' => ['image' => UploadedFile::fake()->image('a.jpg', 100, 100)]]));
    $shared = SiteSection::where('key', 'hero')->first()->content['image'];

    // The upload is offered in the library of another section...
    actingAsAdmin($editor)->get(adminUrl('content/about_history/edit'))->assertSee('data-media-pick="'.$shared.'"', false);

    // ...and can be picked there.
    actingAsAdmin($editor)->put(adminUrl('content/about_history'), [
        'is_visible' => '1',
        'content' => ['title' => 'HISTORY', 'paragraphs' => 'Text.', 'image' => $shared, 'image_alt' => 'Photo'],
    ])->assertSessionHasNoErrors();

    // Replacing it on the homepage keeps the file: About still uses it.
    actingAsAdmin($editor)->put(adminUrl('content/hero'), heroPayload(['files' => ['image' => UploadedFile::fake()->image('b.jpg', 100, 100)]]));
    expect(Storage::disk('public')->exists(substr($shared, 8)))->toBeTrue();

    // Resetting About leaves it unused, so it is deleted.
    actingAsAdmin($editor, passwordConfirmed: true)->delete(adminUrl('content/about_history'));
    expect(Storage::disk('public')->exists(substr($shared, 8)))->toBeFalse();
});
it('offers the image library to editors only', function (): void {
    actingAsAdmin(createAdmin('editor'))->get(adminUrl('content/about_history/edit'))
        ->assertOk()
        ->assertSee('data-media-dialog', false)
        ->assertSee('data-media-open', false)
        ->assertSee('data-media-pick="images/site/about-history.jpg"', false)
        ->assertSee('data-media-pick="images/site/icon-book.svg"', false);

    $this->flushSession();
    actingAsAdmin(createAdmin('viewer'))->get(adminUrl('content/about_history/edit'))
        ->assertOk()
        ->assertDontSee('data-media-dialog', false)
        ->assertDontSee('data-media-open', false);
});

it('saves an image picked from the library and rejects paths outside it', function (string $path, bool $ok): void {
    $editor = createAdmin('editor');
    $payload = [
        'is_visible' => '1',
        'content' => ['title' => 'HISTORY', 'paragraphs' => 'Text.', 'image' => $path, 'image_alt' => 'Photo'],
    ];

    $response = actingAsAdmin($editor)->put(adminUrl('content/about_history'), $payload);

    if ($ok) {
        $response->assertSessionHasNoErrors();
        expect(SiteSection::where('key', 'about_history')->first()->content['image'])->toBe($path);
    } else {
        $response->assertSessionHasErrors('content.image');
    }
})->with([
    'bundled photo' => ['images/site/gallery-2.jpg', true],
    'bundled icon' => ['images/site/icon-book.svg', true],
    'missing file' => ['images/site/nope.jpg', false],
    'traversal' => ['images/site/../../.env', false],
    'outside library' => ['build/manifest.json', false],
    'remote url' => ['https://evil.test/x.jpg', false],
]);

it('sweeps leftover uploads with the prune command', function (): void {
    Storage::fake('public');
    $editor = createAdmin('editor');

    actingAsAdmin($editor)->put(adminUrl('content/hero'), heroPayload(['files' => ['image' => UploadedFile::fake()->image('a.jpg', 100, 100)]]));
    $used = SiteSection::where('key', 'hero')->first()->content['image'];
    Storage::disk('public')->put('cms/leftover.jpg', 'x');   // e.g. a save that failed after upload

    $this->artisan('cms:prune-uploads --dry-run')->expectsOutputToContain('1 unused upload(s). Nothing deleted.')->assertSuccessful();
    expect(Storage::disk('public')->exists('cms/leftover.jpg'))->toBeTrue();

    $this->artisan('cms:prune-uploads')->expectsOutputToContain('1 unused upload(s) deleted.')->assertSuccessful();
    expect(Storage::disk('public')->exists('cms/leftover.jpg'))->toBeFalse()
        ->and(Storage::disk('public')->exists(substr($used, 8)))->toBeTrue();
});
it('adds, reorders and removes repeater rows', function (): void {
    Storage::fake('public');

    actingAsAdmin(createAdmin('editor'))->put(adminUrl('content/gallery'), galleryPayload([
        'n2' => ['src' => 'images/site/gallery-2.jpg', 'alt' => 'Second first'],
        '0' => ['src' => 'images/site/gallery-1.jpg', 'alt' => 'Then the first'],
        'nNew' => ['alt' => 'Brand new'],
    ]) + ['files' => ['images' => ['nNew' => ['src' => UploadedFile::fake()->image('n.jpg', 50, 50)]]]])
        ->assertSessionHasNoErrors();

    $images = SiteSection::where('key', 'gallery')->first()->content['images'];
    expect(array_column($images, 'alt'))->toBe(['Second first', 'Then the first', 'Brand new'])
        ->and($images[2]['src'])->toStartWith('storage/cms/');
});

it('requires an image for new repeater rows and enforces the row limit', function (): void {
    $editor = createAdmin('editor');

    actingAsAdmin($editor)->put(adminUrl('content/gallery'), galleryPayload(['x' => ['alt' => 'No picture']]))
        ->assertSessionHasErrors('content.images.x.src');

    $tooMany = array_fill(0, 25, ['src' => 'images/site/gallery-1.jpg', 'alt' => 'Photo']);
    actingAsAdmin($editor)->put(adminUrl('content/gallery'), galleryPayload($tooMany))
        ->assertSessionHasErrors('content.images');
});

it('ignores fields that are not in the schema', function (): void {
    actingAsAdmin(createAdmin('editor'))->put(adminUrl('content/hero'), heroPayload(['content' => ['evil' => 'x', 'cta' => ['onclick' => 'y']]]));

    $content = SiteSection::where('key', 'hero')->first()->content;
    expect($content)->not->toHaveKey('evil')
        ->and($content['cta'])->toHaveKeys(['label', 'url'])->not->toHaveKey('onclick');
});

it('resets a section to the default content after password confirmation', function (): void {
    $editor = createAdmin('editor');
    actingAsAdmin($editor)->put(adminUrl('content/hero'), heroPayload(['content' => ['text' => 'Changed']]));

    actingAsAdmin($editor)->delete(adminUrl('content/hero'))->assertRedirect(route('admin.password.confirm'));
    expect(SiteSection::count())->toBe(1);

    actingAsAdmin($editor, passwordConfirmed: true)->delete(adminUrl('content/hero'))->assertRedirect(adminUrl('content/hero/edit'));
    expect(SiteSection::count())->toBe(0);
    $this->get('/')->assertSee(config('site.hero.text'));
});

it('renders every section edit form', function (string $key): void {
    actingAsAdmin(createAdmin('editor'))->get(adminUrl("content/{$key}/edit"))->assertOk()->assertSee('Save &amp; publish', false);
})->with(CMS_SECTIONS);

it('saves every section unchanged from its default form values', function (string $key): void {
    $definition = config("cms.sections.{$key}");
    $toForm = function (array $fields, array $values) use (&$toForm): array {
        $out = [];
        foreach ($fields as $name => $field) {
            $value = $values[$name] ?? null;
            $out[$name] = match ($field['type']) {
                'lines' => implode("\n", $value ?? []),
                'paragraphs' => implode("\n\n", $value ?? []),
                'group' => $toForm($field['fields'], $value ?? []),
                'repeater' => array_map(fn (array $row) => $toForm($field['fields'], $row), $value ?? []),
                default => $value,
            };
        }

        return $out;
    };

    $payload = ['content' => $toForm($definition['fields'], config("site.{$key}"))];
    if ($definition['toggleable'] ?? false) {
        $payload['is_visible'] = '1';
    }

    actingAsAdmin(createAdmin('editor'))->put(adminUrl("content/{$key}"), $payload)->assertSessionHasNoErrors();

    $stored = SiteSection::where('key', $key)->first()->content;
    expect(app(SiteContent::class)->section($key))->toBe(array_replace(config("site.{$key}"), $stored));
    $this->get('/')->assertOk();
})->with(CMS_SECTIONS);

it('confirms a save with a toast notification', function (): void {
    actingAsAdmin(createAdmin('editor'))
        ->followingRedirects()
        ->put(adminUrl('content/hero'), heroPayload())
        ->assertOk()
        ->assertSee('data-toast', false)
        ->assertSee('Hero banner saved. The website is updated.');
});

it('groups site content by page in the sidebar and on the overview', function (): void {
    $viewer = createAdmin('viewer');

    $overview = actingAsAdmin($viewer)->get(adminUrl('content'))->assertOk();
    foreach (['Homepage', 'About School page', 'Our Inspiration page', 'Our Visionary Leader page', 'Our Vision &amp; Mission page', 'Principal Message page', 'Header, footer &amp; site-wide'] as $label) {
        $overview->assertSee($label, false);
    }
    // Sidebar sub-menu: open on content screens, one link per page.
    $overview->assertSee('<details class="admin-subnav" open>', false)
        ->assertSee('href="'.url(adminUrl('content/page/about')).'"', false)
        ->assertSee('href="'.url(adminUrl('content/page/global')).'"', false);

    // Not open elsewhere in the panel.
    actingAsAdmin($viewer)->get(route('admin.dashboard'))->assertOk()->assertSee('<details class="admin-subnav"', false)->assertDontSee('<details class="admin-subnav" open>', false);
});

it('lists only one page\'s sections and highlights it in the sub-menu', function (): void {
    $viewer = createAdmin('viewer');

    actingAsAdmin($viewer)->get(adminUrl('content/page/about'))
        ->assertOk()
        ->assertSee('About page – History')
        ->assertDontSee('Hero banner')
        ->assertSee('href="'.route('about').'"', false)
        ->assertSee('<a href="'.url(adminUrl('content/page/about')).'" class="block rounded-md px-3 py-1.5 transition bg-white/10 text-white" aria-current="page">About School</a>', false);

    actingAsAdmin($viewer)->get(adminUrl('content/page/global'))->assertOk()->assertSee('Navigation menu')->assertDontSee('Hero banner');

    // Editing a section keeps its page highlighted and links back to it.
    actingAsAdmin($viewer)->get(adminUrl('content/about_history/edit'))
        ->assertOk()
        ->assertSee('aria-current="page">About School</a>', false)
        ->assertSee('href="'.url(adminUrl('content/page/about')).'"', false);

    actingAsAdmin($viewer)->get(adminUrl('content/page/nope'))->assertNotFound();
});

it('returns to the page list after showing or hiding a section', function (): void {
    actingAsAdmin(createAdmin('editor'))
        ->patch(adminUrl('content/about_history/visibility'), ['visible' => 0])
        ->assertRedirect(adminUrl('content/page/about'));
});
