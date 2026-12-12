<?php

use App\Mail\ResumeOfficeNotice;
use App\Mail\ResumeReceipt;
use App\Models\Resume;
use Illuminate\Http\UploadedFile;
use Illuminate\Mail\Mailables\Attachment;
use Illuminate\Support\Facades\Crypt;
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
function resumeFile(string $name, string $content): UploadedFile
{
    $path = (string) tempnam(sys_get_temp_dir(), 'resume');
    file_put_contents($path, $content);

    return new UploadedFile($path, $name, test: true);
}

function resumePdf(string $name = 'My CV.pdf'): UploadedFile
{
    return resumeFile($name, "%PDF-1.4\n1 0 obj\n<< /Type /Catalog >>\nendobj\ntrailer\n<< /Root 1 0 R >>\n%%EOF\n");
}

function sendResume(array $overrides = []): TestResponse
{
    return test()->post('/resume', array_merge([
        'full_name' => 'Gurleen Kaur',
        'date_of_birth' => '1992-04-15',
        'gender' => 'Female',
        'father_name' => 'Harpreet Singh',
        'contact_number' => '9876543210',
        'alternate_number' => '9876543211',
        'email' => 'Teacher@Example.com',
        'applied_for' => 'Science Teacher',
        'experience' => '5 years',
        'qualification' => 'M.Sc., B.Ed.',
        'teaching_subject' => 'Science',
        'previous_school' => 'Govt. Senior Secondary School',
        'locality' => 'Samrala',
        'resume' => resumePdf(),
        'remarks' => "Available from April.\nThank you.",
        'website' => '',
        'form_token' => humanFormToken(),
    ], $overrides));
}

it('renders the resume page with the upload form', function (): void {
    $this->get('/resume')
        ->assertOk()
        ->assertSee('<title>Resume | Max Arthur Macauliffe Public School</title>', false)
        ->assertSee('<link rel="canonical" href="'.url('/resume').'"', false)
        ->assertSee('Add Resume')
        ->assertSee('action="'.route('resume.send').'" enctype="multipart/form-data"', false)
        ->assertSee('name="form_token"', false)
        ->assertSeeInOrder(['Full Name', 'DOB', 'Gender', 'Father Name', 'Contact Number', 'Alternative Contact Number', 'Email', 'Applied For', 'Experience', 'Qualification', 'Teaching Subject(s)', 'Previous School', 'Locality', 'Resume File', 'Remarks'])
        ->assertSee('<option value="Physical Education" >Physical Education</option>', false);
});

it('links the page from the top bar and the mobile menu', function (): void {
    $link = '<a href="/resume" class="active" aria-current="page">Resume</a>';

    expect(substr_count((string) $this->get('/resume')->getContent(), $link))->toBe(2);
});

it('stores the application privately and emails the applicant and the office', function (): void {
    sendResume()
        ->assertRedirect(route('resume').'#resume-form')
        ->assertSessionHas('resume_status', true);

    $resume = Resume::sole();
    expect($resume->email)->toBe('teacher@example.com')
        ->and($resume->date_of_birth->toDateString())->toBe('1992-04-15')
        ->and($resume->remarks)->toBe("Available from April.\nThank you.")
        ->and($resume->read_at)->toBeNull()
        ->and($resume->file_path)->toMatch('#^resumes/[0-9a-f-]{36}\.pdf$#');
    Storage::disk('local')->assertExists($resume->file_path);
    expect(Storage::disk('public')->allFiles())->toBe([]);

    Mail::assertNothingQueued();
    Mail::assertSent(ResumeReceipt::class, fn (ResumeReceipt $mail): bool => $mail->hasTo('teacher@example.com')
        && $mail->hasReplyTo('samrala.mam@gmail.com'));
    Mail::assertSent(ResumeOfficeNotice::class, fn (ResumeOfficeNotice $mail): bool => $mail->hasTo('office@example.com')
        && $mail->hasReplyTo('teacher@example.com', 'Gurleen Kaur')
        && $mail->hasSubject('New resume: Gurleen Kaur – Science Teacher')
        && $mail->hasAttachment(Attachment::fromStorageDisk('local', $resume->file_path)->as($resume->download_name)->withMime('application/pdf'))
        && $mail->receiptSent);
});

