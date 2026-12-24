<x-layout title="Reset password">
    <h1>Reset password</h1>
    <form method="post" action="{{ route('password.update') }}" class="card narrow spaced">
        @csrf
        <input type="hidden" name="token" value="{{ $token }}">
        <x-form-error field="token" />
        <div class="field">
            <label for="email">Email</label>
            <input class="control" type="email" id="email" name="email" autocomplete="email" value="{{ is_string($email = old('email', request()->query('email'))) ? $email : '' }}" required>
            <x-form-error field="email" />
        </div>
        <div class="field">
            <label for="password">New password</label>
            <input class="control" type="password" id="password" name="password" autocomplete="new-password" minlength="8" required>
            <x-form-error field="password" />
        </div>
        <div class="field">
            <label for="password_confirmation">Confirm new password</label>
            <input class="control" type="password" id="password_confirmation" name="password_confirmation" autocomplete="new-password" required>
        </div>
        <button type="submit" class="primary">Reset password</button>
        <p><a href="{{ route('password.request') }}">Request a new reset link</a></p>
    </form>
</x-layout>
