<?php

declare(strict_types=1);

namespace Database\Factories;

use App\Models\Registration;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/**
 * @extends Factory<Registration>
 */
class RegistrationFactory extends Factory
{
    protected $model = Registration::class;

    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'full_name' => fake()->firstName().' '.fake()->lastName(),
            'gender' => 'Female',
            'class' => 'Class 5',
            'date_of_birth' => '2016-04-15',
            'leaving_reason' => 'Family moved to Samrala',
            'father_name' => fake()->name('male'),
            'mother_name' => fake()->name('female'),
            'father_mobile' => fake()->numerify('98########'),
            'ip_address' => '203.0.113.9',
        ];
    }

    /** With a photo and DMC path (the files themselves are not created). */
    public function withFiles(): static
    {
        return $this->state(fn (): array => [
            'photo_path' => Registration::DIRECTORY.'/'.Str::uuid()->toString().'.jpg',
            'dmc_path' => Registration::DIRECTORY.'/'.Str::uuid()->toString().'.pdf',
        ]);
    }
}
