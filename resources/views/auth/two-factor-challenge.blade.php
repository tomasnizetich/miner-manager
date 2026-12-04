@extends('layouts.app', ['title' => 'Two-factor authentication'])

@section('content')
<div class="card">
    <h1>Two-factor authentication</h1>
    <p class="muted">Enter the 6-digit code from your authenticator app.</p>
    <form method="POST" action="{{ url('/two-factor-challenge') }}">
        @csrf
        <label for="code">Authentication code</label>
        <input id="code" name="code" inputmode="numeric" autocomplete="one-time-code" autofocus>
        <button type="submit">Verify</button>
    </form>
    <hr>
    <p class="muted">Lost your device? Use one of your recovery codes instead.</p>
    <form method="POST" action="{{ url('/two-factor-challenge') }}">
        @csrf
        <label for="recovery_code">Recovery code</label>
        <input id="recovery_code" name="recovery_code" autocomplete="off">
        <button class="secondary" type="submit">Use recovery code</button>
    </form>
</div>
@endsection
