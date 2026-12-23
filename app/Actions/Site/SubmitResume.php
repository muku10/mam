<?php

declare(strict_types=1);

namespace App\Actions\Site;

use App\Jobs\SendResumeEmails;
use App\Models\Resume;
use App\Support\PrivateUpload;
use Illuminate\Http\Request;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Throwable;

use function Illuminate\Support\defer;

final class SubmitResume
{
    /** Automatic replies per email address per hour (stops mail-bombing an inbox). */
    private const RECEIPTS_PER_HOUR = 2;

    /**
     * Stores the application and its file, then (right after the response)
     * emails the applicant an automatic reply and the school office a copy.
     *
     * @param  array<string, string|null>  $data  validated ResumeRequest fields, without the file
     */
    public function __invoke(array $data, UploadedFile $file, Request $request): Resume
    {
        $email = Str::lower(trim((string) $data['email']));
        $singleLine = Arr::map(Arr::except($data, ['email', 'remarks']), fn (?string $value): ?string => $value === null ? null : Str::squish($value));
        $path = PrivateUpload::store($file, Resume::DIRECTORY)
            ?? throw ValidationException::withMessages(['resume' => 'This image could not be read. Please upload a PDF, JPG or PNG file.'])
                ->redirectTo(route('resume').'#resume-form');

        try {
            $resume = Resume::query()->create([
                ...$singleLine,
                'email' => $email,
                'remarks' => trim(str_replace("\r\n", "\n", (string) $data['remarks'])),
                'file_path' => $path,
                'ip_address' => $request->ip(),
                'user_agent' => Str::limit((string) $request->userAgent(), 500, ''),
            ]);
        } catch (Throwable $e) {
            PrivateUpload::delete($path);

            throw $e;
        }

        $key = 'resume-receipt:'.hash('sha256', $email);
        $sendReceipt = ! RateLimiter::tooManyAttempts($key, app()->isLocal() ? 50 : self::RECEIPTS_PER_HOUR);

        if ($sendReceipt) {
            RateLimiter::hit($key, 3600);
        }

        $id = $resume->id;
        defer(fn () => dispatch_sync(new SendResumeEmails($id, $sendReceipt)));

        return $resume;
    }
}
