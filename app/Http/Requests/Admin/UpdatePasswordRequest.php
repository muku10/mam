<?php

declare(strict_types=1);

namespace App\Http\Requests\Admin;

use App\Models\Admin;
use App\Rules\NotRecentlyUsedPassword;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rules\Password;

class UpdatePasswordRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user('admin') instanceof Admin;
    }

    /** @return array<string, mixed> */
    public function rules(): array
    {
        /** @var Admin $admin */
        $admin = $this->user('admin');

        return [
            'current_password' => ['required', 'string', 'max:1024', 'current_password:admin'],
            'password' => ['required', 'string', 'confirmed', 'different:current_password', Password::defaults(), new NotRecentlyUsedPassword($admin)],
        ];
    }

    /** @return array<string, string> */
    public function messages(): array
    {
        return ['current_password.current_password' => 'The current password is incorrect.'];
    }
}
