<?php

use App\Models\User;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Validator;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

Artisan::command('admin:create {username} {email} {--name=System Administrator}', function (): int {
    if (! $this->input->isInteractive()) {
        $this->error('Run this command interactively to enter a password.');

        return 1;
    }

    $attributes = [
        'name' => trim($this->option('name')),
        'username' => trim($this->argument('username')),
        'email' => trim($this->argument('email')),
    ];
    $validator = Validator::make($attributes, [
        'name' => ['required', 'string', 'max:255'],
        'username' => ['required', 'alpha_dash:ascii', 'max:255', 'unique:users,username'],
        'email' => ['required', 'email', 'max:255', 'unique:users,email'],
    ]);

    if ($validator->fails()) {
        foreach ($validator->errors()->all() as $message) {
            $this->error($message);
        }

        return 1;
    }

    $password = $this->secret('Password (at least 12 characters)', false);

    if (! is_string($password) || mb_strlen($password) < 12 || strlen($password) > 72 || str_contains($password, "\0")) {
        $this->error('Use a password with at least 12 characters, at most 72 bytes, and no null bytes.');

        return 1;
    }

    if ($password !== $this->secret('Confirm password', false)) {
        $this->error('The passwords do not match.');

        return 1;
    }

    try {
        User::create([...$attributes, 'role' => 'admin', 'password' => $password]);
    } catch (UniqueConstraintViolationException) {
        $this->error('An account already uses that username or email address.');

        return 1;
    }

    $this->info('Administrator created. Sign in with username '.$attributes['username'].'.');

    return 0;
})->purpose('Create an administrator account');
