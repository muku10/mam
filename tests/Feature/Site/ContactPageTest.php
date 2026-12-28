<?php

use App\Mail\ContactOfficeNotice;
use App\Mail\ContactReceipt;
use App\Models\ContactMessage;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\Exceptions;
use Illuminate\Support\Facades\Mail;
use Illuminate\Testing\TestResponse;

beforeEach(function (): void {
    config(['site.contact_admin_email' => 'office@example.com']);
    Mail::fake();
});

function sendContact(array $overrides = []): TestResponse
{
    return test()->post('/contact', array_merge([
        'first_name' => 'Gurleen',
        'last_name' => 'Kaur',
        'email' => 'Parent@Example.com',
        'subject' => 'Admission for class 5',
        'message' => "Hello,\nIs there a seat in class 5 for next session?",
        'website' => '',
        'form_token' => humanFormToken(),
    ], $overrides));
}

it('renders the contact page with the form, details and a map link', function (): void {
    $this->get('/contact')
        ->assertOk()
        ->assertSee('<title>Contact Us | Max Arthur Macauliffe Public School</title>', false)
        ->assertSee('<link rel="canonical" href="'.url('/contact').'"', false)
        ->assertSee('Don’t Hesitate To Contact Us')
        ->assertSee('action="'.route('contact.send').'"', false)
        ->assertSee('name="form_token"', false)
        ->assertSee('name="website"', false)
        ->assertSee('autocomplete="given-name"', false)
        ->assertSee('href="tel:+918283822326"', false)
        ->assertSee('href="mailto:samrala.mam@gmail.com"', false)
        ->assertSee('Chandigarh Road Bondli')
        ->assertSee('rel="noopener noreferrer"', false)
        ->assertSee('src="https://www.google.com/maps?q=Max+Arthur+Macauliffe+Public+School%2C+Samrala&amp;output=embed"', false);
});

it('allows only the Google map as a frame, on this page only', function (): void {
    $csp = $this->get('/contact')->headers->get('Content-Security-Policy');

    expect($csp)->toContain('frame-src https://www.google.com/maps https://www.google.com/maps/;')
        ->toContain("script-src 'self' 'nonce-")
        ->and($this->get('/about')->headers->get('Content-Security-Policy'))->toContain("frame-src 'none'");
});

it('lets the admin change the place on the map or hide the map', function (?string $place, string $expected, bool $shown): void {
    actingAsAdmin(createAdmin('editor'))->put(adminUrl('content/contact_page'), [
        'content' => array_merge(config('site.contact_page'), ['map_place' => $place, 'reply_text' => 'Thank you.']),
    ])->assertSessionHasNoErrors();

    $response = $this->get('/contact')->assertOk()->assertSee('Open in Google Maps');
    $shown ? $response->assertSee($expected, false) : $response->assertDontSee($expected, false);
})->with([
    'coordinates' => ['30.8361, 76.1933', 'maps?q=30.8361%2C+76.1933&amp;output=embed"', true],
    'markup stays inside the address' => ['"><script>x&output=y', 'maps?q=%22%3E%3Cscript%3Ex%26output%3Dy&amp;output=embed"', true],
    'empty hides it' => ['', '<iframe', false],
]);

it('links Contact Us from the School menu', function (): void {
    $this->get('/contact')->assertSee('<a href="/contact" class="active" aria-current="page">Contact Us</a>', false);
});

it('stores the message and automatically emails the visitor and the office', function (): void {
    sendContact()
        ->assertRedirect(route('contact').'#contact-form')
        ->assertSessionHas('contact_status', true);

    $message = ContactMessage::sole();
    expect($message->email)->toBe('parent@example.com')
        ->and($message->full_name)->toBe('Gurleen Kaur')
        ->and($message->read_at)->toBeNull();

    // Sent straight away (after the response): nothing waits in a queue.
    Mail::assertNothingQueued();

    Mail::assertSent(ContactReceipt::class, fn (ContactReceipt $mail): bool => $mail->hasTo('parent@example.com')
        && $mail->hasReplyTo('samrala.mam@gmail.com')
        && $mail->hasSubject('Thank you for contacting Max Arthur Macauliffe Public School'));

    Mail::assertSent(ContactOfficeNotice::class, fn (ContactOfficeNotice $mail): bool => $mail->hasTo('office@example.com')
        && $mail->hasReplyTo('parent@example.com', 'Gurleen Kaur')
        && $mail->hasSubject('New website enquiry: Admission for class 5')
        && $mail->receiptSent);
});

it('renders the automatic reply with the reference and contact details, but none of the visitor text', function (): void {
    sendContact();
    $message = ContactMessage::sole();

    Mail::assertSent(ContactReceipt::class, function (ContactReceipt $mail) use ($message): bool {
        $mail->assertSeeInHtml('Dear Gurleen,')
            ->assertSeeInHtml('Thank you for getting in touch')
            ->assertSeeInHtml('#'.str_pad((string) $message->id, 5, '0', STR_PAD_LEFT))
            ->assertSeeInHtml('href="tel:+918283822326"', false)
            ->assertSeeInHtml('samrala.mam@gmail.com')
            ->assertSeeInHtml('The School Office')
            ->assertDontSeeInHtml('class 5')
            ->assertSeeInText('Dear Gurleen,')
            ->assertSeeInText('Your reference number')
            ->assertDontSeeInText('class 5');

        return true;
    });
});

