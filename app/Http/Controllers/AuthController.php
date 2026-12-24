<?php

namespace App\Http\Controllers;

use App\Models\User;
use Illuminate\Auth\Events\PasswordReset;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Password;
use Illuminate\Validation\ValidationException;
use Symfony\Component\Mailer\Exception\TransportExceptionInterface;

class AuthController extends Controller
{
    public function register(Request $request): RedirectResponse
    {
        $this->normalizeEmail($request);
        $data = $request->validate([
            'name' => ['required', 'string', 'max:100'],
            'email' => ['required', 'string', 'email', 'max:254', 'unique:users,email'],
            'password' => ['bail', 'required', 'string', 'min:8', 'confirmed', $this->passwordLength(...)],
        ]);
        $data['password'] = Hash::make($data['password']);

        try {
            $user = User::create($data);
        } catch (UniqueConstraintViolationException) {
            throw ValidationException::withMessages(['email' => 'This email address is already registered.']);
        }

        Auth::login($user);
        $request->session()->regenerate();

        return redirect()->route('profile.edit');
    }

    public function login(Request $request): RedirectResponse
    {
        $this->normalizeEmail($request);
        $credentials = $request->validate([
            'email' => ['required', 'string', 'email', 'max:254'],
            'password' => ['bail', 'required', 'string', $this->passwordLength(...)],
        ]);

        if (! Auth::attemptWhen($credentials, function (User $user): bool {
            if ($user->suspended_at !== null) {
                throw ValidationException::withMessages([
                    'email' => 'Your account is suspended. Contact your administrator to request reactivation.',
                ]);
            }

            return true;
        })) {
            throw ValidationException::withMessages(['email' => 'The email or password is incorrect.']);
        }

        $request->session()->regenerate();

        $request->session()->put('account_session_version', Auth::user()->session_version);
        if (Auth::user()->is_scheme_admin) {
            $request->session()->forget('url.intended');

            return redirect()->route('admin.scheme-documents.index');
        }

        return redirect()->intended(route('months.index'));
    }

    public function logout(Request $request): RedirectResponse
    {
        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('login');
    }

    public function sendPasswordResetLink(Request $request): RedirectResponse
    {
        $this->normalizeEmail($request);
        $credentials = $request->validate([
            'email' => ['required', 'string', 'email', 'max:254'],
        ]);

        try {
            Password::sendResetLink($credentials);
        } catch (TransportExceptionInterface) {
            Log::warning('Password reset email could not be delivered.');
        }

        return back()->with('status', 'If an account exists for that email, you will receive a password reset link.');
    }

    public function resetPassword(Request $request): RedirectResponse
    {
        $this->normalizeEmail($request);
        $credentials = $request->validate([
            'token' => ['required', 'string', 'max:255'],
            'email' => ['required', 'string', 'email', 'max:254'],
            'password' => ['bail', 'required', 'string', 'min:8', 'confirmed', $this->passwordLength(...)],
        ]);

        $status = Password::reset($credentials, function (User $user, string $password): void {
            $user->update(['password' => Hash::make($password)]);
            event(new PasswordReset($user));
        });

        if ($status !== Password::PASSWORD_RESET) {
            return redirect()->route('password.request')->withErrors([
                'email' => 'This password reset link is invalid or expired. Request a new link.',
            ])->withInput($request->only('email'));
        }

        return redirect()->route('login')->with('status', 'Your password has been reset. Sign in with your new password.');
    }

    private function normalizeEmail(Request $request): void
    {
        if (is_string($request->input('email'))) {
            $request->merge(['email' => strtolower($request->input('email'))]);
        }
    }

    private function passwordLength(string $attribute, string $value, \Closure $fail): void
    {
        if (strlen($value) > 72 || str_contains($value, "\0")) {
            $fail('Enter a password of up to 72 bytes with no null characters.');
        }
    }
}