it('shows the success message after sending', function (): void {
    $this->followingRedirects();

    sendResume()->assertSee('Your resume has been sent');
});

it('sends the applicant a reply without repeating what was typed', function (): void {
    sendResume();
    $reference = '#'.str_pad((string) Resume::sole()->id, 5, '0', STR_PAD_LEFT);

    Mail::assertSent(ResumeReceipt::class, function (ResumeReceipt $mail) use ($reference): bool {
        $mail->assertSeeInHtml('Dear Gurleen,')
            ->assertSeeInHtml($reference)
            ->assertSeeInHtml('contact us about your application')
            ->assertDontSeeInHtml('Science Teacher')
            ->assertSeeInText('Dear Gurleen,')
            ->assertSeeInText($reference)
            ->assertDontSeeInText('Science Teacher');

        return true;
    });
});

it('escapes applicant text in the office email', function (): void {
    sendResume(['remarks' => "First <script>alert(1)</script>\nSecond"]);

    Mail::assertSent(ResumeOfficeNotice::class, function (ResumeOfficeNotice $mail): bool {
        $mail->assertSeeInHtml('First &lt;script&gt;alert(1)&lt;/script&gt;<br>', false)
            ->assertDontSeeInHtml('<script>alert(1)</script>', false)
            ->assertSeeInHtml(route('admin.resumes.show', Resume::sole()), false);

        return true;
    });
});

it('still emails the office when the automatic reply fails', function (): void {
    Exceptions::fake();
    Mail::shouldReceive('to')->with('teacher@example.com', 'Gurleen Kaur')->andThrow(new RuntimeException('SMTP down'));
    Mail::shouldReceive('to')->with('office@example.com')->once()->andReturnSelf();
    Mail::shouldReceive('send')->once()->withArgs(fn ($mail): bool => $mail instanceof ResumeOfficeNotice && ! $mail->receiptSent);

    sendResume()->assertSessionHas('resume_status', true);

    Exceptions::assertReported(fn (RuntimeException $e): bool => $e->getMessage() === 'SMTP down');
});

it('re-encodes photos: hidden data is removed and sideways phone photos are turned upright', function (): void {
    $image = imagecreatetruecolor(40, 20);
    ob_start();
    imagejpeg($image);
    $jpeg = (string) ob_get_clean();
    // EXIF block with Orientation = 6 (rotate 90° clockwise), plus a script after the image data.
    $exif = "Exif\0\0MM\0*\0\0\0\x08\0\x01\x01\x12\0\x03\0\0\0\x01\0\x06\0\0\0\0\0\0";
    $jpeg = substr($jpeg, 0, 2)."\xFF\xE1".pack('n', strlen($exif) + 2).$exif.substr($jpeg, 2).'<?php echo 1;';

    sendResume(['resume' => resumeFile('cv.jpg', $jpeg)])->assertSessionHasNoErrors();

    $stored = (string) Storage::disk('local')->get(Resume::sole()->file_path);
    [$width, $height] = getimagesizefromstring($stored);
    expect([$width, $height])->toBe([20, 40])
        ->and($stored)->not->toContain('<?php')->not->toContain('Exif');
});

