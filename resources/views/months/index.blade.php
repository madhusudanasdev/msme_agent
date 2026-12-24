<x-layout title="Monthly history">
    <h1>Monthly history</h1>
    <p class="intro">{{ $profile->business_name }}</p>
    <a href="{{ route('months.compare') }}">Compare two months</a>
    <section class="card narrow">
        <div class="card-header">
            <h2>Saved months</h2>
            <a class="secondary button-link" href="{{ route('months.create') }}">Add a month</a>
        </div>
        @if ($months->isEmpty())
            <p class="hint">No months saved yet.</p>
        @else
            <ul class="month-list">
                @foreach ($months as $entry)
                    <li><a href="{{ route('months.show', $entry) }}">{{ $entry->month->format('F Y') }}</a></li>
                @endforeach
            </ul>
        @endif
    </section>
</x-layout>
