<!doctype html>
@php
    $activeTheme = auth()->check() ? auth()->user()->preferredTheme() : 'light';
@endphp
<html lang="en" data-theme="{{ $activeTheme }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>@yield('title', 'Bluehour Archive')</title>
    <link rel="stylesheet" href="{{ asset('css/site.css') }}">
</head>
<body>
<header class="site-header">
    <div class="container nav-row">
        <a class="brand" href="{{ route('home') }}">Bluehour Archive</a>
        <nav>
            <a href="{{ route('home') }}">Galleries</a>
            @auth
                <a href="{{ route('account.edit') }}">Account</a>
                <a href="{{ route('upload.create') }}">Upload</a>
                <a href="{{ route('library.index') }}">Library</a>
                <a href="{{ route('galleries.create') }}">New Gallery</a>
                @if (auth()->user()->isAdmin())
                    <a href="{{ route('admin.dashboard') }}">Admin</a>
                @endif
                <span class="nav-user">
                    <img class="avatar avatar-sm" src="{{ auth()->user()->avatarUrl(64) }}" alt="{{ auth()->user()->display_name }} avatar">
                    <span>{{ auth()->user()->display_name }}</span>
                </span>
                <form method="post" action="{{ route('account.theme') }}" class="inline-form nav-theme">
                    @csrf
                    @method('PUT')
                    <input type="hidden" name="theme_preference" value="{{ auth()->user()->preferredTheme() === 'dark' ? 'light' : 'dark' }}">
                    <button type="submit" class="theme-toggle">
                        {{ auth()->user()->preferredTheme() === 'dark' ? 'Light Mode' : 'Dark Mode' }}
                    </button>
                </form>
                <form method="post" action="{{ route('logout') }}" class="inline-form nav-logout">
                    @csrf
                    <button type="submit">Logout</button>
                </form>
            @else
                <a href="{{ route('login') }}">Login</a>
                <a href="{{ route('register') }}">Register</a>
            @endauth
        </nav>
    </div>
</header>

<main class="container">
    @if (session('status'))
        <div class="flash flash-success">{{ session('status') }}</div>
    @endif

    @if ($errors->any())
        <div class="flash flash-error">
            @foreach ($errors->all() as $error)
                <div>{{ $error }}</div>
            @endforeach
        </div>
    @endif

    @yield('content')
</main>

<script src="{{ asset('js/lightbox.js') }}"></script>
@yield('scripts')
</body>
</html>
