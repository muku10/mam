<?php

use App\Models\ContactMessage;
use App\Models\Registration;
use App\Models\Resume;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\Request;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Storage;
use Illuminate\Testing\TestResponse;

beforeEach(function (): void {
    config(['services.recaptcha.site_key' => 'test-site-key', 'services.recaptcha.secret_key' => 'test-secret-key']);
    Mail::fake();
    Storage::fake('local');
});

function sendContactWithRecaptcha(mixed $answer): TestResponse
{
    return test()->post('/contact', [
        'first_name' => 'Gurleen',
        'last_name' => 'Kaur',
        'email' => 'parent@example.com',
        'subject' => 'Admission',
        'message' => 'Is there a seat in class 5?',
        'website' => '',
        'form_token' => humanFormToken(),
        'g-recaptcha-response' => $answer,
    ]);
}

it('shows the checkbox and allows Google on the form pages only', function (string $path): void {
    $response = $this->get($path)->assertOk()
        ->assertSee('data-sitekey="test-site-key"', false)
        ->assertDontSee('test-secret-key')
        ->assertDontSee('name="captcha"', false);

    expect($response->headers->get('Content-Security-Policy'))->toContain('https://www.google.com/recaptcha/')
        ->and($this->get('/about')->headers->get('Content-Security-Policy'))->not->toContain('google');
})->with(['/contact', '/resume', '/online-registration']);

it('stays off while a key is missing', function (): void {
    config(['services.recaptcha.secret_key' => '']);

    $response = $this->get('/online-registration')
        ->assertDontSee('g-recaptcha', false)
        ->assertSee('name="captcha"', false);
    expect($response->headers->get('Content-Security-Policy'))->not->toContain('google');

    sendContactWithRecaptcha('')->assertSessionHasNoErrors();
    expect(ContactMessage::count())->toBe(1);
});

it('accepts a form that Google confirms', function (): void {
    Http::fake(['www.google.com/recaptcha/api/siteverify' => Http::response(['success' => true])]);

    sendContactWithRecaptcha('good-answer')->assertSessionHasNoErrors();

    expect(ContactMessage::count())->toBe(1);
    Http::assertSent(fn (Request $request): bool => $request->data() === ['secret' => 'test-secret-key', 'response' => 'good-answer']);
});

it('refuses a form that Google rejects', function (): void {
    Http::fake(['www.google.com/recaptcha/api/siteverify' => Http::response(['success' => false, 'error-codes' => ['timeout-or-duplicate']])]);

    sendContactWithRecaptcha('used-answer')->assertSessionHasErrors('g-recaptcha-response');

    expect(ContactMessage::count())->toBe(0);
});

it('refuses an unanswered or malformed check without asking Google', function (mixed $answer): void {
    sendContactWithRecaptcha($answer)->assertSessionHasErrors('g-recaptcha-response');

    expect(ContactMessage::count())->toBe(0);
    Http::assertNothingSent();
})->with(['empty' => [''], 'array' => [['x']]]);

it('still accepts the form when the check itself is broken', function (Closure $google): void {
    Http::fake(['www.google.com/recaptcha/api/siteverify' => $google]);

    sendContactWithRecaptcha('answer')->assertSessionHasNoErrors();

    expect(ContactMessage::count())->toBe(1);
})->with([
    'unreachable' => [fn () => throw new ConnectionException('Timed out')],
    'server error' => [fn () => Http::response('', 503)],
    'wrong secret key' => [fn () => Http::response(['success' => false, 'error-codes' => ['invalid-input-secret']])],
]);

it('protects the resume and registration forms too', function (): void {
    Http::fake(['www.google.com/recaptcha/api/siteverify' => Http::sequence()
        ->push(['success' => false])->push(['success' => false])->push(['success' => true])]);
    $registration = [
        'full_name' => 'Gurleen Kaur', 'gender' => 'Female', 'class' => 'Class 5', 'leaving_reason' => 'Moved',
        'father_name' => 'Harpreet Singh', 'mother_name' => 'Manjeet Kaur', 'father_mobile' => '9876543210',
        'form_token' => humanFormToken(), 'g-recaptcha-response' => 'answer',
    ];
    $pdf = (string) tempnam(sys_get_temp_dir(), 'resume');
    file_put_contents($pdf, "%PDF-1.4\n%%EOF\n");

    $this->post('/resume', [
        'full_name' => 'Gurleen Kaur', 'date_of_birth' => '1992-04-15', 'father_name' => 'Harpreet Singh',
        'contact_number' => '9876543210', 'alternate_number' => '9876543211', 'email' => 'teacher@example.com',
        'applied_for' => 'Teacher', 'experience' => '5 years', 'qualification' => 'B.Ed.', 'teaching_subject' => 'Science',
        'previous_school' => 'GSSS', 'locality' => 'Samrala', 'remarks' => 'Thanks', 'form_token' => humanFormToken(),
        'resume' => new UploadedFile($pdf, 'cv.pdf', test: true), 'g-recaptcha-response' => 'answer',
    ])->assertSessionHasErrors(['g-recaptcha-response']);
    $this->post('/online-registration', $registration)->assertSessionHasErrors(['g-recaptcha-response']);
    expect(Resume::count())->toBe(0)->and(Registration::count())->toBe(0);

    $this->post('/online-registration', $registration)->assertSessionHasNoErrors();
    expect(Registration::count())->toBe(1);
});
