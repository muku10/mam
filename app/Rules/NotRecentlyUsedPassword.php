<?php

declare(strict_types=1);

namespace App\Rules;

use App\Models\Admin;
use Closure;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Support\Facades\Hash;

/**
 * Rejects the current password and the last N passwords (config admin.password_history).
 */
final class NotRecentlyUsedPassword implements ValidationRule
{
    public function __construct(private readonly Admin $admin) {}

    public function validate(string $attribute, mixed $value, Closure $fail): void
    {
        if (! is_string($value)) {
            return;
        }

        $hashes = $this->admin->passwordHistories()
            ->latest('id')
            ->limit((int) config('admin.password_history', 5))
            ->pluck('password')
            ->push($this->admin->password);

        foreach ($hashes as $hash) {
            if (is_string($hash) && Hash::check($value, $hash)) {
                $fail('You cannot reuse one of your last :count passwords.')->translate([
                    'count' => (string) config('admin.password_history', 5),
                ]);

                return;
            }
        }
    }
}
