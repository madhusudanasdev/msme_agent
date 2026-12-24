<x-layout title="Profile">
    <h1>Profile</h1>
    <form method="post" action="{{ route('profile.personal.update') }}" class="card narrow spaced">
        @csrf
        @method('PUT')
        <h2>Personal profile</h2>
        <div class="field">
            <label for="name">Full name</label>
            @php($fullName = old('name', auth()->user()->name))
            <input class="control" id="name" name="name" value="{{ is_string($fullName) ? $fullName : '' }}" autocomplete="name" maxlength="100" required>
            <x-form-error field="name" />
        </div>
        <div class="field">
            <label for="email">Sign-in email (read-only)</label>
            <input class="control" id="email" value="{{ auth()->user()->email }}" readonly>
        </div>
        <button type="submit" class="primary">Save personal profile</button>
    </form>

    <h2>Business profile</h2>
    <form method="post" action="{{ route('profile.update') }}" class="card narrow spaced">
        @csrf
        @method('PUT')
        <div class="field">
            <label for="business_name">Business name</label>
            @php($name = old('business_name', $profile?->business_name))
            <input class="control" id="business_name" name="business_name" value="{{ is_string($name) ? $name : '' }}" required>
            <x-form-error field="business_name" />
        </div>
        @foreach ($options as $name => [$label, $choices])
            <div class="field">
                <label for="{{ $name }}">{{ $label }}</label>
                <select class="control" id="{{ $name }}" name="{{ $name }}" required>
                    <option value="">Select an option</option>
                    @foreach ($choices as $choice)
                        <option value="{{ $choice }}" @selected(old($name, $profile?->{$name}) === $choice)>{{ $choice }}</option>
                    @endforeach
                </select>
                <x-form-error :field="$name" />
            </div>
        @endforeach
        <button type="submit" class="primary">Save business profile</button>
    </form>
</x-layout>
