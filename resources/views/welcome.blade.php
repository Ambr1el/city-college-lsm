@extends('layouts.guest', ['title' => 'Welcome'])

@section('content')
    <div class="auth-card">
        <div class="auth-heading">
            <h1>City College LMS</h1>
            <p>Open your classrooms, read announcements, and keep up with assignments.</p>
        </div>

        @auth
            <a class="button button-primary" href="{{ route('dashboard') }}">Go to dashboard</a>
        @else
            <a class="button button-primary" href="{{ route('login') }}">Sign in</a>
        @endauth
    </div>
@endsection
