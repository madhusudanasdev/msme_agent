@php($title = $type->label().'s')
<x-layout :$title>
    <h1>{{ $title }}</h1>
    <a class="primary button-link" href="{{ route('payments.create', $type->value) }}">Add {{ strtolower($type->label()) }}</a>

    <section class="card spaced" aria-label="{{ $title }}">
        @if ($records->isEmpty())
            <p>No {{ strtolower($title) }} on this page.</p>
        @else
            <div class="comparison-scroll" role="region" aria-label="{{ $title }}" tabindex="0">
                <table class="comparison-table">
                    <thead>
                        <tr>
                            @foreach ($columns as $column => $label)
                                @php($nextDirection = $sort === $column && $direction === 'asc' ? 'desc' : 'asc')
                                <th scope="col" @if ($sort === $column) aria-sort="{{ $direction === 'asc' ? 'ascending' : 'descending' }}" @endif>
                                    <a href="{{ route('payments.index', ['type' => $type->value, 'sort' => $column, 'direction' => $nextDirection]) }}"
                                        aria-label="{{ $label }}, sort {{ $nextDirection === 'asc' ? 'ascending' : 'descending' }}">
                                        {{ $label }}&nbsp;<span aria-hidden="true">{{ $sort === $column ? ($direction === 'asc' ? '↑' : '↓') : '↕' }}</span>
                                    </a>
                                </th>
                            @endforeach
                            <th scope="col">Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($records as $record)
                            @php($parameters = [$type->value, $record->id])
                            <tr>
                                <th scope="row">{{ $record->party_name }}</th>
                                <td>{{ $record->reference_number }}</td>
                                <td>{{ $money->formatAmount($record->amount_paise) }}</td>
                                <td>{{ $record->due_date->format('j M Y') }}</td>
                                <td>{{ $record->status }}</td>
                                <td>
                                    <a href="{{ route('payments.edit', $parameters) }}">Edit</a>
                                    @if ($record->status === \App\Models\PaymentRecord::UNPAID)
                                        <form method="post" action="{{ route('payments.paid', $parameters) }}">
                                            @csrf
                                            <button type="submit" class="secondary">Mark as paid</button>
                                        </form>
                                    @elseif ($type === \App\Models\PaymentRecordType::SupplierBill)
                                        <form method="post" action="{{ route('payments.unpaid', $parameters) }}">
                                            @csrf
                                            <button type="submit" class="secondary">Mark as unpaid</button>
                                        </form>
                                    @endif
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        @endif

        @if ($records->hasPages() || $records->currentPage() > 1)
            <nav class="navigation spaced" aria-label="Pagination">
                @if ($records->previousPageUrl())
                    <a href="{{ $records->previousPageUrl() }}">Previous page</a>
                @endif
                @if ($records->nextPageUrl())
                    <a href="{{ $records->nextPageUrl() }}">Next page</a>
                @endif
            </nav>
        @endif
    </section>
</x-layout>
