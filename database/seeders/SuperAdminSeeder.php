<?php

declare(strict_types=1);

namespace Database\Seeders;

use App\Actions\Admin\ChangeAdminPassword;
use App\Models\Admin;
use App\Support\PasswordGenerator;
use Illuminate\Database\Seeder;
use Illuminate\Support\Str;
use RuntimeException;

/**
 * Creates the first super-admin from ADMIN_SEED_EMAIL with a random password
 * that is printed ONCE. Never overwrites an existing account.
 */
class SuperAdminSeeder extends Seeder
{
    public function run(ChangeAdminPassword $changePassword): void
    {
        $email = config('admin.seed.email');

        if (! is_string($email) || filter_var($email, FILTER_VALIDATE_EMAIL) === false) {
            throw new RuntimeException('Set a valid ADMIN_SEED_EMAIL in .env before seeding.');
        }

        $email = Str::lower($email);

        if (Admin::query()->where('email', $email)->exists()) {
            $this->command?->warn("Super-admin {$email} already exists; nothing changed.");

            return;
        }

        $password = PasswordGenerator::generate(24);

        $admin = new Admin;
        $admin->fill(['name' => (string) config('admin.seed.name', 'Super Admin'), 'email' => $email]);
        $admin->forceFill(['password' => $password, 'is_active' => true, 'must_change_password' => true]);
        $admin->save();

        $changePassword($admin, $password, $admin, requireChangeOnNextLogin: true);
        $admin->assignRole('super-admin');

        $this->command?->newLine();
        $this->command?->warn('  Super-admin created. This password is shown ONCE. Store it securely now.');
        $this->command?->line('  Login URL : '.url('/'.config('admin.path').'/login'));
        $this->command?->line("  Email     : {$email}");
        $this->command?->line("  Password  : {$password}");
        $this->command?->warn('  You must set up 2FA and change this password at first sign-in.');
        $this->command?->newLine();
    }
}