it('validates every field', function (array $input, string $field): void {
    sendResume($input)->assertRedirect(route('resume').'#resume-form')->assertSessionHasErrors($field);

    expect(Resume::count())->toBe(0)
        ->and(Storage::disk('local')->allFiles())->toBe([]);
    Mail::assertNothingSent();
})->with([
    'missing name' => [['full_name' => ''], 'full_name'],
    'link in name' => [['full_name' => 'Visit https://spam.example'], 'full_name'],
    'future date of birth' => [['date_of_birth' => '2999-01-01'], 'date_of_birth'],
    'invalid date of birth' => [['date_of_birth' => '1992-02-31'], 'date_of_birth'],
    'unknown gender' => [['gender' => 'x'], 'gender'],
    'missing father name' => [['father_name' => ''], 'father_name'],
    'short phone' => [['contact_number' => '12345'], 'contact_number'],
    'letters in alternative phone' => [['alternate_number' => '98765abcde'], 'alternate_number'],
    'header injection in email' => [['email' => "a@example.com\r\nBcc: b@example.com"], 'email'],
    'header injection in position' => [['applied_for' => "Teacher\r\nBcc: b@example.com"], 'applied_for'],
    'missing experience' => [['experience' => ''], 'experience'],
    'missing qualification' => [['qualification' => ''], 'qualification'],
    'unknown subject' => [['teaching_subject' => 'Astrology'], 'teaching_subject'],
    'missing previous school' => [['previous_school' => ''], 'previous_school'],
    'missing locality' => [['locality' => ''], 'locality'],
    'missing remarks' => [['remarks' => ''], 'remarks'],
    'missing file' => [['resume' => null], 'resume'],
]);

it('rejects unsafe or oversized files', function (UploadedFile $file): void {
    sendResume(['resume' => $file])->assertRedirect(route('resume').'#resume-form')->assertSessionHasErrors('resume');

    expect(Resume::count())->toBe(0)
        ->and(Storage::disk('local')->allFiles())->toBe([]);
})->with([
    'php renamed to pdf' => fn () => resumeFile('cv.pdf', '<?php echo 1;'),
    'pdf content with php extension' => fn () => resumePdf('cv.php'),
    'html' => fn () => resumeFile('cv.html', '<html><script>alert(1)</script></html>'),
    'broken image' => fn () => resumeFile('cv.png', "\x89PNG\r\n\x1a\n\0\0\0\rIHDR\0\0\0\x01\0\0\0\x01\x08\x02\0\0\0"),
    'over 5 MB' => fn () => UploadedFile::fake()->image('cv.jpg')->size(5121),
]);

it('keeps the typed values and asks for the file again after an error', function (): void {
    $this->followingRedirects();

    sendResume(['contact_number' => '123'])
        ->assertSee('Please enter a 10-digit phone number.')
        ->assertSee('choose your resume file again')
        ->assertSee('value="Gurleen Kaur"', false)
        ->assertSee('<option value="Science" selected>Science</option>', false);
});

it('silently drops spam: honeypot, instant or missing time token', function (array $input): void {
    sendResume($input)->assertSessionHas('resume_status', true);

    expect(Resume::count())->toBe(0)
        ->and(Storage::disk('local')->allFiles())->toBe([]);
    Mail::assertNothingSent();
})->with([
    'honeypot' => [['website' => 'http://spam.example']],
    'submitted instantly' => fn () => ['form_token' => Crypt::encryptString((string) now()->getTimestamp())],
    'missing token' => [['form_token' => null]],
]);

it('limits automatic replies to 2 per address and the form to 5 per IP per hour', function (): void {
    foreach (range(1, 5) as $i) {
        sendResume()->assertRedirect();
    }
    sendResume()->assertStatus(429);

    expect(Resume::count())->toBe(5);
    Mail::assertSent(ResumeOfficeNotice::class, 5);
    Mail::assertSent(ResumeReceipt::class, 2);
});

it('uses the subjects the admin saved', function (): void {
    actingAsAdmin(createAdmin('editor'))->put(adminUrl('content/resume_page'), [
        'content' => array_merge(config('site.resume_page'), [
            'subjects' => "Music\nArt",
            'reply_text' => 'Thanks for applying.',
        ]),
    ])->assertSessionHasNoErrors();
    $this->flushSession();
    auth('admin')->logout();

    $this->get('/resume')->assertSee('<option value="Music" >Music</option>', false)->assertDontSee('Punjabi</option>', false);
    sendResume(['teaching_subject' => 'Science'])->assertSessionHasErrors('teaching_subject');
    sendResume(['teaching_subject' => 'Music'])->assertSessionHasNoErrors();
});
