<?php

namespace App\Http\Controllers;

use App\Models\Classroom;
use App\Models\ClassroomPost;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class ClassroomPostController extends Controller
{
    public function index(Request $request): View
    {
        $teacher = $request->user();
        $classrooms = $teacher->ownedClassrooms()->orderBy('name')->get(['id', 'name', 'section']);
        $assignments = ClassroomPost::query()->where('type', 'assignment')
            ->whereHas('classroom', fn ($query) => $query->where('teacher_id', $teacher->id))
            ->with('classroom:id,name')->withCount('submissions')->latest('id')->paginate(20);

        return view('teacher.assignments.workspace', compact('classrooms', 'assignments'));
    }

    public function open(Request $request, ClassroomPost $assignment): RedirectResponse
    {
        abort_unless($assignment->type === 'assignment' && $assignment->classroom->teacher_id === $request->user()->id, 404);

        return redirect()->route('teacher.classrooms.assignments.show', [$assignment->classroom, $assignment]);
    }

    public function store(Request $request, Classroom $classroom): RedirectResponse
    {
        $user = $request->user();
        $isTeacher = $user->role === 'teacher';
        abort_unless($isTeacher ? $classroom->teacher_id === $user->id : $classroom->hasApprovedStudent($user), 403);

        $data = $request->validate([
            'type' => ['required', Rule::in($isTeacher ? ['discussion', 'announcement', 'assignment'] : ['discussion'])],
            'title' => ['exclude_unless:type,assignment', 'required', 'string', 'max:255'],
            'body' => ['required', 'string', 'max:5000'],
            'due_on' => ['exclude_unless:type,assignment', 'nullable', 'date_format:Y-m-d'],
        ]);

        $classroom->posts()->create([...$data, 'author_id' => $user->id]);

        return redirect()->route($user->role.'.classrooms.show', [
            'classroom' => $classroom,
            'tab' => $data['type'] === 'assignment' ? 'classwork' : 'stream',
        ])->with('status', 'Published to your classroom.');
    }

    public function show(Request $request, Classroom $classroom, ClassroomPost $post): View
    {
        $user = $request->user();
        $portal = $user->role;
        abort_unless($portal === 'teacher' ? $classroom->teacher_id === $user->id : $classroom->hasApprovedStudent($user), 403);
        abort_unless($post->type === 'assignment', 404);

        $submissions = $portal === 'teacher'
            ? $post->submissions()->with('student:id,name')->latest('id')->paginate(20)
            : null;
        $submission = $portal === 'student' ? $post->submissions()->where('student_id', $user->id)->first() : null;

        return view('classrooms.assignment', compact('portal', 'classroom', 'post', 'submissions', 'submission'));
    }

    public function submit(Request $request, Classroom $classroom, ClassroomPost $post): RedirectResponse
    {
        abort_unless($classroom->hasApprovedStudent($request->user()), 403);
        abort_unless($post->type === 'assignment', 404);

        $data = $request->validate(['body' => ['required', 'string', 'max:10000']]);
        $post->submissions()->updateOrCreate(['student_id' => $request->user()->id], $data);

        return redirect()->route('student.classrooms.assignments.show', [$classroom, $post])->with('status', 'Your submission was saved.');
    }
}
