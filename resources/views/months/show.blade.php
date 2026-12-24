<x-layout :title="$entry->month->format('F Y')">
    <h1>{{ $entry->month->format('F Y') }}</h1>
    <p><a href="{{ route('dashboard', ['month' => $entry->id]) }}">View this month on the dashboard</a></p>
    <div class="layout spaced">
        <section class="card" aria-labelledby="figures-title">
            <div class="card-header">
                <h2 id="figures-title">Saved figures</h2>
                <a class="secondary button-link" href="{{ route('months.edit', $entry) }}">Edit month</a>
            </div>
            <dl>
                @foreach (array_diff_key($figures, $summary) as $label => $amount)
                    <div><dt>{{ $label }}</dt><dd>{{ $amount }}</dd></div>
                @endforeach
            </dl>
        </section>
        <section class="card" aria-labelledby="summary-title">
            <h2 id="summary-title">Cash-flow summary</h2>
            <x-monthly-cash-flow-review :$entry :$summary :$findings :$analyzed :$analysis />
        </section>
    </div>
    @if ($currentPayments !== null)
        <x-current-payment-summary :summaries="$currentPayments" />
    @endif
</x-layout>
