@extends('layouts.app')

@section('title', 'Home')

@section('header_stats')
    @auth
        @include('partials.archive-stats-inline', [
            'archiveStats' => $archiveStats,
            'liveStatsUrl' => route('home.stats'),
        ])
    @endauth
@endsection

@section('guest_home_prompt')
    @guest
        <div class="home-auth-cta" aria-label="Account access links">
            <a href="{{ route('login') }}">Sign in to your account</a>
            <span class="home-auth-cta-sep">or</span>
            <a href="{{ route('register') }}">Register for an account</a>
        </div>
    @endguest
@endsection

@section('content')
@auth
    <section class="dashboard-shell is-view-mode">
        <div class="dashboard-toolbar" id="dashboard-toolbar">
            <label for="dashboard-widget-type" class="meta">Add Widget</label>
            <select id="dashboard-widget-type">
                <option value="gallery_updates">My Recent Archive Updates</option>
                <option value="quick_upload">Quick Upload</option>
                <option value="recent_uploads">My Recent Image Uploads</option>
                <option value="archive_viewer">Archive Viewer</option>
                <option value="image_of_day">Random Image</option>
                <option value="my_archives">My Archives</option>
            </select>
            <button id="dashboard-add-widget" type="button">Add Widget</button>
            <button id="dashboard-reset-layout" type="button" class="dashboard-reset-btn">Reset Layout</button>
            <p class="meta dashboard-toolbar-status" id="dashboard-toolbar-status" aria-live="polite"></p>
        </div>

        <div
            id="dashboard-grid"
            class="dashboard-grid"
            data-columns="48"
            data-row-height="7"
            data-grid-gap="6"
            data-grid-version="3"
            data-storage-key="bluehour-atlas-dashboard-{{ auth()->id() ?? 'guest' }}"
            data-initial-layout='@json($dashboardLayout)'
            data-widget-preferences='@json($widgetPreferences)'
            data-widget-card-styles='@json($widgetCardStyles)'
            data-viewable-galleries='@json($viewableGalleries)'
            data-layout-save-url="{{ auth()->check() ? route('home.layout.update') : '' }}"
            data-widget-refresh-base-url="{{ auth()->check() ? url('/home/widgets') : '' }}"
            data-widget-instance-base-url="{{ auth()->check() ? url('/home/widget-instances') : '' }}"
            data-widget-settings-base-url="{{ auth()->check() ? url('/home/widgets') : '' }}"
            data-csrf-token="{{ csrf_token() }}"
        >
            <article class="dash-widget" data-widget-type="gallery_updates" style="grid-column: 1 / span 24; grid-row: 1 / span 16;">
                <header class="dash-widget-header">
                    <h3 class="dash-widget-title">My Recent Archive Updates</h3>
                    <div class="dash-widget-header-aside">
                        <div class="dash-widget-tools">
                            <button
                                type="button"
                                class="dash-widget-gear"
                                data-widget-settings-button
                                data-widget-settings-title="My Recent Archive Updates"
                                aria-label="Open My Recent Archive Updates widget settings"
                                aria-haspopup="dialog"
                                aria-expanded="false"
                            >&#9881;</button>
                        </div>
                    </div>
                </header>
                <div class="dash-widget-body">
                    @include('home.widgets.archive-updates')
                </div>
            </article>

            <article class="dash-widget" data-widget-type="quick_upload" style="grid-column: 25 / span 24; grid-row: 1 / span 16;">
                <header class="dash-widget-header">
                    <h3 class="dash-widget-title">Quick Upload</h3>
                </header>
                <div class="dash-widget-body">
                    @include('home.widgets.quick-upload')
                </div>
            </article>

            <article class="dash-widget" data-widget-type="recent_uploads" style="grid-column: 1 / span 48; grid-row: 17 / span 28;">
                <header class="dash-widget-header">
                    <h3 class="dash-widget-title">My Recent Image Uploads</h3>
                    <div class="dash-widget-header-aside">
                        <div class="dash-widget-tools">
                            <button
                                type="button"
                                class="dash-widget-gear"
                                data-widget-settings-button
                                data-widget-settings-title="My Recent Image Uploads"
                                aria-label="Open My Recent Image Uploads widget settings"
                                aria-haspopup="dialog"
                                aria-expanded="false"
                            >&#9881;</button>
                        </div>
                    </div>
                </header>
                <div class="dash-widget-body">
                    @include('home.widgets.recent-uploads')
                </div>
            </article>
        </div>
    </section>

    <div class="dashboard-scroll-top-wrap" aria-hidden="true">
        <button type="button" id="dashboard-scroll-top" class="dashboard-scroll-top" aria-label="Scroll page content to top" aria-hidden="true" tabindex="-1">
            <span aria-hidden="true">&uarr;</span>
        </button>
    </div>

    <template id="widget-template-gallery_updates">
        <div>
            @include('home.widgets.archive-updates')
        </div>
    </template>

    <template id="widget-template-quick_upload">
        <div>
            @include('home.widgets.quick-upload')
        </div>
    </template>

    <template id="widget-template-recent_uploads">
        <div>
            @include('home.widgets.recent-uploads')
        </div>
    </template>

    <template id="widget-template-archive_viewer">
        <div>
            @include('home.widgets.archive-viewer', [
                'archiveViewer' => [
                    'gallery' => null,
                    'images' => collect(),
                ],
            ])
        </div>
    </template>

    <template id="widget-template-image_of_day">
        <div>
            @include('home.widgets.image-of-day', [
                'imageOfDay' => [
                    'gallery' => null,
                    'image' => null,
                    'thumb_url' => null,
                    'display_url' => null,
                    'show_url' => null,
                    'image_scope' => 'owned',
                ],
            ])
        </div>
    </template>

    <template id="widget-template-my_archives">
        <div>
            @include('home.widgets.my-archives', [
                'myArchives' => $myArchives,
                'archiveSource' => 'private',
            ])
        </div>
    </template>
@else
    <section class="guest-home-shell">
        <article class="dash-widget guest-signin-widget">
            <header class="dash-widget-header">
                <h3 class="dash-widget-title">Sign in to Bluehour Atlas</h3>
            </header>
            <div class="dash-widget-body">
                <form method="post" action="{{ route('login.submit') }}" class="stack-form guest-signin-form">
                    @csrf
                    <label>Email
                        <input type="email" name="email" value="{{ old('email') }}" required autocomplete="username">
                    </label>
                    <label>Password
                        <input type="password" name="password" required autocomplete="current-password">
                    </label>
                    <button type="submit">Sign In</button>
                </form>
            </div>
        </article>
    </section>
@endauth
@endsection

@section('scripts')
    @auth
        <script src="{{ asset('js/home-dashboard.js') }}?v={{ filemtime(public_path('js/home-dashboard.js')) }}"></script>
    @endauth
@endsection
