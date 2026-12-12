<?php

declare(strict_types=1);

namespace Database\Factories;

use App\Models\Resume;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/**
 * @extends Factory<Resume>
 */
class ResumeFactory extends Factory
{
    protected $model = Resume::class;

    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'full_name' => fake()->firstName().' '.fake()->lastName(),
            'date_of_birth' => '1992-04-15',
            'gender' => 'Female',
            'father_name' => fake()->name('male'),
            'contact_number' => fake()->numerify('98########'),
            'alternate_number' => fake()->numerify('97########'),
            'email' => fake()->unique()->safeEmail(),
            'applied_for' => 'Science Teacher',
            'experience' => '5 years',
            'qualification' => 'M.Sc., B.Ed.',
            'teaching_subject' => 'Science',
            'previous_school' => 'Govt. Senior Secondary School',
            'locality' => 'Samrala',
            'remarks' => 'Available from April.',
            'file_path' => Resume::DIRECTORY.'/'.Str::uuid()->toString().'.pdf',
            'ip_address' => '203.0.113.9',
        ];
    }
}
