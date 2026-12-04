@extends('layouts.app', ['title' => 'Confirm password'])
@section('layout', 'auth-workspace')

@section('content')
<div class="card">
    <h1>Confirm your password</h1>
    <p class="muted">This is a secure area. Please confirm your password to continue.</p>
    <form method="POST" action="{{ url('/user/confirm-password') }}">
        @csrf
        <label for="password">Password</label>
        <input id="password" type="password" name="password" required autofocus autocomplete="current-password">
        <button type="submit">Confirm</button>
    </form>
</div>
@endsection
