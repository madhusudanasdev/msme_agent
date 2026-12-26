@php($title = (isset($entry) ? 'Edit ' : 'Add ').strtolower($type->label()))
<x-layout :$title>
    <h1>{{ $title }}</h1>
    <p><a href="{{ route('payments.index', $type->value) }}">Back to {{ strtolower($type->label()) }}s</a></p>
    <form method="post" class="card narrow spaced"
        action="{{ isset($entry) ? route('payments.update', [$type->value, $entry->id]) : route('payments.store', $type->value) }}">
        @csrf
        @isset($entry)
            @method('PUT')
        @endisset

        @foreach ([
            'party_name' => [$type->partyLabel(), $entry->party_name ?? '', 'text'],
            'reference_number' => ['Reference number', $entry->reference_number ?? '', 'text'],
            'amount' => ['Amount (INR)', $amount ?? '', 'text'],
            'due_date' => ['Due date', isset($entry) ? $entry->due_date->toDateString() : '', 'date'],
        ] as $name => [$label, $initial, $inputType])
            @php($value = old($name, $initial))
            <div class="field">
                <label for="{{ $name }}">{{ $label }}</label>
                <input class="control" type="{{ $inputType }}" id="{{ $name }}" name="{{ $name }}"
                    value="{{ is_string($value) ? $value : '' }}"
                    @if ($name === 'amount') inputmode="decimal" aria-describedby="payment-amount-hint"
                    @elseif ($inputType === 'text') maxlength="255" @endif
                    required>
                @if ($name === 'amount')
                    <p class="hint" id="payment-amount-hint">Enter a positive amount without commas, using up to two decimal places.</p>
                @endif
                <x-form-error :field="$name" />
            </div>
        @endforeach

        <button type="submit" class="primary">Save {{ strtolower($type->label()) }}</button>
    </form> 
</x-layout>
