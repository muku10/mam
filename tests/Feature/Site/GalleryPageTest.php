<?php

use App\Models\GalleryCategory;
use App\Models\GalleryPhoto;

it('shows each category with its own photos, in the saved order', function (): void {
    $second = GalleryCategory::factory()->create(['name' => 'Trips', 'position' => 2]);
    $first = GalleryCategory::factory()->create(['name' => 'Sports Day', 'position' => 1]);
    GalleryPhoto::factory()->for($second, 'category')->create(['title' => 'Museum']);
    GalleryPhoto::factory()->for($first, 'category')->create(['title' => 'Relay', 'position' => 2]);
    GalleryPhoto::factory()->for($first, 'category')->create(['title' => 'Opening', 'position' => 1]);

    $this->get('/gallery')
        ->assertOk()
        ->assertSee('<title>Gallery | Max Arthur Macauliffe Public School</title>', false)
        ->assertSeeInOrder(['data-gallery-filter="sports-day"', 'data-gallery-filter="trips"', 'id="gallery-sports-day"', 'Opening', 'Relay', 'id="gallery-trips"', 'Museum'], false);
});

it('leaves out hidden and unsaved photos, and categories without a visible photo', function (): void {
    GalleryPhoto::factory()->create(['title' => 'Relay <b>race</b>', 'description' => 'Won by "Blue" house']);
    GalleryPhoto::factory()->for(GalleryCategory::factory()->create(['name' => 'Drafts']), 'category')->hidden()->create(['title' => 'Secret trip']);
    GalleryPhoto::factory()->unsaved()->create(['title' => 'Not saved']);

    $this->get('/gallery')
        ->assertSee('Relay &lt;b&gt;race&lt;/b&gt;', false)
        ->assertDontSee('Relay <b>race</b>', false)
        ->assertSee('data-description="Won by &quot;Blue&quot; house"', false)
        ->assertDontSee('Drafts')
        ->assertDontSee('Secret trip')
        ->assertDontSee('Not saved');
});

it('opens one category from the link', function (string $query, int $hidden): void {
    foreach (['Sports', 'Trips'] as $name) {
        GalleryPhoto::factory()->for(GalleryCategory::factory()->create(['name' => $name]), 'category')->create();
    }

    $html = $this->get('/gallery'.$query)->assertOk()->getContent();

    expect(preg_match_all('/<section class="gallery-section[^>]* hidden/', $html))->toBe($hidden);
})->with([
    'all' => ['', 0],
    'one category' => ['?category=sports', 1],
    'unknown category' => ['?category=nope', 0],
    'array input' => ['?category[]=sports', 0],
]);

it('has a message instead of the grid when there are no photos', function (): void {
    $this->get('/gallery')->assertOk()->assertSee('Photos will be added here soon.')->assertDontSee('data-gallery-filter', false);
});

it('is linked from the menu and the homepage gallery', function (): void {
    $this->get('/')->assertSee('<a href="/gallery" class="gold-button', false)->assertSee('<a href="/gallery">Gallery</a>', false);
});
