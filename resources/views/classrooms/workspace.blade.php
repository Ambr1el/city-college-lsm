@extends('layouts.app', ['preview' => false, 'portal' => $portal, 'title' => $classroom->name, 'pageHeading' => 'Classroom'])

@section('content')
<header class="classroom-hero">
    <div class="classroom-text">
        <span class="eyebrow">{{ $classroom->section }}</span>
        <h1>{{ $classroom->name }}</h1>
        <p>{{ $classroom->teacher->name }} · {{ $classroom->semester }} · {{ $classroom->academic_year }}</p>
    </div>
    <div class="classroom-hero-actions">
        <a class="button button-secondary" href="{{ route($portal.'.messages') }}">{{ $portal === 'teacher' ? 'Student Inquiries' : 'Message Teacher' }}</a>
    </div>
</header>

<nav class="classroom-tabs" aria-label="Classroom sections">
    @foreach (['stream' => 'Stream', 'classwork' => 'Classwork', 'people' => 'People'] as $key => $label)
        <a href="{{ route($portal.'.classrooms.show', ['classroom' => $classroom, 'tab' => $key]) }}"
            @class(['is-active' => $tab === $key])
            @if ($tab === $key) aria-current="page" @endif>{{ $label }}</a>
    @endforeach
</nav>

@foreach ($errors->all() as $error)
    <p role="alert" class="classroom-error">{{ $error }}</p>
@endforeach

@if ($tab === 'stream')
    <div class="stream-layout">
        <div>
            <form class="post-composer" method="POST" action="{{ route($portal.'.classrooms.posts.store', $classroom) }}">
                @csrf
                <label for="post-body" class="classroom-label">Share with your class</label>
                <textarea id="post-body" name="body" maxlength="5000" required>{{ old('body') }}</textarea>
                <div class="post-composer-footer">
                    @if ($portal === 'teacher')
                        <label class="classroom-muted">
                            Post type
                            <select name="type" class="classroom-post-type">
                                <option value="discussion">Discussion</option>
                                <option value="announcement" @selected(old('type') === 'announcement')>Announcement</option>
                            </select>
                        </label>
                    @else
                        <input type="hidden" name="type" value="discussion">
                    @endif
                    <button class="button button-primary" type="submit">Publish</button>
                </div>
            </form>
            <div class="discussion-feed">
                @forelse ($posts as $post)
                    <article @class(['discussion-post classroom-text', 'teacher-announcement' => $post->type === 'announcement'])>
                        <header>
                            <div>
                                <strong>{{ $post->author->name }}</strong>
                                <span>{{ $post->created_at->format('M j, Y') }}</span>
                            </div>
                            @if ($post->type === 'announcement')
                                <span class="announcement-label">Announcement</span>
                            @elseif ($post->type === 'assignment')
                                <span class="announcement-label">Assignment</span>
                            @endif
                        </header>
                        @if ($post->type === 'assignment')
                            <p><a class="classroom-link" href="{{ route($portal.'.classrooms.assignments.show', [$classroom, $post]) }}">{{ $post->title }}</a></p>
                        @else
                            <p>{{ $post->body }}</p>
                        @endif
                    </article>
                @empty
                    <p class="content-panel">The stream is empty. Share the first post with your class.</p>
                @endforelse
                {{ $posts->links('classrooms.pagination') }}
            </div>
        </div>
        <aside class="stream-sidebar">
            @if ($portal === 'teacher')
                <div class="content-panel">
                    <h2>Joining code</h2>
                    <p class="classroom-code">{{ $classroom->joining_code }}</p>
                    <p>Share this code with students so they can request to join.</p>
                </div>
            @endif
            <div class="content-panel classroom-text">
                <h2>Class details</h2>
                <p>{{ $classroom->class_schedule }}</p>
                <p class="classroom-preserve-lines">{{ $classroom->description }}</p>
            </div>
        </aside>
    </div>
@elseif ($tab === 'classwork')
    @if ($portal === 'teacher')
        <details id="new-assignment" class="content-panel classroom-spaced" @if ($errors->any() || request()->boolean('create')) open @endif>
            <summary class="classroom-summary">Create assignment</summary>
            <form class="classroom-top-gap" method="POST" action="{{ route('teacher.classrooms.posts.store', $classroom) }}">
                @csrf
                <input type="hidden" name="type" value="assignment">
                <div class="form-grid">
                    <label>Title <input name="title" value="{{ old('title') }}" maxlength="255" required></label>
                    <label>Due date (optional) <input type="date" name="due_on" value="{{ old('due_on') }}"></label>
                    <label class="form-span">Instructions <textarea name="body" maxlength="5000" required>{{ old('body') }}</textarea></label>
                </div>
                <button class="button button-primary" type="submit">Publish assignment</button>
            </form>
        </details>
    @endif
    <div class="discussion-feed">
        @forelse ($posts as $post)
            <article class="resource-card classroom-text">
                <h3><a class="classroom-link" href="{{ route($portal.'.classrooms.assignments.show', [$classroom, $post]) }}">{{ $post->title }}</a></h3>
                <p>{{ $post->due_on ? 'Due '.$post->due_on->format('M j, Y') : 'No due date' }}</p>
                <p>
                    @if ($portal === 'teacher')
                        {{ $post->submissions_count }} {{ Str::plural('submission', $post->submissions_count) }}
                    @else
                        {{ $post->submissions_count ? 'Submitted' : 'Not submitted' }}
                    @endif
                </p>
            </article>
        @empty
            <p class="content-panel">No assignments have been published yet.</p>
        @endforelse
        {{ $posts->links('classrooms.pagination') }}
    </div>
@else
    <div class="discussion-feed">
        <section class="content-panel">
            <h2>Teacher</h2>
            <p>{{ $classroom->teacher->name }}</p>
        </section>
        <section class="content-panel">
            <h2>Students</h2>
            <ul class="classroom-roster">
                @forelse ($members as $member)
                    <li>{{ $member->student->name }}</li>
                @empty
                    <li>No students have joined yet.</li>
                @endforelse
            </ul>
            {{ $members->links('classrooms.pagination') }}
        </section>
    </div>
@endif
@endsection
