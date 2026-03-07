<!doctype html>
@php
    $defaultTheme = config('themes.default', 'light');
    $activeTheme = auth()->check() ? auth()->user()->preferredTheme() : $defaultTheme;

    $route = request()->route();
    $routeName = $route?->getName() ?? '';
    $isGuestHome = ! auth()->check() && $routeName === 'home';
    $headerStatsContent = trim($__env->yieldContent('header_stats'));
    $guestHomePromptContent = trim($__env->yieldContent('guest_home_prompt'));
    $gallery = $route?->parameter('gallery');
    $image = $route?->parameter('image');

    $breadcrumbs = [[
        'label' => 'Home',
        'url' => route('home'),
        'active' => $routeName === 'home',
    ]];

    $addCrumb = function (string $label, ?string $url = null, bool $active = false) use (&$breadcrumbs): void {
        $breadcrumbs[] = [
            'label' => $label,
            'url' => $url,
            'active' => $active,
        ];
    };

    if ($routeName !== 'home') {
        if (request()->routeIs('galleries.index')) {
            $addCrumb('Galleries', route('galleries.index'), true);
        } elseif (request()->routeIs('account.*')) {
            $addCrumb('Account', route('account.edit'), true);
        } elseif (request()->routeIs('upload.*')) {
            $addCrumb('Upload', route('upload.create'), true);
        } elseif (request()->routeIs('library.index')) {
            $addCrumb('Library', route('library.index'), true);
        } elseif (request()->routeIs('library.images.galleries.*')) {
            $addCrumb('Library', route('library.index'));
            $addCrumb('Image '.($image?->id ?? ''), null, true);
        } elseif (request()->routeIs('galleries.create') || request()->routeIs('galleries.store')) {
            $addCrumb('Galleries', route('galleries.index'));
            $addCrumb('New Gallery', null, true);
        } elseif (request()->routeIs('galleries.edit') || request()->routeIs('galleries.update')) {
            $addCrumb('Galleries', route('galleries.index'));
            $addCrumb($gallery?->title ?? 'Gallery', null, true);
        } elseif (request()->routeIs('galleries.show')) {
            $addCrumb('Galleries', route('galleries.index'));
            $addCrumb($gallery?->title ?? 'Gallery', null, true);
        } elseif (request()->routeIs('images.show')) {
            $addCrumb('Galleries', route('galleries.index'));
            if ($gallery) {
                $addCrumb($gallery->title, route('galleries.show', $gallery));
            }
            $addCrumb($image?->original_filename ?? ('Image '.($image?->id ?? '')), null, true);
        } elseif (request()->routeIs('admin.dashboard')) {
            $addCrumb('Admin', route('admin.dashboard'), true);
        } elseif (request()->routeIs('admin.*')) {
            $addCrumb('Admin', route('admin.dashboard'));
            $routeNameParts = explode('.', $routeName);
            $finalRoutePart = $routeNameParts[count($routeNameParts) - 1] ?? 'section';
            $finalLabel = $routeName ? \Illuminate\Support\Str::headline($finalRoutePart) : 'Section';
            $addCrumb($finalLabel, null, true);
        } else {
            $path = '';
            $segments = request()->segments();
            foreach ($segments as $index => $segment) {
                $path .= '/'.$segment;
                $addCrumb(
                    \Illuminate\Support\Str::headline(str_replace(['-', '_'], ' ', $segment)),
                    url($path),
                    $index === array_key_last($segments)
                );
            }
        }
    }
@endphp
<html lang="en" data-theme="{{ $activeTheme }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>@yield('title', 'Bluehour Archive')</title>
    <style>
        @include('layouts.theme-vars')
    </style>
    <link rel="stylesheet" href="{{ asset('css/site.css') }}?v={{ filemtime(public_path('css/site.css')) }}">
