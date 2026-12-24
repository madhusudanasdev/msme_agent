@props(['entry', 'summary', 'findings', 'analyzed' => false, 'analysis' => null])

<dl>
    @foreach ($summary as $label => $amount)
        <div><dt>{{ $label }}</dt><dd>{{ $amount }}</dd></div>
    @endforeach
</dl>
<div class="analysis">
    <h2>Cash-flow findings</h2>
    @if ($findings === [])
        <p class="hint">These checks found no issues for the month.</p>
    @else
        <ol>
            @foreach ($findings as $finding)
                <li>{{ $finding }}</li>
            @endforeach
        </ol>
    @endif
</div>
<div class="analysis">
    <h2>Working capital action plan</h2>
    <p class="hint" id="gemini-disclosure">Clicking Analyze with Gemini sends this month’s saved cash-flow figures, calculated totals, and findings to Gemini.</p>
    <form method="post" action="{{ route('months.analyze', $entry) }}">
        @csrf
        <button type="submit" class="primary" aria-describedby="gemini-disclosure">Analyze with Gemini</button>
    </form>
    @if ($analyzed)
        @if ($analysis !== null)
            <p class="ai-text">{{ $analysis }}</p>
        @else
            <p class="hint" role="status">AI analysis is unavailable right now. Your cash-flow summary and findings are shown above.</p>
        @endif
    @endif
</div>
