<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>{{ $title ?? 'Miner Manager' }}</title>
    <style>
        :root { --bg:#0f1420; --card:#171c27; --muted:#8b93a7; --text:#e8ebf2; --accent:#f5a524; --err:#ff6b6b; --ok:#3ecf8e; }
        * { box-sizing: border-box; }
        body { margin:0; font-family: system-ui, -apple-system, Segoe UI, Roboto, sans-serif; background:var(--bg); color:var(--text); }
        header { display:flex; align-items:center; justify-content:space-between; padding:14px 24px; background:var(--card); border-bottom:1px solid #232a3a; }
        header a { color:var(--text); text-decoration:none; margin-right:16px; }
        header .brand { font-weight:700; color:var(--accent); }
        main { max-width: 980px; margin: 32px auto; padding: 0 16px; }
        .card { background:var(--card); border:1px solid #232a3a; border-radius:12px; padding:20px; margin-bottom:20px; }
        h1, h2 { margin-top:0; }
        label { display:block; font-size:13px; color:var(--muted); margin:10px 0 4px; }
        input { width:100%; padding:9px 11px; border-radius:8px; border:1px solid #2c3447; background:#0f1420; color:var(--text); }
        button, .btn { display:inline-block; margin-top:12px; padding:9px 16px; border:0; border-radius:8px; background:var(--accent); color:#111; font-weight:600; cursor:pointer; text-decoration:none; }
        button.link { background:none; color:var(--text); padding:0; margin:0; font-weight:400; }
        table { width:100%; border-collapse:collapse; font-size:14px; }
        th, td { text-align:left; padding:8px; border-bottom:1px solid #232a3a; vertical-align:top; }
        th { color:var(--muted); font-weight:500; }
        .inline { display:flex; gap:8px; align-items:center; }
        .inline input { margin:0; }
        .inline button { margin:0; white-space:nowrap; }
        .grid { display:grid; grid-template-columns: repeat(2, 1fr); gap: 0 16px; }
        .status { background:#12351f; color:var(--ok); padding:10px 14px; border-radius:8px; margin-bottom:16px; }
        .errors { background:#3a1717; color:var(--err); padding:10px 14px; border-radius:8px; margin-bottom:16px; }
        .muted { color:var(--muted); font-size:13px; }
        .avatar { width:72px; height:72px; border-radius:50%; object-fit:cover; background:#232a3a; }
        code { background:#0f1420; padding:2px 6px; border-radius:4px; }
    </style>
</head>
<body>
<header>
    <div>
        <a class="brand" href="{{ url('/') }}">⛏ Miner Manager</a>
        @auth
            <a href="{{ route('miners.index') }}">Miners</a>
            <a href="{{ route('profile.show') }}">Profile &amp; security</a>
        @endauth
    </div>
    <div>
        @auth
            <form method="POST" action="{{ route('logout') }}" style="display:inline">
                @csrf
                <button class="link" type="submit">Log out ({{ auth()->user()->name }})</button>
            </form>
        @else
            <a href="{{ route('login') }}">Log in</a>
            <a href="{{ route('register') }}">Register</a>
        @endauth
    </div>
</header>
<main>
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
        <div class="status">{{ $statusMessages[session('status')] ?? session('status') }}</div>
    @endif
    @if ($errors->any())
        <div class="errors">
            @foreach ($errors->all() as $error)
                <div>{{ $error }}</div>
            @endforeach
        </div>
    @endif

    @yield('content')
</main>
</body>
</html>
