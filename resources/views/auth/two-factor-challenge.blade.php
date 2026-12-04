@extends('layouts.app', ['title' => 'Two-factor authentication'])

@section('content')
<div class="card" style="max-width:420px;margin:auto">
    <h1>Two-factor authentication</h1>
    <p class="muted">Enter the 6-digit code from your authenticator app.</p>
    <form method="POST" action="{{ url('/two-factor-challenge') }}">
        @csrf
        <label for="code">Authentication code</label>
        <input id="code" name="code" inputmode="numeric" autocomplete="one-time-code" autofocus>
        <button type="submit">Verify</button>
    </form>
    <hr style="border-color:#232a3a;margin:20px 0">
    <p class="muted">Lost your device? Use one of your recovery codes instead.</p>
    <form method="POST" action="{{ url('/two-factor-challenge') }}">
        @csrf
        <label for="recovery_code">Recovery code</label>
        <input id="recovery_code" name="recovery_code" autocomplete="off">
        <button type="submit">Use recovery code</button>
    </form>
</div>
@endsection
