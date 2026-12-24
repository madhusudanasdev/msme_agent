<x-layout title="Compare two months">
    <h1>Compare two months</h1>
    <p><a href="{{ route('months.index') }}">Back to monthly history</a></p>

    @if ($months->count() < 2)
        <section class="card narrow spaced">
            <p>You need two saved months to compare cash flow.</p>
            <a class="primary button-link" href="{{ route('months.create') }}">Add monthly cash flow</a>
        </section>
    @else
        <form method="get" action="{{ route('months.compare') }}" class="card narrow spaced">
            @foreach (['earlier' => 'Earlier month', 'later' => 'Later month'] as $field => $label)
                <div class="field">
                    <label for="{{ $field }}">{{ $label }}</label>
                    <select id="{{ $field }}" name="{{ $field }}" class="control" required
                        @error($field) aria-invalid="true" aria-describedby="{{ $field }}-error" @enderror>
                        @foreach ($months as $month)
                            <option value="{{ $month->id }}" @selected($month->id === ($field === 'earlier' ? $earlier->id : $later->id))>{{ $month->month->format('F Y') }}</option>
                        @endforeach
                    </select>
                    <x-form-error :$field />
                </div>
            @endforeach
            <button type="submit" class="secondary">Compare months</button>
        </form>

        <section class="card spaced" aria-labelledby="comparison-heading">
            <h2 id="comparison-heading">Cash-flow comparison</h2>
            <p class="hint">Change is the later amount minus the earlier amount. A positive change in cash paid means payments increased.</p>

            <div class="comparison-scroll" role="region" aria-labelledby="comparison-heading" tabindex="0">
                <table class="comparison-table">
                    <thead>
                        <tr>
                            <th scope="col">Metric</th>
                            <th scope="col">{{ $earlierLabel }}</th>
                            <th scope="col">{{ $laterLabel }}</th>
                            <th scope="col">Change</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($rows as $label => $row)
                            @if ($label === 'Outstanding customer invoices')
                                </tbody>
                                <tbody>
                                    <tr><th scope="rowgroup" colspan="4">Outstanding balances</th></tr>
                            @endif
                            <tr>
                                <th scope="row">{{ $label }}</th>
                                <td>{{ $row['earlier'] }}</td>
                                <td>{{ $row['later'] }}</td>
                                <td>{{ $row['change'] }}</td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>

            <div class="analysis">
                <p class="hint" id="comparison-disclosure">Clicking Explain what changed sends the month labels, figures in the table, and their changes to Gemini.</p>
                <form method="post" action="{{ route('months.compare.explain') }}">
                    @csrf
                    <input type="hidden" name="earlier" value="{{ $earlier->id }}">
                    <input type="hidden" name="later" value="{{ $later->id }}">
                    <button type="submit" class="secondary" aria-describedby="comparison-disclosure">Explain what changed</button>
                </form>
                @if ($analysis !== null)
                    <p class="ai-text">{{ $analysis }}</p>
                @elseif ($analyzed)
                    <p class="hint" role="status">AI explanation is unavailable right now. Your comparison is shown above.</p>
                @endif
            </div>
        </section>
    @endif
</x-layout>
