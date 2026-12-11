<?php

declare(strict_types=1);

namespace App\Http\Requests\Admin\Auth;

use Illuminate\Foundation\Http\FormRequest;

class ConfirmPasswordRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user('admin') !== null;
    }

    /** @return array<string, mixed> */
    public function rules(): array
    {
        return [
            'password' => ['required', 'string', 'max:1024', 'current_password:admin'],
        ];
    }

    /** @return array<string, string> */
    public function messages(): array
    {
        return ['password.current_password' => 'The password is incorrect.'];
    }
}
