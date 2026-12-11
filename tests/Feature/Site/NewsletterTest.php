<?php

use App\Models\NewsletterSubscriber;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Testing\TestResponse;

function subscribe(array $overrides = []): TestResponse
{
    return test()->post('/newsletter', array_merge([
        'email' => 'parent@example.com',
        'website' => '',
        'form_token' => humanFormToken(),
    ], $overrides));
}

it('stores a subscriber and redirects back to the footer', function (): void {
    subscribe()->assertRedirect('http://localhost#footer')->assertSessionHas('newsletter_status');

    expect(NewsletterSubscriber::where('email', 'parent@example.com')->exists())->toBeTrue();
});

it('does not reveal whether an email is already subscribed', function (): void {
    subscribe()->assertSessionHas('newsletter_status', 'Thank you for subscribing.');
    subscribe()->assertSessionHas('newsletter_status', 'Thank you for subscribing.');

    expect(NewsletterSubscriber::count())->toBe(1);
});

it('validates the email address', function (string $email): void {
    subscribe(['email' => $email])->assertSessionHasErrors('email');

    expect(NewsletterSubscriber::count())->toBe(0);
})->with(['', 'not-an-email', "victim@example.com\r\nBcc: spam@example.com"]);

it('silently drops submissions that fill the honeypot', function (): void {
    subscribe(['website' => 'http://spam.example'])->assertSessionHas('newsletter_status');

    expect(NewsletterSubscriber::count())->toBe(0);
});

it('silently drops submissions that are too fast or lack a valid time token', function (?string $token): void {
    subscribe(['form_token' => $token])->assertSessionHas('newsletter_status');

    expect(NewsletterSubscriber::count())->toBe(0);
})->with([
    'submitted instantly' => fn () => Crypt::encryptString((string) now()->getTimestamp()),
    'tampered token' => 'forged',
    'missing token' => null,
]);

it('throttles the form to 5 submissions per hour per IP', function (): void {
    foreach (range(1, 5) as $i) {
        subscribe(['email' => "parent{$i}@example.com"])->assertRedirect();
    }

    subscribe(['email' => 'parent6@example.com'])->assertStatus(429)->assertSee('Too many requests');
});
