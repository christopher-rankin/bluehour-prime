@extends('layouts.app')

@section('title', 'Home')

@section('dashboard_header_actions')
    @auth
        <button type="button" id="dashboard-edit-toggle" data-label-view="Edit Layout" data-label-edit="Apply">Edit Layout</button>
        <button type="button" id="dashboard-cancel-toggle" hidden>Cancel</button>
    @endauth
@endsection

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
    @include('partials.dashboard-canvas', [
        'layoutSaveUrl' => route('home.layout.update'),
        'widgetRefreshBaseUrl' => url('/home/widgets'),
        'widgetInstanceBaseUrl' => url('/home/widget-instances'),
        'widgetSettingsBaseUrl' => url('/home/widgets'),
    ])
@else
    <section class="guest-home-shell">
        <article class="dash-widget guest-signin-widget">
            <header class="dash-widget-header">
                <h3 class="dash-widget-title">Sign in to Bluehour Atlas</h3>
            </header>
            <div class="dash-widget-body">
                <form
                    method="post"
                    action="{{ route('login.submit') }}"
                    class="stack-form guest-signin-form"
                    data-refresh-csrf-on-submit="true"
                    data-csrf-refresh-url="{{ route('csrf.token') }}"
                >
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
        <script src="{{ asset('js/home-dashboard.js') }}?v={{ config('app.asset_version') }}"></script>
    @else
        <script src="{{ asset('js/guest-auth.js') }}?v={{ config('app.asset_version') }}"></script>
    @endauth
@endsection
