<?php

namespace Database\Factories;

use App\Models\ClassroomPost;
use App\Models\ClassroomSubmission;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<ClassroomSubmission>
 */
class ClassroomSubmissionFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'classroom_post_id' => ClassroomPost::factory()->assignment(),
            'student_id' => User::factory(),
            'body' => fake()->paragraph(),
        ];
    }
}
