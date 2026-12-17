<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>@yield('title', 'GhostDrop — Send it. Let it disappear.')</title>
    <meta name="description" content="GhostDrop lets you share files through secret links that self-destruct after a download limit or expiry time.">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <link rel="icon" href="data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' viewBox='0 0 24 24'%3E%3Cpath fill='%238b5cf6' d='M12 2.5a7 7 0 0 0-7 7v11l2.3-1.6a1 1 0 0 1 1.2 0l1.9 1.3a1 1 0 0 0 1.2 0l1.9-1.3a1 1 0 0 1 1.2 0L19 20.5v-11a7 7 0 0 0-7-7Z'/%3E%3Ccircle cx='9.5' cy='10.5' r='1.2' fill='%23070b14'/%3E%3Ccircle cx='14.5' cy='10.5' r='1.2' fill='%23070b14'/%3E%3C/svg%3E" type="image/svg+xml">
    <link rel="stylesheet" href="{{ asset('css/app.css') }}">
</head>
<body>
    <div class="bg-glow" aria-hidden="true"></div>

    <header class="site-header">
        <div class="container header-inner">
            <a class="brand" href="{{ route('home') }}">
                <span class="brand-mark">@include('partials.ghost-icon')</span>
                <span class="brand-name">Ghost<em>Drop</em></span>
            </a>
            <nav class="site-nav" aria-label="Main navigation">
                <a href="{{ route('home') }}" class="nav-link {{ request()->routeIs('home') ? 'is-active' : '' }}">Send a file</a>
                <a href="{{ route('drops.mine') }}" class="nav-link {{ request()->routeIs('drops.mine') ? 'is-active' : '' }}">My drops</a>
            </nav>
        </div>
    </header>

    <main class="container main-content">
        @if (session('status'))
            <div class="alert alert-success" role="status">{{ session('status') }}</div>
        @endif

        @yield('content')
    </main>

    <footer class="site-footer">
        <div class="container footer-inner">
            <p>GhostDrop — files that vanish on your terms.</p>
            <p class="muted">Independent Project · TechWave Developers · 2026</p>
        </div>
    </footer>

    <script src="{{ asset('js/app.js') }}" defer></script>
</body>
</html>
