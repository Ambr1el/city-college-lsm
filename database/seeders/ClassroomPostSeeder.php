<?php

namespace Database\Seeders;

use App\Models\Classroom;
use App\Models\ClassroomPost;
use Illuminate\Database\Seeder;

class ClassroomPostSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $classroom = Classroom::factory()->create();

        ClassroomPost::factory()->for($classroom)->create();
        ClassroomPost::factory()->for($classroom)->assignment()->create();
    }
}
