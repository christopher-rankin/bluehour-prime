@extends('layouts.app')

@section('title', 'Register')

@section('content')
<section class="form-shell">
    <h1>Create Account</h1>
    <form method="post" action="{{ route('register.submit') }}" class="stack-form">
        @csrf
        <label>Display Name
            <input type="text" name="display_name" value="{{ old('display_name') }}" required>
        </label>
        <label>Email
            <input type="email" name="email" value="{{ old('email') }}" required>
        </label>
        <label>Password
            <input type="password" name="password" required>
        </label>
        <label>Confirm Password
            <input type="password" name="password_confirmation" required>
        </label>
        <button type="submit">Register</button>
    </form>
</section>
@endsection
