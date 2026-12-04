@extends('layouts.app', ['title' => 'Log in'])

@section('content')
<div class="page-heading">
    <p class="eyebrow">Miner Manager</p>
    <h1>Welcome back</h1>
    <p>Log in to manage your mining operations.</p>
</div>
<div class="card">
    <h2>Log in</h2>
    <form method="POST" action="{{ route('login') }}">
        @csrf
        <label for="email">Email</label>
        <input id="email" type="email" name="email" value="{{ old('email') }}" placeholder="Email Address" required autofocus autocomplete="username">
        <label for="password">Password</label>
        <input id="password" type="password" name="password" placeholder="Your password" required autocomplete="current-password">
        <label class="checkbox-label"><input type="checkbox" name="remember"> Remember me</label>
        <button type="submit">Log in</button>
    </form>
    <p class="muted auth-footer">No account? <a href="{{ route('register') }}">Register</a></p>
</div>
@endsection
