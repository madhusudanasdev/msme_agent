@props(['fields', 'amounts' => [], 'priorAmounts' => []])
@foreach ($fields as $name => [$label, $sample])
    @php($value = $amounts[$name] ?? old($name, $priorAmounts[$name] ?? ''))
    <div class="field">
        <label for="{{ $name }}">{{ $label }}</label>
        <div class="input-wrap">
            <span aria-hidden="true">₹</span>
            <input type="text" inputmode="decimal" name="{{ $name }}" id="{{ $name }}"
                value="{{ is_scalar($value) ? $value : '' }}" data-sample="{{ $sample }}"
                aria-describedby="amount-hint{{ $errors->has($name) ? ' '.$name.'-error' : '' }}"
                @error($name) aria-invalid="true" @enderror required>
        </div>
        @error($name)
            <p class="error" id="{{ $name }}-error">{{ $message }}</p>
        @enderror
    </div>
@endforeach
