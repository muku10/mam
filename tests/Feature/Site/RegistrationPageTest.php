<?php

use App\Mail\RegistrationOfficeNotice;
use App\Models\Registration;
use App\Services\Security\SpamGuard;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Exceptions;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Storage;
use Illuminate\Testing\TestResponse;

beforeEach(function (): void {
    config(['site.contact_admin_email' => 'office@example.com']);
    Mail::fake();
    Storage::fake('local');
    Storage::fake('public');
});

/** A real upload: UploadedFile::fake() reports the MIME type from the name, not from the content. */
function registrationFile(string $name, string $content): UploadedFile
{
    $path = (string) tempnam(sys_get_temp_dir(), 'registration');
    file_put_contents($path, $content);

    return new UploadedFile($path, $name, test: true);
}

function sendRegistration(array $overrides = []): TestResponse
{
    $token = $overrides['form_token'] ?? humanFormToken();

    return test()->post('/online-registration', array_merge([
        'full_name' => 'Gurleen Kaur',
        'gender' => 'Female',
        'class' => 'Class 5',
        'leaving_reason' => 'Family moved to Samrala',
        'father_name' => 'Harpreet Singh',
        'mother_name' => 'Manjeet Kaur',
        'father_mobile' => '9876543210',
        'captcha' => app(SpamGuard::class)->code($token),
        'website' => '',
        'form_token' => $token,
    ], $overrides));
}

it('renders the registration page with a captcha code that belongs to its form token', function (): void {
    $html = (string) $this->get('/online-registration')
        ->assertOk()
        ->assertSee('<title>Online Registration | Max Arthur Macauliffe Public School</title>', false)
        ->assertSee('<link rel="canonical" href="'.url('/online-registration').'"', false)
        ->assertSee('Now Open for Registration')
        ->assertSee('action="'.route('registration.send').'" enctype="multipart/form-data"', false)
        ->assertSee('<option value="Class 12" >Class 12</option>', false)
        ->getContent();

    preg_match('/name="form_token" value="([^"]+)"/', $html, $token);
    preg_match('#Code to enter: </span>(\d{4})</strong>#', $html, $code);
    expect($code[1])->toBe(app(SpamGuard::class)->code($token[1]));
});

it('links the page from the top bar and the admission buttons', function (): void {
    $this->get('/online-registration')->assertSee('<a href="/online-registration" class="active" aria-current="page">Online Registration</a>', false);
    $this->get('/about')->assertSee('href="/online-registration" class="gold-button desktop-only text-white"', false);
});

it('stores a registration with only the required fields and shows the reference', function (): void {
    $this->followingRedirects();

    $response = sendRegistration();

    $registration = Registration::sole();
    expect($registration->full_name)->toBe('Gurleen Kaur')
        ->and($registration->photo_path)->toBeNull()
        ->and($registration->read_at)->toBeNull();
    $response->assertSee('The registration has been sent')->assertSee('#'.$registration->reference);
});

it('stores every field and keeps the files private', function (): void {
    sendRegistration([
        'date_of_birth' => '2016-04-15',
        'aadhaar_number' => '1234 5678 9012',
        'category' => 'General',
        'religion' => 'Sikh',
        'previous_school' => 'Govt. Primary School',
        'previous_class' => 'Class 4',
        'total_marks' => '500',
        'obtained_marks' => '412.5',
        'percentage' => '82.5',
        'mother_mobile' => '9876543211',
        'family_income' => '5 lakh',
        'medical_history' => 'Asthma',
        'alternate_contact' => '9876543212',
        'address' => 'VPO Bondli, Samrala',
        'photo' => UploadedFile::fake()->image('child.jpg', 60, 80),
        'dmc' => registrationFile('dmc.pdf', "%PDF-1.4\n%%EOF\n"),
    ])->assertSessionHasNoErrors();

    $registration = Registration::sole();
    expect($registration->aadhaar_number)->toBe('123456789012')
        ->and($registration->medical_history)->toBe('Asthma')
        ->and((float) $registration->obtained_marks)->toBe(412.5)
        ->and($registration->date_of_birth->toDateString())->toBe('2016-04-15')
        ->and($registration->photo_path)->toMatch('#^registrations/[0-9a-f-]{36}\.jpg$#')
        ->and($registration->dmc_path)->toMatch('#^registrations/[0-9a-f-]{36}\.pdf$#')
        ->and(Storage::disk('public')->allFiles())->toBe([]);
    Storage::disk('local')->assertExists([$registration->photo_path, $registration->dmc_path]);
});

it('encrypts the Aadhaar number and medical history in the database', function (): void {
    sendRegistration(['aadhaar_number' => '123456789012', 'medical_history' => 'Asthma']);

    $row = (array) DB::table('registrations')->first();
    expect($row['aadhaar_number'])->not->toContain('123456789012')
        ->and($row['medical_history'])->not->toContain('Asthma');
});