it('renders the office email with the escaped message and reply buttons', function (): void {
    sendContact(['message' => "First line <script>alert(1)</script>\nSecond [link](https://evil.example)"]);
    $message = ContactMessage::sole();

    Mail::assertSent(ContactOfficeNotice::class, function (ContactOfficeNotice $mail) use ($message): bool {
        $mail->assertSeeInHtml('First line &lt;script&gt;alert(1)&lt;/script&gt;<br>', false)
            ->assertDontSeeInHtml('<script>alert(1)</script>', false)
            ->assertDontSeeInHtml('href="https://evil.example"', false)
            ->assertSeeInHtml('href="mailto:parent%40example.com?subject=Re%3A%20Admission%20for%20class%205"', false)
            ->assertSeeInHtml(route('admin.messages.show', $message), false)
            ->assertSeeInText('<script>alert(1)</script>');

        return true;
    });
});

it('shows the success message after sending', function (): void {
    $this->followingRedirects()->post('/contact', [
        'first_name' => 'Gurleen', 'last_name' => 'Kaur', 'email' => 'parent@example.com',
        'subject' => 'Hello', 'message' => 'A message that is long enough.', 'form_token' => humanFormToken(),
    ])->assertSee('Your message has been sent');
});

it('skips the office email when no address is configured', function (): void {
    config(['site.contact_admin_email' => null]);

    sendContact()->assertSessionHas('contact_status');

    expect(ContactMessage::count())->toBe(1);
    Mail::assertNotSent(ContactOfficeNotice::class);
    Mail::assertSent(ContactReceipt::class);
});

it('still emails the office when the automatic reply fails', function (): void {
    Exceptions::fake();
    Mail::shouldReceive('to')->with('parent@example.com', 'Gurleen Kaur')->andThrow(new RuntimeException('SMTP down'));
    Mail::shouldReceive('to')->with('office@example.com')->once()->andReturnSelf();
    Mail::shouldReceive('send')->once()->withArgs(fn ($mail): bool => $mail instanceof ContactOfficeNotice && ! $mail->receiptSent);

    sendContact()->assertSessionHas('contact_status', true);

    Exceptions::assertReported(fn (RuntimeException $e): bool => $e->getMessage() === 'SMTP down');
});
it('validates every field', function (array $input, string $field): void {
    sendContact($input)->assertRedirect(route('contact').'#contact-form')->assertSessionHasErrors($field);

    expect(ContactMessage::count())->toBe(0);
    Mail::assertNothingSent();
})->with([
    'missing first name' => [['first_name' => ''], 'first_name'],
    'link in name' => [['first_name' => 'Visit https://spam.example'], 'first_name'],
    'missing last name' => [['last_name' => ''], 'last_name'],
    'bad email' => [['email' => 'not-an-email'], 'email'],
    'header injection in email' => [['email' => "a@example.com\r\nBcc: b@example.com"], 'email'],
    'header injection in subject' => [['subject' => "Hi\r\nBcc: b@example.com"], 'subject'],
    'long subject' => [['subject' => str_repeat('a', 151)], 'subject'],
    'short message' => [['message' => 'Hi'], 'message'],
    'long message' => [['message' => str_repeat('a', 5001)], 'message'],
]);

it('accepts names in other scripts and with apostrophes', function (): void {
    sendContact(['first_name' => 'ਗੁਰਲੀਨ', 'last_name' => "O'Neil-Kaur"])->assertSessionHasNoErrors();

    expect(ContactMessage::sole()->last_name)->toBe("O'Neil-Kaur");
});

it('silently drops spam: honeypot, instant or missing time token', function (array $input): void {
    sendContact($input)->assertSessionHas('contact_status', true);

    expect(ContactMessage::count())->toBe(0);
    Mail::assertNothingSent();
})->with([
    'honeypot' => [['website' => 'http://spam.example']],
    'submitted instantly' => fn () => ['form_token' => Crypt::encryptString((string) now()->getTimestamp())],
    'tampered token' => [['form_token' => 'forged']],
    'missing token' => [['form_token' => null]],
]);

it('limits automatic replies to 2 per address per hour', function (): void {
    foreach (range(1, 3) as $i) {
        sendContact(['subject' => "Try {$i}"])->assertSessionHas('contact_status');
    }

    expect(ContactMessage::count())->toBe(3);
    Mail::assertSent(ContactOfficeNotice::class, 3);
    Mail::assertSent(ContactReceipt::class, 2);
    Mail::assertSent(ContactOfficeNotice::class, fn (ContactOfficeNotice $mail): bool => ! $mail->receiptSent);
});

it('throttles the form to 5 submissions per hour per IP', function (): void {
    foreach (range(1, 5) as $i) {
        sendContact(['email' => "parent{$i}@example.com"])->assertRedirect();
    }

    sendContact(['email' => 'parent6@example.com'])->assertStatus(429);
});

it('lets the admin edit the page texts and the automatic reply', function (): void {
    actingAsAdmin(createAdmin('editor'))->put(adminUrl('content/contact_page'), [
        'content' => array_merge(config('site.contact_page'), [
            'heading' => 'Write to us',
            'reply_text' => "Thanks, we will call you back.\n\nSecond paragraph.",
            'reply_signoff' => 'Admissions Desk',
        ]),
    ])->assertSessionHasNoErrors();
    $this->flushSession();
    auth('admin')->logout();

    $this->get('/contact')->assertSee('Write to us');

    sendContact();

    Mail::assertSent(ContactReceipt::class, function (ContactReceipt $mail): bool {
        $mail->assertSeeInHtml('<p style="margin:0 0 16px;">Thanks, we will call you back.</p>', false)
            ->assertSeeInHtml('Second paragraph.')
            ->assertSeeInHtml('Admissions Desk');

        return true;
    });
});
