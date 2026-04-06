<!doctype html>
@php
    $themeService = app(\App\Services\ThemeService::class);
    $archiveStatsService = app(\App\Services\ArchiveStatsService::class);
    $defaultTheme = $themeService->defaultThemeKey();
    $activeTheme = auth()->check() ? auth()->user()->preferredTheme() : $defaultTheme;
    $currentUser = auth()->user();
    $avatarTooltip = null;
    $activeBackgroundTexture = null;
    $activeBackgroundImageUrl = null;
    $activeBackgroundSource = 'none';
    $themeBackgroundTexture = null;
    $activeBackgroundImageStyle = [];
    $headerLogoUrl = $themeService->headerLogoUrlFor($activeTheme);
    $faviconUrl = $themeService->faviconUrlFor($activeTheme);
    $faviconMimeType = $themeService->themeImageMimeTypeFor($activeTheme, \App\Models\ThemeImage::VARIANT_FAVICON);
    $favicon32Url = $themeService->themeImageUrlFor($activeTheme, \App\Models\ThemeImage::VARIANT_ICON_32);
    $favicon32MimeType = $themeService->themeImageMimeTypeFor($activeTheme, \App\Models\ThemeImage::VARIANT_ICON_32);
    $appleTouchIconUrl = $themeService->appleTouchIconUrlFor($activeTheme);

    $route = request()->route();
    $routeName = $route?->getName() ?? '';
    $isGuestHome = ! auth()->check() && $routeName === 'home';
    $headerStatsContent = trim($__env->yieldContent('header_stats'));
    $headerActionsContent = trim($__env->yieldContent('header_actions'));
    $dashboardHeaderActionsContent = trim($__env->yieldContent('dashboard_header_actions'));
    $footerPanelContent = trim($__env->yieldContent('footer_panel'));
    $guestHomePromptContent = trim($__env->yieldContent('guest_home_prompt'));
    $gallery = $route?->parameter('gallery');
    $image = $route?->parameter('image');

    $pageTitle = trim($__env->yieldContent('title'));
    if ($pageTitle === '') {
        $fullPageTitle = 'Bluehour Atlas';
    } elseif (str_contains($pageTitle, 'Bluehour Atlas')) {
        $fullPageTitle = $pageTitle;
    } else {
        $fullPageTitle = $pageTitle.' | Bluehour Atlas';
    }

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

    if ($currentUser) {
        $formattedName = trim(implode(' ', array_filter([
            $currentUser->title,
            $currentUser->first_name,
            $currentUser->last_name,
        ], fn ($part) => filled($part))));

        if ($formattedName === '') {
            $formattedName = $currentUser->display_name;
        }

        $avatarTooltip = $formattedName."\n".$currentUser->email;
        $themeBackgroundTexture = $themeService->backgroundTextureFor($activeTheme);
        $themeBackgroundAsset = $themeService->backgroundAssetFor($activeTheme);

        if ($currentUser->hasPreferredBackgroundImage()) {
            $activeBackgroundImageUrl = route('account.background-image', ['v' => $currentUser->updated_at?->timestamp ?? 0]);
            $activeBackgroundSource = 'image';
        } elseif (is_array($themeBackgroundAsset) && filled($themeBackgroundAsset['image_url'] ?? null)) {
            $activeBackgroundImageUrl = (string) $themeBackgroundAsset['image_url'];
            $activeBackgroundSource = 'image';
            $activeBackgroundImageStyle = [
                '--site-background-image-size: '.((float) ($themeBackgroundAsset['width_percent'] ?? 100)).'% '.((float) ($themeBackgroundAsset['height_percent'] ?? 100)).'%',
                '--site-background-image-position: '.((float) ($themeBackgroundAsset['position_x_percent'] ?? 50)).'% '.((float) ($themeBackgroundAsset['position_y_percent'] ?? 50)).'%',
                '--site-background-image-opacity: '.((float) ($themeBackgroundAsset['opacity'] ?? 1)),
            ];
        }

        if ($currentUser->preferredBackgroundTexture()) {
            $activeBackgroundTexture = $currentUser->preferredBackgroundTexture();
            $activeBackgroundSource = $activeBackgroundImageUrl ? 'theme' : 'texture';
        } elseif ($themeBackgroundTexture) {
            $activeBackgroundTexture = $themeBackgroundTexture;
            $activeBackgroundSource = $activeBackgroundImageUrl ? 'theme' : 'texture';
        }

        if ($activeBackgroundImageUrl && $activeBackgroundImageStyle === []) {
            $activeBackgroundImageStyle = [
                '--site-background-image-size: cover',
                '--site-background-image-position: center center',
                '--site-background-image-opacity: 1',
            ];
        }

        if ($headerStatsContent === '' && ! $isGuestHome) {
            $headerStatsContent = trim(view('partials.archive-stats-inline', [
                'archiveStats' => $archiveStatsService->forUser($currentUser),
            ])->render());
        }
    }

    if ($routeName !== 'home') {
        if (request()->routeIs('galleries.index')) {
            $addCrumb('My Archives', route('galleries.index'), true);
        } elseif (request()->routeIs('expeditions.*')) {
            $addCrumb('Expeditions', route('expeditions.index'), true);
        } elseif (request()->routeIs('logbook.*')) {
            $addCrumb('Logbook', route('logbook.index'), true);
        } elseif (request()->routeIs('observations.*')) {
            $addCrumb('Observations', route('observations.index'), true);
        } elseif (request()->routeIs('account.*')) {
            $addCrumb('Account', route('account.edit'), true);
        } elseif (request()->routeIs('upload.*')) {
            $addCrumb('Upload', route('upload.create'), true);
        } elseif (request()->routeIs('library.index')) {
            $addCrumb('My Images', route('library.index'), true);
        } elseif (request()->routeIs('library.recycle-bin')) {
            $addCrumb('My Images', route('library.index'));
            $addCrumb('Recycle Bin', route('library.recycle-bin'), true);
        } elseif (request()->routeIs('library.system-images')) {
            $addCrumb('My Images', route('library.index'));
            $addCrumb('System Images', route('library.system-images'), true);
        } elseif (request()->routeIs('library.images.galleries.*')) {
            $addCrumb('My Images', route('library.index'));
            $addCrumb('Image '.($image?->id ?? ''), null, true);
        } elseif (request()->routeIs('galleries.create') || request()->routeIs('galleries.store')) {
            $addCrumb('My Archives', route('galleries.index'));
            $addCrumb('New Archive', null, true);
        } elseif (request()->routeIs('galleries.edit') || request()->routeIs('galleries.update')) {
            $addCrumb('My Archives', route('galleries.index'));
            $addCrumb($gallery?->title ?? 'Archive', null, true);
        } elseif (request()->routeIs('galleries.show')) {
            $addCrumb('My Archives', route('galleries.index'));
            $addCrumb($gallery?->title ?? 'Archive', null, true);
        } elseif (request()->routeIs('images.show')) {
            $addCrumb('My Archives', route('galleries.index'));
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
<html
    lang="en"
    data-theme="{{ $activeTheme }}"
    data-theme-custom-menu-stripe-enabled="{{ $themeService->customMenuStripeEnabledFor($activeTheme) ? 'true' : 'false' }}"
    data-theme-custom-menu-stripe-preset="{{ $themeService->customMenuStripePresetFor($activeTheme) ?? '' }}"
>
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>{{ $fullPageTitle }}</title>
    <link rel="icon" href="{{ $faviconUrl }}" sizes="any" type="{{ $faviconMimeType }}">
    <link rel="icon" type="{{ $favicon32MimeType }}" sizes="32x32" href="{{ $favicon32Url }}">
    <link rel="apple-touch-icon" sizes="180x180" href="{{ $appleTouchIconUrl }}">
    <style>
        {!! $themeService->themeVariablesCss() !!}
    </style>
    <link rel="stylesheet" href="{{ asset('css/base.css') }}?v={{ config('app.asset_version') }}">
    <link rel="stylesheet" href="{{ asset('css/content.css') }}?v={{ config('app.asset_version') }}">
    <link rel="stylesheet" href="{{ asset('css/widgets.css') }}?v={{ config('app.asset_version') }}">
    <link rel="stylesheet" href="{{ asset('css/components.css') }}?v={{ config('app.asset_version') }}">
    <link rel="stylesheet" href="{{ asset('css/responsive.css') }}?v={{ config('app.asset_version') }}">
</head>
@php
    $bodyClasses = array_values(array_filter([
        $isGuestHome ? 'is-guest-home' : null,
        $routeName !== '' ? 'route-'.str_replace(['.', '_'], '-', $routeName) : null,
    ]));
@endphp
<body
    class="{{ implode(' ', $bodyClasses) }}"
    data-background-source="{{ $activeBackgroundSource }}"
    data-background-image="{{ $activeBackgroundImageUrl ? 'true' : 'false' }}"
    data-background-texture="{{ $activeBackgroundTexture ?? '' }}"
    data-theme-background-texture="{{ $themeBackgroundTexture ?? '' }}"
    @if ($activeBackgroundImageUrl)
        style="--site-background-image: url('{{ $activeBackgroundImageUrl }}'); {{ implode('; ', $activeBackgroundImageStyle) }};"
    @endif
>
<header class="site-header">
    <div class="container nav-row">
        <a class="header-logo-link" href="{{ route('home') }}" aria-label="Bluehour Atlas Home" title="Bluehour Atlas">
            <img
                class="header-logo-image"
                src="{{ $headerLogoUrl }}"
                alt="Bluehour Atlas icon"
            >
        </a>

        <div class="nav-shell">
            <div class="top-nav-row">
                <span class="borg-spine" aria-hidden="true"></span>
                <span class="borg-assimilation" aria-hidden="true"></span>
                <span class="borg-erode" aria-hidden="true"></span>
                <span class="borg-energy" aria-hidden="true"></span>
                @if ($isGuestHome)
                    <a class="menu-app-name" href="{{ route('home') }}">Bluehour Atlas</a>
                @endif
                <nav class="primary-nav" aria-label="Primary">
                    <span class="menu-item"><a href="{{ route('home') }}">Home</a></span>
                    @auth
                        <span class="menu-item has-submenu">
                            <button class="menu-trigger" type="button" aria-haspopup="true" aria-expanded="false" title="Photo libraries">Archives</button>
                            <span class="submenu" role="menu" aria-label="Archives">
                                <a role="menuitem" href="{{ route('galleries.index') }}">My Archives</a>
                                <a role="menuitem" href="{{ route('galleries.create') }}">Add Archive...</a>
                            </span>
                        </span>
                        <span class="menu-item"><a href="{{ route('expeditions.index') }}" title="Location shoots">Expeditions</a></span>
                        <span class="menu-item"><a href="{{ route('logbook.index') }}" title="Photography notes and blog">Logbook</a></span>
                        <span class="menu-item"><a href="{{ route('observations.index') }}" title="Technical insights">Observations</a></span>
                        <span class="menu-item has-submenu">
                            <button class="menu-trigger" type="button" aria-haspopup="true" aria-expanded="false">Images</button>
                            <span class="submenu" role="menu" aria-label="Images">
                                <a role="menuitem" href="{{ route('library.index') }}">My Images</a>
                                <a role="menuitem" href="{{ route('library.recycle-bin') }}">Recycle Bin</a>
                                <a role="menuitem" href="{{ route('upload.create') }}">Add Image...</a>
                            </span>
                        </span>
                        <span class="menu-item"><a href="{{ route('account.edit') }}">Account</a></span>
                        @if (auth()->user()->isAdmin())
                            <span class="menu-item has-submenu">
                                <button class="menu-trigger" type="button" aria-haspopup="true" aria-expanded="false">Admin</button>
                                <span class="submenu" role="menu" aria-label="Admin">
                                    <a role="menuitem" href="{{ route('admin.users') }}">User Accounts</a>
                                    <a role="menuitem" href="{{ route('admin.themes') }}">Theme Editor</a>
                                    <a role="menuitem" href="{{ route('admin.galleries') }}">Gallery Metadata Display</a>
                                    <a role="menuitem" href="{{ route('admin.widgets') }}">Dashboard Widgets</a>
                                    <a role="menuitem" href="{{ route('library.system-images') }}">System Images</a>
                                </span>
                            </span>
                        @endif
                    @else
                        <span class="menu-item"><a href="{{ route('login') }}">Login</a></span>
                        <span class="menu-item"><a href="{{ route('register') }}">Register</a></span>
                    @endauth
                </nav>

                @auth
                    <span class="nav-user">
                        <a class="nav-user-link nav-user-avatar-link" href="{{ route('account.edit') }}" aria-label="Open profile" title="{{ $avatarTooltip }}">
                            <img class="avatar avatar-sm" src="{{ auth()->user()->avatarUrl(56) }}" alt="{{ auth()->user()->display_name }} avatar">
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
            <div class="header-stats-row-main">
                {!! $headerStatsContent !!}
            </div>
            @auth
                <div class="action-nav-row header-stats-actions">
                    @if ($dashboardHeaderActionsContent !== '')
                        {!! $dashboardHeaderActionsContent !!}
                    @endif
                    @if ($headerActionsContent !== '')
                        {!! $headerActionsContent !!}
                    @endif
                    <form method="post" action="{{ route('logout') }}" class="inline-form nav-logout">
                        @csrf
                        <button type="submit" class="button-with-glyph">
                            <svg class="button-with-glyph-svg" viewBox="0 0 24 24" aria-hidden="true" focusable="false">
                                <path d="M4.5 4.5h8.5v15H4.5z"></path>
                                <path d="M13 12h6.5"></path>
                                <path d="M16.5 8.5 20 12l-3.5 3.5"></path>
                            </svg>
                            <span>Logout</span>
                        </button>
                    </form>
                </div>
            @endauth
        </div>
    @elseif(auth()->check())
        <div class="container action-nav-row action-nav-row-standalone">
            @if ($dashboardHeaderActionsContent !== '')
                {!! $dashboardHeaderActionsContent !!}
            @endif
            @if ($headerActionsContent !== '')
                {!! $headerActionsContent !!}
            @endif
            <form method="post" action="{{ route('logout') }}" class="inline-form nav-logout">
                @csrf
                <button type="submit" class="button-with-glyph">
                    <svg class="button-with-glyph-svg" viewBox="0 0 24 24" aria-hidden="true" focusable="false">
                        <path d="M4.5 4.5h8.5v15H4.5z"></path>
                        <path d="M13 12h6.5"></path>
                        <path d="M16.5 8.5 20 12l-3.5 3.5"></path>
                    </svg>
                    <span>Logout</span>
                </button>
            </form>
        </div>
    @endif
</header>

<main class="container content-shell">
    @if (session('status'))
        <div class="flash flash-success">{{ session('status') }}</div>
    @endif

    <div class="flash flash-success" data-session-flash-success hidden></div>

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
    @if (auth()->check() && $footerPanelContent !== '')
        <div class="footer-panel-host">
            {!! $footerPanelContent !!}
        </div>
    @endif
    <div class="container footer-row">
        <span class="footer-version">v0.1</span>
        <span class="footer-copyright">Copyright &copy; 2026 Christopher L. Rankin</span>
        <div class="footer-right">
            @auth
                @yield('footer_actions')
            @endauth
        </div>
    </div>
</footer>

<script src="{{ asset('js/lightbox.js') }}?v={{ config('app.asset_version') }}"></script>
<script src="{{ asset('js/header-menu.js') }}?v={{ config('app.asset_version') }}"></script>
@auth
@php
    $bluehourSessionConfig = [
        'timeoutMinutes' => auth()->user()->inactivityTimeoutMinutes(),
        'activityUrl' => route('session.activity'),
        'expiredUrl' => route('session.expired'),
        'loginUrl' => route('login'),
        'csrfToken' => csrf_token(),
    ];
@endphp
<script>
    window.BluehourSessionConfig = {!! json_encode($bluehourSessionConfig, JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_AMP | JSON_HEX_QUOT | JSON_UNESCAPED_SLASHES) !!};
</script>
<script src="{{ asset('js/auth-session.js') }}?v={{ config('app.asset_version') }}"></script>
@endauth
<script>
    (function () {
        if (document.querySelector('.flash.flash-success:not([data-session-flash-success])')) {
            try {
                window.sessionStorage.removeItem('bluehour-flash-success');
            } catch (_error) {
            }
            return;
        }

        try {
            const message = window.sessionStorage.getItem('bluehour-flash-success');
            if (!message) {
                return;
            }

            const flash = document.querySelector('[data-session-flash-success]');
            if (!flash) {
                return;
            }

            flash.textContent = message;
            flash.hidden = false;
            window.sessionStorage.removeItem('bluehour-flash-success');
        } catch (_error) {
        }
    })();
</script>
@yield('scripts')
</body>
</html>
