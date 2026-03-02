@extends('layouts.app')

@section('title', 'Login')

@section('content')
<section class="form-shell">
    <h1>Login</h1>
    <form method="post" action="{{ route('login.submit') }}" class="stack-form">
        @csrf
        <label>Email
            <input type="email" name="email" value="{{ old('email') }}" required>
        </label>
        <label>Password
            <input type="password" name="password" required>
        </label>
        <button type="submit">Sign In</button>
    </form>
</section>
@endsection
