<?php

declare(strict_types=1);

namespace App\Http\Requests\Admin;

use App\Models\Admin;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

class UpdateAdminRequest extends FormRequest
{
    public function authorize(): bool
    {
        $target = $this->route('admin');

        return $target instanceof Admin && ($this->user('admin')?->can('update', $target) ?? false);
    }

    /** @return array<string, mixed> */
    public function rules(): array
    {
        /** @var Admin $target */
        $target = $this->route('admin');

        return [
            'name' => ['required', 'string', 'max:120'],
            'email' => ['required', 'string', 'email:rfc,strict', 'max:255', Rule::unique('admins', 'email')->ignore($target->id)],
            'role' => ['nullable', 'string', Rule::in(['super-admin', 'editor', 'viewer'])],
            'is_active' => ['nullable', 'boolean'],
        ];
    }

    /** @return array<int, \Closure(Validator): void> */
    public function after(): array
    {
        return [function (Validator $validator): void {
            /** @var Admin $target */
            $target = $this->route('admin');

            $demoting = $target->hasRole('super-admin')
                && ($this->input('role') !== null && $this->input('role') !== 'super-admin'
                    || $this->has('is_active') && ! $this->boolean('is_active'));

            if ($demoting && Admin::role('super-admin')->where('is_active', true)->count() <= 1) {
                $validator->errors()->add('role', 'At least one active super-admin is required.');
            }
        }];
    }
}
