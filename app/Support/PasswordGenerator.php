<?php

declare(strict_types=1);

namespace App\Support;

use Illuminate\Support\Str;

final class PasswordGenerator
{
    /**
     * Random password that always satisfies the admin password policy
     * (upper, lower, digit, symbol).
     */
    public static function generate(int $length = 24): string
    {
        do {
            $password = Str::password(max(20, $length));
        } while (
            preg_match('/[a-z]/', $password) !== 1
            || preg_match('/[A-Z]/', $password) !== 1
            || preg_match('/\d/', $password) !== 1
            || preg_match('/[^a-zA-Z\d]/', $password) !== 1
        );

        return $password;
    }
}
