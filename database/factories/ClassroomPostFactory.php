<?php

namespace Database\Factories;

use App\Models\Classroom;
use App\Models\ClassroomPost;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<ClassroomPost>
 */
class ClassroomPostFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'classroom_id' => Classroom::factory(),
            'author_id' => fn (array $attributes) => Classroom::findOrFail($attributes['classroom_id'])->teacher_id,
            'type' => 'announcement',
            'body' => fake()->paragraph(),
        ];
    }

    public function assignment(): static
    {
        return $this->state(fn () => [
            'type' => 'assignment',
            'title' => fake()->sentence(4),
            'due_on' => now()->addWeek()->toDateString(),
        ]);
    }
}
