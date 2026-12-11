<?php

declare(strict_types=1);

namespace Database\Factories;

use App\Models\Admin;
use Illuminate\Database\Eloquent\Factories\Factory;
use PragmaRX\Google2FA\Google2FA;

/**
 * @extends Factory<Admin>
 */
class AdminFactory extends Factory
{
    protected $model = Admin::class;

    public const PASSWORD = 'Correct-Horse-B4ttery!';

    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'name' => fake()->name(),
            'email' => fake()->unique()->safeEmail(),
            'password' => self::PASSWORD,
            'is_active' => true,
            'must_change_password' => false,
            'password_changed_at' => now(),
            'two_factor_secret' => (new Google2FA)->generateSecretKey(32),
            'two_factor_recovery_codes' => [],
            'two_factor_confirmed_at' => now(),
            'two_factor_last_timestep' => null,
            'failed_login_attempts' => 0,
            'locked_at' => null,
            'last_login_at' => null,
            'last_login_ip' => null,
        ];
    }

    public function withoutTwoFactor(): static
    {
        return $this->state(fn (): array => [
            'two_factor_secret' => null,
            'two_factor_recovery_codes' => null,
            'two_factor_confirmed_at' => null,
        ]);
    }

    public function mustChangePassword(): static
    {
        return $this->state(fn (): array => ['must_change_password' => true]);
    }

    public function locked(): static
    {
        return $this->state(fn (): array => ['locked_at' => now(), 'failed_login_attempts' => 10]);
    }
}