</head>
<body class="{{ $isGuestHome ? 'is-guest-home' : '' }}">
<header class="site-header">
    <div class="container nav-row">
        <a class="header-logo-link" href="{{ route('home') }}" aria-label="Bluehour Archive Home" title="Bluehour Archive">
            <img
                class="header-logo-image"
                src="{{ asset('images/bluehour_archive_icon/bluehour_archive_icon_transparent_256.png') }}"
                alt="Bluehour Archive icon"
            >
        </a>

        <div class="nav-shell">
            <div class="top-nav-row">
                @if ($isGuestHome)
                    <a class="menu-app-name" href="{{ route('home') }}">Bluehour Archive</a>
                @endif
                <nav class="primary-nav" aria-label="Primary">
                    <span class="menu-item"><a href="{{ route('home') }}">Home</a></span>
                    @auth
                        <span class="menu-item has-submenu">
                            <button class="menu-trigger" type="button" aria-haspopup="true" aria-expanded="false">Galleries</button>
                            <span class="submenu" role="menu" aria-label="Galleries">
                                <a role="menuitem" href="{{ route('galleries.index') }}">My Galleries</a>
                                <a role="menuitem" href="{{ route('galleries.create') }}">New Gallery</a>
                            </span>
                        </span>
                        <span class="menu-item has-submenu">
                            <button class="menu-trigger" type="button" aria-haspopup="true" aria-expanded="false">Images</button>
                            <span class="submenu" role="menu" aria-label="Images">
                                <a role="menuitem" href="{{ route('library.index') }}">My Library</a>
                                <a role="menuitem" href="{{ route('upload.create') }}">Upload Image</a>
                            </span>
                        </span>
                        <span class="menu-item"><a href="{{ route('account.edit') }}">Account</a></span>
                        @if (auth()->user()->isAdmin())
                            <span class="menu-item"><a href="{{ route('admin.dashboard') }}">Admin</a></span>
                        @endif
                    @else
                        <span class="menu-item"><a href="{{ route('login') }}">Login</a></span>
                        <span class="menu-item"><a href="{{ route('register') }}">Register</a></span>
                    @endauth
                </nav>

                @auth
                    <span class="nav-user">
                        <a class="nav-user-link nav-user-name" href="{{ route('account.edit') }}">{{ auth()->user()->display_name }}</a>
                        <a class="nav-user-link nav-user-avatar-link" href="{{ route('account.edit') }}" aria-label="Open profile">
                            <img class="avatar avatar-sm" src="{{ auth()->user()->avatarUrl(48) }}" alt="{{ auth()->user()->display_name }} avatar">
                        </a>
                    </span>
                @endauth
            </div>
        </div>
    </div>

    @if ($isGuestHome && $guestHomePromptContent !== '')
        <div class="container breadcrumb-row guest-home-prompt-row">
            {!! $guestHomePromptContent !!}
        </div>
    @elseif (! $isGuestHome)
        <div class="container breadcrumb-row">
            <nav class="breadcrumbs" aria-label="Breadcrumb">
                @foreach ($breadcrumbs as $crumb)
                    @if (! $loop->first)
                        <span class="breadcrumb-sep" aria-hidden="true">&gt;</span>
                    @endif

                    @if (! ($crumb['active'] ?? false) && ! empty($crumb['url']))
                        <a class="breadcrumb-link" href="{{ $crumb['url'] }}">{{ $crumb['label'] }}</a>
                    @else
                        <span class="breadcrumb-current" aria-current="page">{{ $crumb['label'] }}</span>
                    @endif
                @endforeach
            </nav>
        </div>
    @endif

    @if ($headerStatsContent !== '')
        <div class="container header-stats-row">
            {!! $headerStatsContent !!}
        </div>
    @endif
</header>

<main class="container content-shell">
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

<footer class="site-footer">
    <div class="container footer-row">
        <span class="footer-version">v0.1</span>
        <div class="footer-right">
            @auth
                @if (request()->routeIs('home'))
                    <button type="button" id="dashboard-cancel-toggle" hidden>Cancel Changes</button>
                    <button type="button" id="dashboard-edit-toggle" data-label-view="Edit Homepage" data-label-edit="Save Changes">Edit Homepage</button>
                @endif
                <form method="post" action="{{ route('logout') }}" class="inline-form nav-logout">
                    @csrf
                    <button type="submit">Logout</button>
                </form>
            @endauth
            <span class="footer-copyright">Copyright &copy; 2026 Christopher L. Rankin</span>
        </div>
    </div>
</footer>

<script src="{{ asset('js/lightbox.js') }}?v={{ filemtime(public_path('js/lightbox.js')) }}"></script>
<script src="{{ asset('js/header-menu.js') }}?v={{ filemtime(public_path('js/header-menu.js')) }}"></script>
@yield('scripts')
</body>
</html>
