<?php

declare(strict_types=1);

namespace App\Http\Requests\Site;

use App\Http\Requests\Concerns\ChecksRecaptcha;
use App\Models\Resume;
use App\Services\Cms\SiteContent;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class ResumeRequest extends FormRequest
{
    use ChecksRecaptcha;

    public const MAX_FILE_KILOBYTES = 5120;

    /** These go into email subjects, the admin list or both: one line, no control characters. */
    private const SINGLE_LINE = 'not_regex:/[\x00-\x1F\x7F]/';

    public function authorize(): bool
    {
        return true;
    }

    /**
     * @return array<string, array<int, ValidationRule|string|object>>
     */
    public function rules(SiteContent $content): array
    {
        $name = ['required', 'string', 'max:120', 'regex:'.ContactMessageRequest::NAME_PATTERN];
        $line = fn (int $max): array => ['required', 'string', 'max:'.$max, self::SINGLE_LINE];

        return [
            'full_name' => $name,
            'date_of_birth' => ['required', 'date_format:Y-m-d', 'before:today', 'after:1920-01-01'],
            'gender' => ['nullable', 'string', Rule::in(Resume::GENDERS)],
            'father_name' => $name,
            'contact_number' => ['required', 'string', 'regex:/^[0-9]{10}$/D'],
            'alternate_number' => ['required', 'string', 'regex:/^[0-9]{10}$/D'],
            // rfc + strict rejects CR/LF and other header-injection payloads.
            'email' => ['required', 'string', 'max:254', 'email:rfc,strict'],
            'applied_for' => $line(120),
            'experience' => $line(120),
            'qualification' => $line(160),
            'teaching_subject' => ['required', 'string', 'max:255', Rule::in((array) ($content->section('resume_page')['subjects'] ?? []))],
            'previous_school' => $line(160),
            'locality' => $line(120),
            // Extension and real content type must both match.
            'resume' => ['required', 'file', 'extensions:pdf,jpg,jpeg,png', 'mimetypes:application/pdf,image/jpeg,image/png', 'max:'.self::MAX_FILE_KILOBYTES],
            'remarks' => ['required', 'string', 'max:2000'],
            'website' => ['nullable', 'string', 'max:255'],
            'form_token' => ['nullable', 'string', 'max:1024'],
        ];
    }

    /** @return array<string, string> */
    public function messages(): array
    {
        $file = 'Please upload a PDF, JPG or PNG file of up to '.(self::MAX_FILE_KILOBYTES / 1024).' MB.';

        return [
            'full_name.regex' => 'Please use letters only.',
            'father_name.regex' => 'Please use letters only.',
            'date_of_birth.*' => 'Please enter a valid date of birth.',
            'contact_number.*' => 'Please enter a 10-digit phone number.',
            'alternate_number.*' => 'Please enter a 10-digit phone number.',
            'email.*' => 'Please enter a valid email address.',
            'teaching_subject.*' => 'Please select a subject.',
            'resume.*' => $file,
            '*.not_regex' => 'Please keep this on one line.',
        ];
    }

    protected function getRedirectUrl(): string
    {
        return route('resume').'#resume-form';
    }
}
