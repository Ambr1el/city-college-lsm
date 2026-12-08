<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class AuthenticatedSessionController extends Controller
{
    public function create(): View
    {
        return view('auth.login');
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate(['login_id' => ['required', 'string', 'max:255'], 'password' => ['required', 'string'], 'remember' => ['nullable', 'boolean']]);
        $key = Str::transliterate(Str::lower($validated['login_id']).'|'.$request->ip());
        if (RateLimiter::tooManyAttempts($key, 5)) {
            throw ValidationException::withMessages(['login_id' => 'Too many login attempts. Try again in '.RateLimiter::availableIn($key).' seconds.']);
        }
        $loginId = $validated['login_id'];
        $candidates = User::where(['role' => 'student', 'student_id' => $loginId])
            ->orWhere(['role' => 'teacher', 'employee_id' => $loginId])
            ->orWhere(['role' => 'admin', 'username' => $loginId])
            ->get();

        if ($candidates->count() > 1) {
            $candidates = $candidates->filter(fn (User $user): bool => Hash::check($validated['password'], $user->password));
        }

        $user = $candidates->count() === 1 ? $candidates->first() : null;
        if (! Auth::attempt(['id' => $user?->id, 'password' => $validated['password']], $request->boolean('remember'))) {
            RateLimiter::hit($key, 60);
            throw ValidationException::withMessages(['login_id' => 'The username or ID and password did not match an account.']);
        }
        RateLimiter::clear($key);
        $request->session()->regenerate();

        return redirect()->intended(route($request->user()->role.'.dashboard'));
    }

    public function destroy(Request $request): RedirectResponse
    {
        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('login');
    }
}
