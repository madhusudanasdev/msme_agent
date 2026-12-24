@props(['field'])
@error($field)
    <p class="error" id="{{ $field }}-error">{{ $message }}</p>
@enderror
