<x-layout title="Forgot password">
    <div class="login-outer">
        
        <form method="post" action="{{ route('password.email') }}" class="card narrow spaced">
            <h1>Forgot password?</h1>
            @csrf
            <p>Enter your account email to receive a password reset link.</p>
            <div class="field">
                <label for="email">Email</label>
                <input class="control" type="email" id="email" name="email" autocomplete="email" value="{{ is_string(old('email')) ? old('email') : '' }}" required>
                <x-form-error field="email" />
            </div>
            <button type="submit" class="primary">Send reset link</button>
            <p><a href="{{ route('login') }}">Back to sign in</a></p>
        </form>
    </div>
</x-layout>