it('emails the office without the sensitive details', function (): void {
    sendRegistration(['aadhaar_number' => '123456789012', 'medical_history' => 'Asthma', 'religion' => 'Sikh', 'previous_school' => '<b>Old</b> School']);

    Mail::assertNothingQueued();
    Mail::assertSent(RegistrationOfficeNotice::class, function (RegistrationOfficeNotice $mail): bool {
        $mail->assertTo('office@example.com')
            ->assertHasSubject('New admission registration: Gurleen Kaur – Class 5')
            ->assertSeeInHtml('9876543210')
            ->assertSeeInHtml('&lt;b&gt;Old&lt;/b&gt; School', false)
            ->assertSeeInHtml(route('admin.registrations.show', Registration::sole()), false)
            ->assertSeeInText('Gurleen Kaur');

        foreach (['123456789012', 'Asthma', 'Sikh'] as $private) {
            $mail->assertDontSeeInHtml($private)->assertDontSeeInText($private);
        }

        return true;
    });
});

it('still accepts the registration when the office email fails', function (): void {
    Exceptions::fake();
    Mail::shouldReceive('to')->andThrow(new RuntimeException('SMTP down'));

    sendRegistration()->assertSessionHas('registration_status', true);

    expect(Registration::count())->toBe(1);
    Exceptions::assertReported(fn (RuntimeException $e): bool => $e->getMessage() === 'SMTP down');
});

it('validates the form', function (array $input, string $field): void {
    sendRegistration($input)->assertRedirect(route('registration').'#registration-form')->assertSessionHasErrors($field);

    expect(Registration::count())->toBe(0);
    Mail::assertNothingSent();
})->with([
    'missing name' => [['full_name' => ''], 'full_name'],
    'missing gender' => [['gender' => ''], 'gender'],
    'missing class' => [['class' => ''], 'class'],
    'unknown class' => [['class' => 'Class 99'], 'class'],
    'missing reason for leaving' => [['leaving_reason' => ''], 'leaving_reason'],
    'missing father name' => [['father_name' => ''], 'father_name'],
    'missing mother name' => [['mother_name' => ''], 'mother_name'],
    'missing father mobile' => [['father_mobile' => ''], 'father_mobile'],
    'short mother mobile' => [['mother_mobile' => '12345'], 'mother_mobile'],
    'short Aadhaar number' => [['aadhaar_number' => '1234'], 'aadhaar_number'],
    'future date of birth' => [['date_of_birth' => '2999-01-01'], 'date_of_birth'],
    'unknown category' => [['category' => 'x'], 'category'],
    'unknown religion' => [['religion' => 'x'], 'religion'],
    'obtained above total' => [['total_marks' => '100', 'obtained_marks' => '101'], 'obtained_marks'],
    'percentage above 100' => [['percentage' => '101'], 'percentage'],
    'wrong captcha' => [['captcha' => '0000'], 'captcha'],
    'missing captcha' => [['captcha' => ''], 'captcha'],
]);

it('rejects unsafe or oversized files and keeps none of them', function (string $field, UploadedFile $file): void {
    // A valid photo is stored first: it must not be left behind when the DMC fails.
    sendRegistration(['photo' => UploadedFile::fake()->image('child.jpg'), $field => $file])
        ->assertRedirect(route('registration').'#registration-form')
        ->assertSessionHasErrors($field);

    expect(Registration::count())->toBe(0)
        ->and(Storage::disk('local')->allFiles())->toBe([]);
})->with([
    'pdf as photo' => ['photo', fn () => registrationFile('child.pdf', "%PDF-1.4\n%%EOF\n")],
    'php renamed to jpg' => ['photo', fn () => registrationFile('child.jpg', '<?php echo 1;')],
    'unreadable DMC image' => ['dmc', fn () => registrationFile('dmc.png', "\x89PNG\r\n\x1a\n\0\0\0\rIHDR\0\0\0\x01\0\0\0\x01\x08\x02\0\0\0")],
    'DMC over 5 MB' => ['dmc', fn () => UploadedFile::fake()->image('dmc.jpg')->size(5121)],
]);

it('silently drops spam', function (array $input): void {
    sendRegistration($input)->assertSessionHas('registration_status', true);

    expect(Registration::count())->toBe(0);
    Mail::assertNothingSent();
})->with([
    'honeypot' => fn (): array => ['website' => 'http://spam.example'],
    'submitted instantly' => fn (): array => ['form_token' => Crypt::encryptString((string) now()->getTimestamp())],
]);

it('throttles the form to 5 submissions per hour per IP', function (): void {
    foreach (range(1, 5) as $i) {
        sendRegistration()->assertRedirect();
    }

    sendRegistration()->assertStatus(429);
});
