@extends('layouts.app', ['portal' => 'teacher', 'preview' => false, 'title' => 'Assignments', 'pageHeading' => 'Assignments'])

@section('content')
<div class="page-intro">
    <h1>Assignments</h1>
</div>
<section class="content-panel classroom-spaced" id="new-assignment">
    <h2>Create an assignment</h2>
    @if ($classrooms->isEmpty())
        <p>Create a classroom before publishing an assignment.</p>
        <a class="button button-primary classroom-top-gap" href="{{ route('teacher.classrooms.create') }}">Create classroom</a>
    @else
        <ul class="classroom-choices">
            @foreach ($classrooms as $classroom)
                <li><a class="button button-secondary" href="{{ route('teacher.classrooms.show', ['classroom' => $classroom, 'tab' => 'classwork', 'create' => 1]) }}#new-assignment">{{ $classroom->name }} · {{ $classroom->section }}</a></li>
            @endforeach
        </ul>
    @endif
</section>

<div class="discussion-feed">
    @forelse ($assignments as $assignment)
        <article class="resource-card classroom-text">
            <h2><a class="classroom-link" href="{{ route('teacher.classrooms.assignments.show', [$assignment->classroom, $assignment]) }}">{{ $assignment->title }}</a></h2>
            <p>{{ $assignment->classroom->name }} · {{ $assignment->submissions_count }} {{ Str::plural('submission', $assignment->submissions_count) }}</p>
        </article>
    @empty
        <p class="content-panel">You haven’t published any assignments yet.</p>
    @endforelse
    {{ $assignments->links('classrooms.pagination') }}
</div>
@endsection
