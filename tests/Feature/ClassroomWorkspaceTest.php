<?php

namespace Tests\Feature;

use App\Models\Classroom;
use App\Models\ClassroomPost;
use App\Models\ClassroomSubmission;
use App\Models\Enrollment;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ClassroomWorkspaceTest extends TestCase
{
    use RefreshDatabase;

    public function test_announcements_are_shared_with_approved_students_and_escaped(): void
    {
        $classroom = Classroom::factory()->create();
        $approved = Enrollment::factory()->for($classroom)->create(['status' => 'approved']);
        $pending = Enrollment::factory()->for($classroom)->create();
        $postUrl = route('teacher.classrooms.posts.store', $classroom);
        $body = '<script>Class update</script>';

        $this->post($postUrl)->assertRedirect(route('login'));
        $this->actingAs($classroom->teacher)->post($postUrl, ['type' => 'announcement', 'body' => $body])
            ->assertSessionHas('status');
        $this->assertDatabaseHas('classroom_posts', ['classroom_id' => $classroom->id, 'type' => 'announcement', 'body' => $body]);

        $this->actingAs($approved->student)->get(route('student.classrooms.show', $classroom))
            ->assertOk()->assertSee($body)->assertDontSee($body, false)->assertDontSee($classroom->joining_code);
        $this->actingAs($pending->student)->post(route('student.classrooms.posts.store', $classroom), ['type' => 'discussion', 'body' => 'Pending post'])
            ->assertForbidden();
    }

    public function test_only_the_owner_can_publish_assignments_and_students_can_post_to_the_stream(): void
    {
        $classroom = Classroom::factory()->create();
        $otherClassroom = Classroom::factory()->create();
        $enrollment = Enrollment::factory()->for($classroom)->create(['status' => 'approved']);
        $teacherPostUrl = route('teacher.classrooms.posts.store', $classroom);
        $studentPostUrl = route('student.classrooms.posts.store', $classroom);
        $assignment = ['type' => 'assignment', 'title' => 'Reflection', 'body' => 'Explain your answer.', 'due_on' => '2027-01-10'];

        $this->actingAs($otherClassroom->teacher)->post($teacherPostUrl, $assignment)->assertForbidden();
        $this->actingAs($enrollment->student)->post($studentPostUrl, $assignment)->assertSessionHasErrors('type');
        $this->post($studentPostUrl, ['type' => 'discussion', 'body' => 'I have a question.'])->assertRedirect();
        $this->assertDatabaseHas('classroom_posts', ['author_id' => $enrollment->student_id, 'body' => 'I have a question.']);

        $this->actingAs($classroom->teacher)->post($teacherPostUrl, ['type' => 'assignment'])->assertSessionHasErrors(['title', 'body']);
        $this->post($teacherPostUrl, $assignment)->assertRedirect(route('teacher.classrooms.show', ['classroom' => $classroom, 'tab' => 'classwork']));
        $this->assertDatabaseHas('classroom_posts', ['classroom_id' => $classroom->id, 'title' => 'Reflection']);
        $this->actingAs($enrollment->student)->get(route('student.classrooms.show', ['classroom' => $classroom, 'tab' => 'classwork']))
            ->assertOk()->assertSee('Reflection')->assertSee('Jan 10, 2027')->assertSee('Not submitted');
    }

    public function test_submissions_are_private_and_can_be_updated_without_duplicates(): void
    {
        $classroom = Classroom::factory()->create();
        $approved = Enrollment::factory()->count(2)->for($classroom)->create(['status' => 'approved']);
        $pending = Enrollment::factory()->for($classroom)->create();
        $assignment = ClassroomPost::factory()->for($classroom)->assignment()->create();
        $assignmentUrl = route('student.classrooms.assignments.show', [$classroom, $assignment]);
        $submitUrl = route('student.classrooms.assignments.submit', [$classroom, $assignment]);

        $this->actingAs($pending->student)->put($submitUrl, ['body' => 'Pending answer'])->assertForbidden();
        $this->actingAs($approved[0]->student)->put($submitUrl, [])->assertSessionHasErrors('body');
        $this->put($submitUrl, ['body' => 'First answer'])->assertRedirect($assignmentUrl);
        $this->put($submitUrl, ['body' => 'Revised answer', 'student_id' => $approved[1]->student_id])->assertRedirect($assignmentUrl);
        $this->assertDatabaseCount('classroom_submissions', 1);
        $this->assertDatabaseHas('classroom_submissions', ['student_id' => $approved[0]->student_id, 'body' => 'Revised answer']);
        $this->get($assignmentUrl)->assertOk()->assertSee('Revised answer');

        $this->actingAs($approved[1]->student)->get($assignmentUrl)->assertOk()->assertDontSee('Revised answer');
        $this->actingAs($classroom->teacher)->get(route('teacher.classrooms.assignments.show', [$classroom, $assignment]))
            ->assertOk()->assertSee('Revised answer');
    }

    public function test_assignment_routes_reject_posts_outside_the_classroom_and_non_assignments(): void
    {
        $classroom = Classroom::factory()->create();
        $student = Enrollment::factory()->for($classroom)->create(['status' => 'approved'])->student;
        $otherAssignment = ClassroomPost::factory()->assignment()->create();
        $announcement = ClassroomPost::factory()->for($classroom)->create();

        $this->actingAs($student)->get(route('student.classrooms.assignments.show', [$classroom, $otherAssignment]))->assertNotFound();
        $this->put(route('student.classrooms.assignments.submit', [$classroom, $otherAssignment]), ['body' => 'Answer'])->assertNotFound();
        $this->put(route('student.classrooms.assignments.submit', [$classroom, $announcement]), ['body' => 'Answer'])->assertNotFound();
        $this->assertDatabaseEmpty(ClassroomSubmission::class);
    }

    public function test_teacher_assignment_index_lists_only_owned_assignments(): void
    {
        $classroom = Classroom::factory()->create();
        $assignment = ClassroomPost::factory()->for($classroom)->assignment()->create(['title' => 'My assignment']);
        $other = ClassroomPost::factory()->assignment()->create(['title' => 'Other class assignment']);

        $this->actingAs($classroom->teacher)->get(route('teacher.assignments'))
            ->assertOk()->assertSee($assignment->title)->assertDontSee($other->title);
        $this->get(route('teacher.assignments.show', $assignment))
            ->assertRedirect(route('teacher.classrooms.assignments.show', [$classroom, $assignment]));
        $this->get(route('teacher.assignments.submissions', $other))->assertNotFound();
    }

    public function test_people_tab_lists_only_approved_classroom_members(): void
    {
        $classroom = Classroom::factory()->create();
        $approved = Enrollment::factory()->for($classroom)->create(['status' => 'approved']);
        $pending = Enrollment::factory()->for($classroom)->create();

        $this->actingAs($approved->student)->get(route('student.classrooms.show', ['classroom' => $classroom, 'tab' => 'people']))
            ->assertOk()->assertSee($approved->student->name)->assertSee($classroom->teacher->name)->assertDontSee($pending->student->name);
    }
}
