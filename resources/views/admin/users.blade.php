<x-admin-layout title="Users">
    <h1>Users</h1>

    <section class="card spaced" aria-label="Business accounts">
        <form method="get" action="{{ route('admin.users.index') }}" class="admin-search">
            <div>
                <label for="user-search">Search by name or email</label>
                <input class="control" type="search" id="user-search" name="q" value="{{ $search }}" maxlength="254"
                    @error('q') aria-invalid="true" aria-describedby="q-error" @enderror>
                <x-form-error field="q" />
            </div>
            <button type="submit" class="primary">Search</button>
            @if ($search !== '')
                <a href="{{ route('admin.users.index') }}">Clear search</a>
            @endif
        </form>
        <x-form-error field="status" />

        @if ($users->isEmpty())
            <p class="hint">No matching business accounts.</p>
        @else
            <div class="admin-table-scroll" tabindex="0" role="region" aria-label="Business accounts table">
                <table class="admin-users-table">
                    <thead>
                        <tr>
                            <th scope="col">Name</th>
                            <th scope="col">Email</th>
                            <th scope="col">Registered date</th>
                            <th scope="col">Status</th>
                            <th scope="col">Action</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($users as $user)
                            <tr>
                                <th scope="row">{{ $user->name }}</th>
                                <td><span class="account-label" aria-hidden="true">Email</span>{{ $user->email }}</td>
                                <td><span class="account-label" aria-hidden="true">Registered date</span>{{ $user->created_at?->timezone('Asia/Kolkata')->format('d M Y') ?? '—' }}</td>
                                <td><span class="account-label" aria-hidden="true">Status</span>{{ $user->suspended_at ? 'Suspended' : 'Active' }}</td>
                                <td>
                                    <form method="post" action="{{ route('admin.users.update', $user->id) }}">
                                        @csrf
                                        @method('PUT')
                                        <input type="hidden" name="status" value="{{ $user->suspended_at ? 'active' : 'suspended' }}">
                                        <input type="hidden" name="q" value="{{ $search }}">
                                        <input type="hidden" name="page" value="{{ $users->currentPage() }}">
                                        <button type="submit" class="secondary" aria-label="{{ $user->suspended_at ? 'Reactivate' : 'Suspend' }} {{ $user->name }}">{{ $user->suspended_at ? 'Reactivate' : 'Suspend' }}</button>
                                    </form>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
            @if ($users->hasPages())
                <nav class="admin-pagination" aria-label="User list pages">
                    @if ($users->previousPageUrl())
                        <a href="{{ $users->previousPageUrl() }}">Previous page</a>
                    @endif
                    <span>Page {{ $users->currentPage() }} of {{ $users->lastPage() }}</span>
                    @if ($users->nextPageUrl())
                        <a href="{{ $users->nextPageUrl() }}">Next page</a>
                    @endif
                </nav>
            @endif
        @endif
    </section>
</x-admin-layout>
