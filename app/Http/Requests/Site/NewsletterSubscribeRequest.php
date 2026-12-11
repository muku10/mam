<?php

declare(strict_types=1);

namespace App\Http\Requests\Site;

use App\Support\SafeRedirect;
use Illuminate\Foundation\Http\FormRequest;

class NewsletterSubscribeRequest extends FormRequest
{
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
            // rfc + strict rejects CR/LF and other header-injection payloads.
            'email' => ['required', 'string', 'max:254', 'email:rfc,strict'],
            'website' => ['nullable', 'string', 'max:255'],
            'form_token' => ['nullable', 'string', 'max:1024'],
        ];
    }

    /** @return array<string, string> */
    public function messages(): array
    {
        return ['email.*' => 'Please enter a valid email address.'];
    }

    protected function getRedirectUrl(): string
    {
        return SafeRedirect::publicPage(url()->previous()).'#footer';
    }
}
