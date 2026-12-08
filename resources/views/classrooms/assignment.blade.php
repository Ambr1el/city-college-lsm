@extends('layouts.app', ['preview' => false, 'portal' => $portal, 'title' => $post->title, 'pageHeading' => 'Assignment'])

@section('content')
<a class="button button-secondary classroom-spaced" href="{{ route($portal.'.classrooms.show', ['classroom' => $classroom, 'tab' => 'classwork']) }}">Back to classwork</a>

<div class="discussion-feed">
    <article class="discussion-post classroom-text">
        <h1>{{ $post->title }}</h1>
        <div class="classroom-muted">{{ $classroom->name }} · {{ $post->due_on ? 'Due '.$post->due_on->format('M j, Y') : 'No due date' }}</div>
        <p>{{ $post->body }}</p>
    </article>

    @if ($portal === 'student')
        <form class="post-composer" method="POST" action="{{ route('student.classrooms.assignments.submit', [$classroom, $post]) }}">
            @csrf
            @method('PUT')
            <label for="submission-body" class="classroom-label">Your work</label>
            @if ($submission)
                <p class="classroom-submitted">Submitted</p>
            @endif
            <textarea id="submission-body" name="body" maxlength="10000" required>{{ old('body', $submission?->body) }}</textarea>
            @error('body')<p role="alert" class="classroom-error">{{ $message }}</p>@enderror
            <div class="post-composer-footer">
                <button class="button button-primary" type="submit">{{ $submission ? 'Update submission' : 'Submit work' }}</button>
            </div>
        </form>
    @else
        <h2>Student submissions</h2>
        @forelse ($submissions as $studentSubmission)
            <article class="discussion-post classroom-text">
                <header><strong>{{ $studentSubmission->student->name }}</strong></header>
                <p>{{ $studentSubmission->body }}</p>
            </article>
        @empty
            <p class="content-panel">No student submissions yet.</p>
        @endforelse
        {{ $submissions->links('classrooms.pagination') }}
    @endif
</div>
@endsection
