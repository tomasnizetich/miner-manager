@extends('layouts.app', ['title' => 'Profile & security'])

@section('content')
<div class="page-heading">
    <p class="eyebrow">Account settings</p>
    <h1>Profile &amp; security</h1>
    <p>Manage your personal information and account protection.</p>
</div>
<div class="profile-grid">
<div class="card">
    <h2>Profile</h2>
    <div class="inline" style="gap:16px">
        @if ($user->avatar_path)
            <img class="avatar" src="{{ route('users.avatar', $user) }}" alt="Profile picture">
        @else
            <div class="avatar" aria-hidden="true">{{ Str::upper(Str::substr($user->name, 0, 1)) }}</div>
        @endif
        <div>
            <div>{{ $user->name }}</div>
            <div class="muted">{{ $user->email }}</div>
        </div>
    </div>

    <form method="POST" action="{{ route('profile.avatar.store') }}" enctype="multipart/form-data" style="margin-top:16px">
        @csrf
        <label for="avatar">Profile picture (JPG, PNG or WebP, max 2 MB)</label>
        <input id="avatar" type="file" name="avatar" accept="image/jpeg,image/png,image/webp" required>
        <button type="submit">Upload</button>
    </form>
</div>

<div class="card">
    <h2>Two-factor authentication (TOTP)</h2>

    @if (! $user->two_factor_secret)
        <p class="muted">Protect your account with a code from an authenticator app (Google Authenticator, 1Password, Authy...).</p>
        <form method="POST" action="{{ url('/user/two-factor-authentication') }}">
            @csrf
            <button type="submit">Enable 2FA</button>
        </form>
    @elseif (! $user->two_factor_confirmed_at)
        <p>Scan this QR code with your authenticator app, then enter the 6-digit code to finish.</p>
        <div style="background:#fff;display:inline-block;padding:12px;max-width:100%">{!! $user->twoFactorQrCodeSvg() !!}</div>
        <p class="muted">Setup key: <code>{{ decrypt($user->two_factor_secret) }}</code></p>
        <form method="POST" action="{{ url('/user/confirmed-two-factor-authentication') }}" class="inline" style="max-width:360px">
            @csrf
            <input name="code" inputmode="numeric" autocomplete="one-time-code" aria-label="Authentication code" placeholder="123456" required>
            <button type="submit">Confirm</button>
        </form>
    @else
        <p style="color:var(--ok)">2FA is enabled.</p>
        <details>
            <summary class="muted">Show recovery codes</summary>
            <ul>
                @foreach ($user->recoveryCodes() as $code)
                    <li><code>{{ $code }}</code></li>
                @endforeach
            </ul>
        </details>
        <form method="POST" action="{{ url('/user/two-factor-authentication') }}">
            @csrf
            @method('DELETE')
            <button type="submit" style="background:#3a1717;color:var(--err)">Disable 2FA</button>
        </form>
    @endif
</div>
</div>
@endsection
