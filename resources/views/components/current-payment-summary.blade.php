@props(['summaries'])

<div class="layout spaced">
    @foreach ($summaries as $label => $summary)
        <section class="card" aria-labelledby="current-{{ $summary['type'] }}">
            <h2 id="current-{{ $summary['type'] }}">{{ $label }}</h2>
            <p>{{ $summary['dates'] }}</p>
            <dl>
                <div><dt>Unpaid count</dt><dd>{{ $summary['count'] }}</dd></div>
                <div><dt>Outstanding total</dt><dd>{{ $summary['total'] }}</dd></div>
            </dl>
            <a href="{{ route('payments.index', $summary['type']) }}">View {{ str_replace('-', ' ', $summary['type']) }}</a>
        </section>
    @endforeach
</div>
