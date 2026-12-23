<?php

declare(strict_types=1);

namespace App\Http\Requests\Site;

use App\Http\Requests\Concerns\ChecksRecaptcha;
use Illuminate\Foundation\Http\FormRequest;

class ContactMessageRequest extends FormRequest
{
    use ChecksRecaptcha;

    /** Letters (any language), spaces, dots, apostrophes and hyphens. */
    public const NAME_PATTERN = "/^[\\pL\\pM][\\pL\\pM .'’-]*$/u";

    public function authorize(): bool
    {
        return true;
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            // Names are greeted in the automatic reply, so no links or symbols.
            'first_name' => ['required', 'string', 'max:60', 'regex:'.self::NAME_PATTERN],
            'last_name' => ['required', 'string', 'max:60', 'regex:'.self::NAME_PATTERN],
            // rfc + strict rejects CR/LF and other header-injection payloads.
            'email' => ['required', 'string', 'max:254', 'email:rfc,strict'],
            // Goes into the office email's subject line: single line only.
            'subject' => ['required', 'string', 'max:150', 'not_regex:/[\r\n\x00-\x1F\x7F]/'],
            'message' => ['required', 'string', 'min:10', 'max:5000'],
            'website' => ['nullable', 'string', 'max:255'],
            'form_token' => ['nullable', 'string', 'max:1024'],
        ];
    }

    /** @return array<string, string> */
    public function messages(): array
    {
        return [
            'first_name.regex' => 'Please use letters only.',
            'last_name.regex' => 'Please use letters only.',
            'email.*' => 'Please enter a valid email address.',
            'subject.not_regex' => 'Please keep the subject on one line.',
            'message.min' => 'Please write a little more (at least 10 characters).',
        ];
    }

    /** @return array<string, string> */
    public function attributes(): array
    {
        return ['first_name' => 'first name', 'last_name' => 'last name'];
    }

    protected function getRedirectUrl(): string
    {
        return route('contact').'#contact-form';
    }
}
