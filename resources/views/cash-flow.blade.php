<x-layout title="Monthly cash flow">
        <h1>Monthly cash flow</h1>
        <p class="intro">See how much cash moved through your business this month and get two suggestions for managing working capital.</p>

        <div class="layout">
            <section class="card" aria-labelledby="figures-title">
                <div class="card-header">
                    <h2 id="figures-title">Cash-flow figures</h2>
                    <button type="button" class="secondary" id="load-sample" hidden>Load sample data</button>
                </div>
                <p class="hint" id="amount-hint">Enter amounts in INR without commas, using up to two decimal places.</p>

                <form method="post" action="{{ request()->getBaseUrl() }}{{ route('cash-flow.analyze', absolute: false) }}#summary-title" class="cash-flow-form" id="cash-flow-form">
                    @csrf
                    <x-cash-flow-fields :fields="$fields" :amounts="$amounts ?? []" />
                    <button type="submit" class="primary">Analyze cash flow</button>
                </form>
            </section>

            <section class="card results" aria-labelledby="summary-title">
                <h2 id="summary-title">Cash-flow summary</h2>
                @isset($summary)
                    <dl>
                        @foreach ($summary as $label => $amount)
                            <div><dt>{{ $label }}</dt><dd>{{ $amount }}</dd></div>
                        @endforeach
                    </dl>
                    <div class="analysis">
                        <h2>Gemini analysis</h2>
                        @if ($analysis !== null)
                            <p class="ai-text">{{ $analysis }}</p>
                        @else
                            <p class="hint" role="status">AI analysis is unavailable right now. Your cash-flow summary is shown above.</p>
                        @endif
                    </div>
                @else
                    <p class="hint">Analyze your figures to see net cash flow, estimated closing cash, outstanding invoices and supplier bills here.</p>
                @endisset
            </section>
        </div>
</x-layout>
