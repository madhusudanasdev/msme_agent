@props(['title'])
<!doctype html>
<html lang="en-IN">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>{{ $title }} | MSME Financial Advisory</title>
    <link rel="stylesheet" href="{{ asset('cash-flow.css') }}">
    <script src="{{ asset('cash-flow.js') }}" defer></script>
</head>
<body>
    <header class="masthead">
        <div class="wrap navigation">
            <a class="logo" href="{{ route('cash-flow.show') }}">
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
            <nav aria-label="Account" class="navigation">
                @auth
                    <a href="{{ route('dashboard') }}">Dashboard</a>
                    <a href="{{ route('months.index') }}">Monthly history</a>
                    <a href="{{ route('schemes.show') }}">Find Government Schemes</a>
                    <a href="{{ route('profile.edit') }}">Profile</a>
                    <form method="post" action="{{ route('logout') }}">
                        @csrf
                        <button type="submit" class="nav-button">Sign out</button>
                    </form>
                @else
                    <a href="{{ route('login') }}">Sign in</a>
                    <a class="register" href="{{ route('register') }}">Register</a>
                @endauth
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
