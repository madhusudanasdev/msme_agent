<x-layout :title="isset($entry) ? 'Edit month' : 'Add a month'">
    <h1>{{ isset($entry) ? 'Edit month' : 'Add a month' }}</h1>
    <form method="post" action="{{ isset($entry) ? route('months.update', $entry) : route('months.store') }}"
        class="card narrow spaced" id="cash-flow-form">
        @csrf
        @isset($entry)
            @method('PUT')
        @endisset
        <div class="field">
            <label for="month">Month and year</label>
            @php($month = old('month', isset($entry) ? $entry->month->format('Y-m') : ''))
            <input class="control" type="month" id="month" name="month" placeholder="YYYY-MM"
                value="{{ is_string($month) ? $month : '' }}" required>
            <x-form-error field="month" />
        </div>
        <div class="card-header spaced">
            <h2>Cash-flow figures</h2>
            <button type="button" class="secondary" id="load-sample" hidden>Load sample data</button>
        </div>
        <p class="hint" id="amount-hint">Enter amounts in INR without commas, using up to two decimal places.</p>
        <x-cash-flow-fields :fields="$fields" :prior-amounts="$priorAmounts ?? []" />
        <button type="submit" class="primary">Save month</button>
    </form>
</x-layout>
