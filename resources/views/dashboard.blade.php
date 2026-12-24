<x-layout title="Dashboard">
    @if ($profile === null)
        <h1>Dashboard</h1>
        <section class="card narrow spaced">
            <p>Add your business details to save monthly cash flow and find government schemes.</p>
            <a class="primary button-link" href="{{ route('profile.edit') }}">Set up business profile</a>
        </section>
    @else
        <h1>{{ $profile->business_name }}</h1>
        <p><a href="{{ route('profile.edit') }}">Edit business profile</a></p>
        <nav class="navigation" aria-label="Dashboard actions">
            <a class="{{ $entry === null ? 'primary' : 'secondary' }} button-link" href="{{ route('months.create') }}">Add monthly cash flow</a>
            <a href="{{ route('months.index') }}">Open monthly history</a>
            <a href="{{ route('months.compare') }}">Compare two months</a>
        </nav>

        <x-current-payment-summary :summaries="$currentPayments" />

        <div class="layout spaced">
            <section class="card" aria-labelledby="dashboard-cash-flow">
                @if ($entry === null)
                    <h2 id="dashboard-cash-flow">No saved months yet</h2>
                    <p>Save a month to see your cash-flow summary and working capital findings.</p>
                @else
                    <h2 id="dashboard-cash-flow">Cash-flow summary for {{ $entry->month->format('F Y') }}</h2>
                    <form method="get" action="{{ route('dashboard') }}" class="field">
                        <label for="saved-month">Saved month</label>
                        <select id="saved-month" name="month" class="control">
                            @foreach ($months as $month)
                                <option value="{{ $month->id }}" @selected($month->id === $entry->id)>{{ $month->month->format('F Y') }}</option>
                            @endforeach
                        </select>
                        <button class="secondary spaced" type="submit">View month</button>
                    </form>
                    <x-monthly-cash-flow-review :$entry :$summary :$findings />
                @endif
            </section>

            <section class="card" aria-labelledby="dashboard-schemes">
                <h2 id="dashboard-schemes">Government subsidies</h2>
                <p>Search for potentially relevant subsidies using your saved business profile.</p>
                <a href="{{ route('schemes.show') }}">Open scheme finder</a>
            </section>
        </div>
    @endif
</x-layout>
