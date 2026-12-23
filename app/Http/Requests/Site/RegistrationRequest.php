<?php

declare(strict_types=1);

namespace App\Http\Requests\Site;

use App\Http\Requests\Concerns\ChecksRecaptcha;
use App\Models\Registration;
use App\Services\Cms\SiteContent;
use App\Services\Security\Recaptcha;
use App\Services\Security\SpamGuard;
use Closure;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class RegistrationRequest extends FormRequest
{
    use ChecksRecaptcha;

    /** Per file (photo and DMC). */
    public const MAX_FILE_KILOBYTES = 5120;

    /** These go into the email subject, the admin list or both: one line, no control characters. */
    private const SINGLE_LINE = 'not_regex:/[\x00-\x1F\x7F]/';

    public function authorize(): bool
    {
        return true;
    }

    /** Aadhaar numbers are often typed as 1234 5678 9012. */
    protected function prepareForValidation(): void
    {
        $aadhaar = $this->input('aadhaar_number');

        if (is_string($aadhaar)) {
            $this->merge(['aadhaar_number' => str_replace(' ', '', $aadhaar) ?: null]);
        }
    }

    /**
     * @return array<string, array<int, ValidationRule|Closure|string|object>>
     */
    public function rules(SiteContent $content, SpamGuard $spamGuard, Recaptcha $recaptcha): array
    {
        $name = ['required', 'string', 'max:120', 'regex:'.ContactMessageRequest::NAME_PATTERN];
        $line = fn (int $max): array => ['nullable', 'string', 'max:'.$max, self::SINGLE_LINE];
        $mobile = ['string', 'regex:/^[0-9]{10}$/D'];
        $class = ['string', 'max:255', Rule::in((array) ($content->section('registration_page')['classes'] ?? []))];
        $marks = ['nullable', 'numeric', 'decimal:0,2', 'min:0', 'max:99999'];

        return [
            'full_name' => $name,
            'gender' => ['required', 'string', Rule::in(Registration::GENDERS)],
            'class' => ['required', ...$class],
            // Extension and real content type must both match.
            'photo' => ['nullable', 'file', 'extensions:jpg,jpeg,png', 'mimetypes:image/jpeg,image/png', 'max:'.self::MAX_FILE_KILOBYTES],
            'date_of_birth' => ['nullable', 'date_format:Y-m-d', 'before:today', 'after:1980-01-01'],
            'aadhaar_number' => ['nullable', 'string', 'regex:/^[0-9]{12}$/D'],
            'category' => ['nullable', 'string', Rule::in(Registration::CATEGORIES)],
            'religion' => ['nullable', 'string', Rule::in(Registration::RELIGIONS)],
            'previous_school' => $line(160),
            'previous_class' => ['nullable', ...$class],
            'leaving_reason' => ['required', 'string', 'max:255', self::SINGLE_LINE],
            'total_marks' => $marks,
            'obtained_marks' => [...$marks, Rule::when(is_numeric($this->input('total_marks')), 'lte:total_marks')],
            'percentage' => ['nullable', 'numeric', 'decimal:0,2', 'min:0', 'max:100'],
            'dmc' => ['nullable', 'file', 'extensions:pdf,jpg,jpeg,png', 'mimetypes:application/pdf,image/jpeg,image/png', 'max:'.self::MAX_FILE_KILOBYTES],
            'father_name' => $name,
            'mother_name' => $name,
            'father_mobile' => ['required', ...$mobile],
            'mother_mobile' => ['nullable', ...$mobile],
            'father_occupation' => $line(120),
            'mother_occupation' => $line(120),
            'father_qualification' => $line(120),
            'mother_qualification' => $line(120),
            'family_income' => $line(60),
            'medical_history' => $line(500),
            'alternate_contact' => ['nullable', ...$mobile],
            'address' => $line(255),
            // The 4-digit code is only shown while reCAPTCHA is off.
            'captcha' => $recaptcha->enabled() ? ['exclude'] : ['required', 'string', function (string $attribute, mixed $value, Closure $fail) use ($spamGuard): void {
                $token = $this->input(SpamGuard::TOKEN);

                if (! is_string($token) || ! is_string($value) || ! hash_equals($spamGuard->code($token), trim($value))) {
                    $fail('Please enter the code shown.');
                }
            }],
            'website' => ['nullable', 'string', 'max:255'],
            'form_token' => ['nullable', 'string', 'max:1024'],
        ];
    }

    /** @return array<string, string> */
    public function messages(): array
    {
        $limit = (self::MAX_FILE_KILOBYTES / 1024).' MB.';

        return [
            'full_name.regex' => 'Please use letters only.',
            'father_name.regex' => 'Please use letters only.',
            'mother_name.regex' => 'Please use letters only.',
            'class.*' => 'Please select a class.',
            'previous_class.*' => 'Please select a class.',
            'photo.*' => 'Please upload a JPG or PNG photo of up to '.$limit,
            'dmc.*' => 'Please upload a PDF, JPG or PNG file of up to '.$limit,
            'date_of_birth.*' => 'Please enter a valid date of birth.',
            'aadhaar_number.*' => 'Please enter the 12-digit Aadhaar number.',
            'obtained_marks.lte' => 'Obtained marks cannot be more than total marks.',
            'father_mobile.*' => 'Please enter a 10-digit mobile number.',
            'mother_mobile.*' => 'Please enter a 10-digit mobile number.',
            'alternate_contact.*' => 'Please enter a 10-digit phone number.',
            'captcha.required' => 'Please enter the code shown.',
            '*.not_regex' => 'Please keep this on one line.',
        ];
    }

    /** @return array<string, string> */
    public function attributes(): array
    {
        return ['leaving_reason' => 'reason for leaving'];
    }

    protected function getRedirectUrl(): string
    {
        return route('registration').'#registration-form';
    }
}
