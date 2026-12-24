<x-layout :title="$registering ? 'Create an account' : 'Sign in'">
  <div class="login-outer">
    <form method="post" action="{{ route($registering ? 'register' : 'login') }}" class="card narrow spaced">
      <h1>{{ $registering ? 'Create an account' : 'Sign in' }}</h1>
      @csrf
      @if (!$registering && config('demo.password') && array_filter(config('demo.emails')))
      <div class="field" id="demo-logins" data-password="{{ config('demo.password') }}" hidden>
        <div>Demo logins (click to fill)</div>
        @foreach (array_filter(config('demo.emails')) as $role => $email)
          <button type="button" class="secondary" data-email="{{ $email }}">{{ $role }}</button>
        @endforeach
      </div>
      @endif
      @if ($registering)
      <div class="field">
        <label for="name">Name</label>
        <input class="control" id="name" name="name" autocomplete="name" value="{{ is_string(old('name')) ? old('name') : '' }}" required>
        <x-form-error field="name" />
      </div>
      @endif
      <div class="field">
        <label for="email">Email</label>
        <input class="control" type="email" id="email" name="email" autocomplete="username" value="{{ is_string(old('email')) ? old('email') : '' }}" required>
        <x-form-error field="email" />
      </div>
      <div class="field">
        <label for="password">Password</label>
        <div class="password-control">
          <input class="control" type="password" id="password" name="password"
          autocomplete="{{ $registering ? 'new-password' : 'current-password' }}" required>
          @unless ($registering)
          <button type="button" id="password-toggle" aria-controls="password" aria-label="Show password" hidden>
            <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor"
            stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
            <path d="M2 12s3.6-7 10-7 10 7 10 7-3.6 7-10 7S2 12 2 12Z" />
            <circle cx="12" cy="12" r="3" />
            <path class="password-toggle-slash" d="m3 3 18 18" />
          </svg>
        </button>
        @endunless
      </div>
      <x-form-error field="password" />
    </div>
      @if ($registering)
      <div class="field">
        <label for="password_confirmation">Confirm password</label>
        <input class="control" type="password" id="password_confirmation" name="password_confirmation" autocomplete="new-password" required>
      </div>
      @endif
      <button type="submit" class="primary">{{ $registering ? 'Register' : 'Sign in' }}</button>
      @unless ($registering)
      <p><a href="{{ route('password.request') }}">Forgot password?</a></p>
      @endunless
    </form>
  </div>
</x-layout>
