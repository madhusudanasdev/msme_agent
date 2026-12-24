<x-layout title="Find Government Schemes">
    <h1>Find Government Schemes</h1>
    <p class="intro">Search for Indian government subsidies that may fit your business.</p>

    @if (! $hasProfile)
        <section class="card narrow">
            <h2>Set up your business profile</h2>
            <p>Add your business details before searching for subsidies.</p>
            <a class="secondary button-link" href="{{ route('profile.edit') }}">Set up your business profile</a>
        </section>
    @else
        <section class="card narrow">
            <form method="post" action="{{ route('schemes.search') }}">
                @csrf
                <p class="hint" id="subsidy-search-disclosure">Searches reviewed government documents using your saved state or union territory, sector, and Udyam registration status. Relevant excerpts and those profile fields are sent to Groq for a summary.</p>
                <button type="submit" class="primary" aria-describedby="subsidy-search-disclosure">Search government subsidies</button>
            </form>
        </section>

        @if ($searched)
            @if ($result['state_without_coverage'])
                <p class="notice" role="status">The index has no reviewed state scheme documents for {{ $result['state_without_coverage'] }}. This search includes Central schemes.</p>
            @endif
            <p class="hint spaced">
                Last searched
                <time datetime="{{ $result['searched_at'] }}">{{ \Illuminate\Support\Carbon::parse($result['searched_at'])->timezone('Asia/Kolkata')->format('d M Y, H:i T') }}</time>
            </p>
            @if ($result['outcome'] === 'no_match')
                <p class="notice" role="status">The indexed sources have no supported matches for your saved profile.</p>
            @elseif ($result['outcome'] === 'index_changed')
                <p class="notice" role="status">The scheme index changed during your search. Please search again.</p>
            @elseif ($result['outcome'] === 'unavailable')
                <p class="notice" role="status">The AI summary is unavailable. You can review the official sources below.</p>
            @elseif ($result['outcome'] === 'unsupported')
                <p class="notice" role="status">The AI summary did not return a supported match. You can review the official sources below.</p>
            @endif

            @if (in_array($result['outcome'], ['unavailable', 'unsupported'], true))
                <section class="card narrow spaced">
                    <h2>Sources to review</h2>
                    <ul>
                        @foreach ($result['sources'] as $source)
                            <li><a href="{{ $source['page_url'] }}" rel="noreferrer">{{ $source['name'] }}{{ $source['page'] ? ', page '.$source['page'] : '' }}</a> (reviewed {{ $source['reviewed_on'] }})</li>
                        @endforeach
                    </ul>
                </section>
            @endif

            @foreach ($result['schemes'] as $scheme)
                <section class="card narrow spaced" aria-labelledby="subsidy-{{ $loop->iteration }}">
                    <h2 id="subsidy-{{ $loop->iteration }}">{{ $scheme['source']['name'] }}</h2>
                    <p><strong>Potential match</strong></p>
                    <h3>What the subsidy covers</h3>
                    <p>{{ $scheme['benefit'] }} <a href="{{ $scheme['source']['page_url'] }}" rel="noreferrer">Official source{{ $scheme['source']['page'] ? ', page '.$scheme['source']['page'] : '' }}</a></p>
                    <h3>Why it may fit</h3>
                    <p>{{ $scheme['fit'] }}</p>
                    <h3>What to verify</h3>
                    @if ($scheme['eligibility'])
                        <p>{{ $scheme['eligibility'] }}
                            @if ($scheme['eligibility_page'])
                                <a href="{{ $scheme['eligibility_url'] }}" rel="noreferrer">Official source, page {{ $scheme['eligibility_page'] }}</a>
                            @endif
                        </p>
                    @endif
                    <p class="hint">Confirm your eligibility and the current application window with the scheme administrator. Source reviewed {{ $scheme['source']['reviewed_on'] }}.</p>
                </section>
            @endforeach
        @endif
    @endif
</x-layout>
