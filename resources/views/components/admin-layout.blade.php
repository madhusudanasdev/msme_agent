@props(['title'])
<!doctype html>
<html lang="en-IN">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>{{ $title }} | MSME Administration</title>
    <link rel="stylesheet" href="{{ asset('cash-flow.css') }}">
    <script src="{{ asset('cash-flow.js') }}" defer></script>
</head>
<body class="admin-area">
    <header class="admin-header">
        <div class="wrap admin-header-inner">
            <a class="logo" href="{{ route('admin.scheme-documents.index') }}">
                <div class="logo-icon">
                    <svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="lucide lucide-chart-no-axes-combined preview-icon">
                        <path d="M12 16v5" stroke="#fdb813" />
                        <path d="M16 14.639V21" stroke="#00aeef" />
                        <path d="M20 10.656V21" stroke="#00aeef" />
                        <path d="m22 3-8.646 8.646a.5.5 0 0 1-.708 0L9.354 8.354a.5.5 0 0 0-.707 0L2 15" />
                        <path d="M4 18.463V21" stroke="#fdb813" />
                        <path d="M8 14.656V21" stroke="#fdb813" />
                    </svg>
                </div>
                <div class="logo-ct">
                    <div>MSME Financial Advisory</div>
                    <span>By WebGuru Infosystems</span>
                </div>
            </a>
            <nav aria-label="Administration" class="admin-nav">
                <a href="{{ route('admin.scheme-documents.index') }}" @if (request()->routeIs('admin.scheme-documents.*')) aria-current="page" @endif>Scheme Documents</a>
                <a class="user-btn" href="{{ route('admin.users.index') }}" @if (request()->routeIs('admin.users.*')) aria-current="page" @endif>
                    <svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="lucide lucide-user preview-icon"><path d="M19 21v-2a4 4 0 0 0-4-4H9a4 4 0 0 0-4 4v2"/><circle cx="12" cy="7" r="4"/></svg>
                </a>
                <form method="post" action="{{ route('logout') }}">
                    @csrf
                    <button type="submit" class="secondary">Sign out</button>
                </form>
            </nav>
        </div>
    </header>
    <main class="wrap">
        @if (session('status'))
            <p class="notice" role="status">{{ session('status') }}</p>
        @endif
        {{ $slot }}
    </main>
</body>
</html>
