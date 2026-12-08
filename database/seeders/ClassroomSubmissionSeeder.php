<?php

namespace Database\Seeders;

use App\Models\ClassroomPost;
use App\Models\ClassroomSubmission;
use App\Models\Enrollment;
use Illuminate\Database\Seeder;

class ClassroomSubmissionSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $assignment = ClassroomPost::factory()->assignment()->create();
        $enrollment = Enrollment::factory()->create(['classroom_id' => $assignment->classroom_id, 'status' => 'approved']);

        ClassroomSubmission::factory()->create([
            'classroom_post_id' => $assignment->id,
            'student_id' => $enrollment->student_id,
        ]);
    }
}
