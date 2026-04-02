@extends('layouts.app')

@section('title', 'Login')

@section('content')
<section class="form-shell">
    <h1>Login</h1>
    <form
        method="post"
        action="{{ route('login.submit') }}"
        class="stack-form"
        data-refresh-csrf-on-submit="true"
        data-csrf-refresh-url="{{ route('csrf.token') }}"
    >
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

@section('scripts')
    <script src="{{ asset('js/guest-auth.js') }}?v={{ config('app.asset_version') }}"></script>
@endsection
