<?php

use App\Models\ContactMessage;
use Spatie\Activitylog\Models\Activity;

function contactMessage(array $attributes = []): ContactMessage
{
    $message = new ContactMessage;
    $message->forceFill(array_merge([
        'first_name' => 'Gurleen',
        'last_name' => 'Kaur',
        'email' => 'parent@example.com',
        'subject' => 'Admission for class 5',
        'message' => "Line one <script>alert(1)</script>\nLine two",
        'ip_address' => '203.0.113.9',
    ], $attributes))->save();

    return $message;
}

it('lists messages with an unread badge in the sidebar and a dashboard count', function (): void {
    contactMessage();
    contactMessage(['subject' => 'Second', 'read_at' => now()]);
    $editor = createAdmin('editor');

    actingAsAdmin($editor)->get(adminUrl('messages'))
        ->assertOk()
        ->assertSee('href="'.route('admin.messages.index').'"', false)
        ->assertSee('1<span class="sr-only"> unread</span>', false)
        ->assertSee('Admission for class 5')
        ->assertSee('Second')
        ->assertSee('parent@example.com');

    actingAsAdmin($editor)->get(adminUrl('dashboard'))->assertSee('Unread messages');
});

it('searches by name, email or subject', function (): void {
    contactMessage();
    contactMessage(['first_name' => 'Ritesh', 'email' => 'other@example.com', 'subject' => 'Fees']);

    actingAsAdmin(createAdmin('viewer'))->get(adminUrl('messages?q=Ritesh'))
        ->assertSee('Fees')->assertDontSee('Admission for class 5');
});

it('shows a message escaped, marks it read and offers a reply link', function (): void {
    $message = contactMessage();

    actingAsAdmin(createAdmin('viewer'))->get(adminUrl("messages/{$message->id}"))
        ->assertOk()
        ->assertSee('Line one &lt;script&gt;alert(1)&lt;/script&gt;', false)
        ->assertDontSee('<script>alert(1)</script>', false)
        ->assertSee('href="mailto:parent%40example.com?subject=Re%3A%20Admission%20for%20class%205"', false)
        ->assertDontSee(route('admin.messages.destroy', $message), false);

    expect($message->fresh()->read_at)->not->toBeNull();
});

it('lets an editor delete a message after confirming the password, and audits it', function (): void {
    $message = contactMessage();
    $editor = createAdmin('editor');

    actingAsAdmin($editor)->delete(adminUrl("messages/{$message->id}"))->assertRedirect();
    expect(ContactMessage::count())->toBe(1);

    actingAsAdmin($editor, passwordConfirmed: true)->delete(adminUrl("messages/{$message->id}"))
        ->assertRedirect(route('admin.messages.index'));

    expect(ContactMessage::count())->toBe(0)
        ->and(Activity::where('event', 'message.deleted')->exists())->toBeTrue();
});

it('forbids a viewer from deleting messages', function (): void {
    $message = contactMessage();

    actingAsAdmin(createAdmin('viewer'), passwordConfirmed: true)->delete(adminUrl("messages/{$message->id}"))->assertForbidden();

    expect(ContactMessage::count())->toBe(1);
});

it('keeps the inbox behind the admin login', function (): void {
    $message = contactMessage();

    $this->get(adminUrl('messages'))->assertRedirect();
    $this->get(adminUrl("messages/{$message->id}"))->assertRedirect();
});
