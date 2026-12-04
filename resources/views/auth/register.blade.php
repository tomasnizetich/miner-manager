@extends('layouts.app', ['title' => 'Register'])

@section('content')
<div class="card">
    <h1>Create an account</h1>
    <form method="POST" action="{{ route('register') }}">
        @csrf
        <label for="name">Name</label>
        <input id="name" name="name" value="{{ old('name') }}" required autofocus autocomplete="name">
        <label for="email">Email</label>
        <input id="email" type="email" name="email" value="{{ old('email') }}" required autocomplete="username">
        <label for="password">Password (min. 10 characters)</label>
        <input id="password" type="password" name="password" required autocomplete="new-password">
        <label for="password_confirmation">Confirm password</label>
        <input id="password_confirmation" type="password" name="password_confirmation" required autocomplete="new-password">
        <button type="submit">Register</button>
    </form>
    <p class="muted auth-footer">Already have an account? <a href="{{ route('login') }}">Log in</a></p>
</div>
@endsection
