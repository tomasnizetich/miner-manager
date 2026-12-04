<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>{{ $title ?? 'Miner Manager' }}</title>
    <link rel="stylesheet" href="{{ asset('css/app.css') }}">
</head>
<body>
<header class="site-header">
    <a class="brand" href="{{ url('/') }}" aria-label="Miner Manager home">
        <span>MINER MANAGER</span>
    </a>
    <button class="menu-toggle" type="button" aria-label="Toggle navigation" aria-expanded="false" aria-controls="site-navigation"><span></span><span></span><span></span></button>
    <nav class="site-navigation" id="site-navigation" aria-label="Main navigation">
        <div class="nav-links">
        @auth
            <a class="nav-link" @if(request()->routeIs('miners.*')) aria-current="page" @endif href="{{ route('miners.index') }}">Miners</a>
            <a class="nav-link" @if(request()->routeIs('profile.*')) aria-current="page" @endif href="{{ route('profile.show') }}">Profile &amp; security</a>
        @endauth
        </div>
        <div class="nav-actions">
        @auth
            <span class="nav-user">{{ auth()->user()->name }}</span>
            <form method="POST" action="{{ route('logout') }}">
                @csrf
                <button class="nav-cta" type="submit">Log out <span aria-hidden="true">↗</span></button>
            </form>
        @else
            <a class="nav-link" @if(request()->routeIs('login')) aria-current="page" @endif href="{{ route('login') }}">Log in</a>
            <a class="nav-cta" href="{{ route('register') }}">Register <span aria-hidden="true">↗</span></a>
        @endauth
        </div>
    </nav>
</header>
<main class="@yield('layout', auth()->check() ? 'workspace' : 'auth-workspace')">
    @if (session('status'))
        @php
            // Fortify reports some actions with status keys; show them as readable messages.
            $statusMessages = [
                'two-factor-authentication-enabled' => 'Scan the QR code below with your authenticator app, then enter a code to finish enabling 2FA.',
                'two-factor-authentication-confirmed' => 'Two-factor authentication is now active.',
                'two-factor-authentication-disabled' => 'Two-factor authentication has been disabled.',
                'recovery-codes-generated' => 'New recovery codes have been generated.',
            ];
        @endphp
        <div class="status" role="status">{{ $statusMessages[session('status')] ?? session('status') }}</div>
    @endif
    @if ($errors->any())
        <div class="errors" role="alert">
            @foreach ($errors->all() as $error)
                <div>{{ $error }}</div>
            @endforeach
        </div>
    @endif

    @yield('content')
</main>
<script>
    const toggle = document.querySelector('.menu-toggle');
    const navigation = document.querySelector('.site-navigation');
    toggle.addEventListener('click', () => {
        const open = toggle.getAttribute('aria-expanded') === 'true';
        toggle.setAttribute('aria-expanded', String(!open));
        navigation.classList.toggle('is-open', !open);
    });
    document.addEventListener('keydown', event => {
        if (event.key === 'Escape' && navigation.classList.contains('is-open')) {
            toggle.setAttribute('aria-expanded', 'false');
            navigation.classList.remove('is-open');
            toggle.focus();
        }
    });
</script>
</body>
</html>
