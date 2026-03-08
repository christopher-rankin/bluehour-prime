@extends('layouts.app')

@section('title', 'Bluehour Archive | Home')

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
                <option value="gallery_updates">Gallery Updates</option>
                <option value="recent_uploads">Recent Image Uploads</option>
            </select>
            <button id="dashboard-add-widget" type="button">Add Widget</button>
            <button id="dashboard-reset-layout" type="button" class="dashboard-reset-btn">Reset Layout</button>
        </div>

        <div
            id="dashboard-grid"
            class="dashboard-grid"
            data-columns="12"
            data-row-height="44"
            data-grid-gap="10"
            data-storage-key="bluehour-dashboard-{{ auth()->id() ?? 'guest' }}"
            data-initial-layout='@json($dashboardLayout)'
            data-layout-save-url="{{ auth()->check() ? route('home.layout.update') : '' }}"
            data-csrf-token="{{ csrf_token() }}"
        >
            <article class="dash-widget" style="grid-column: 1 / span 12; grid-row: 1 / span 4;">
                <header class="dash-widget-header">
                    <h3 class="dash-widget-title">Gallery Updates</h3>
                </header>
                <div class="dash-widget-body">
                    @if ($galleryUpdates->isEmpty())
                        <p>No recent gallery updates.</p>
                    @else
                        <div class="gallery-update-grid">
                            @foreach ($galleryUpdates as $gallery)
                                @php
                                    $ownerName = $gallery->owner?->display_name ?? 'Unknown owner';
                                @endphp
                                <article class="gallery-update-card">
                                    <a class="gallery-update-thumb-link" href="{{ route('galleries.show', $gallery) }}">
                                        <img
                                            class="gallery-update-thumb"
                                            src="{{ $gallery->hasPreviewImage() ? route('galleries.preview', $gallery) : asset('images/bluehour_archive_icon/bluehour_archive_icon_transparent_128.png') }}"
                                            alt="{{ $gallery->title }} preview image"
                                        >
                                    </a>
                                    <div class="gallery-update-body">
                                        <p class="gallery-update-owner">
                                            <a href="{{ route('galleries.show', $gallery) }}"><strong>{{ $gallery->title }}</strong></a>
                                            <span>/</span>
                                            <em title="{{ $ownerName }}">{{ $ownerName }}</em>
                                        </p>
                                        <p class="meta">Updated {{ $gallery->updated_at?->diffForHumans() ?? 'recently' }}</p>
                                    </div>
                                </article>
                            @endforeach
                        </div>
                    @endif
                </div>
            </article>

            <article class="dash-widget" style="grid-column: 1 / span 12; grid-row: 5 / span 4;">
                <header class="dash-widget-header">
                    <h3 class="dash-widget-title">Recent Image Uploads</h3>
                </header>
                <div class="dash-widget-body">
                    @if ($recentUploads->isEmpty())
                        <p>{{ $isPersonalUploads ? 'No recent uploads yet.' : 'No recent public uploads yet.' }}</p>
                    @else
                        <div class="recent-upload-grid">
                            @foreach ($recentUploads as $link)
                                @php
                                    $gallery = $link['gallery'];
                                    $image = $link['image'];
                                @endphp
                                <article class="recent-upload-card">
                                    <a class="recent-upload-thumb-link" href="{{ route('images.show', [$gallery, $image]) }}">
                                        <img
                                            class="recent-upload-thumb"
                                            src="{{ $link['thumb_url'] }}"
                                            alt="{{ $image->original_filename }}"
                                        >
                                        <span class="recent-upload-hover-preview" aria-hidden="true">
                                            <img
                                                src="{{ route('images.variant', [$gallery, $image, 'display']) }}"
                                                alt="{{ $image->original_filename }} preview"
                                            >
                                        </span>
                                    </a>
                                    <div class="recent-upload-body">
                                        <h3 class="recent-upload-title">
                                            <a href="{{ route('images.show', [$gallery, $image]) }}" title="{{ $image->original_filename }}">
                                            {{ $image->original_filename }}
                                            </a>
                                        </h3>
                                        <p class="meta">In <a href="{{ route('galleries.show', $gallery) }}">{{ $gallery->title }}</a></p>
                                        <p class="meta">Uploaded {{ $image->created_at?->diffForHumans() ?? 'recently' }}</p>
                                    </div>
                                </article>
                            @endforeach
                        </div>
                    @endif
                </div>
            </article>
        </div>
    </section>

    <template id="widget-template-gallery_updates">
        <div>
            @if ($galleryUpdates->isEmpty())
                <p>No recent gallery updates.</p>
            @else
                <div class="gallery-update-grid">
                    @foreach ($galleryUpdates as $gallery)
                        @php
                            $ownerName = $gallery->owner?->display_name ?? 'Unknown owner';
                        @endphp
                        <article class="gallery-update-card">
                            <a class="gallery-update-thumb-link" href="{{ route('galleries.show', $gallery) }}">
                                <img
                                    class="gallery-update-thumb"
                                    src="{{ $gallery->hasPreviewImage() ? route('galleries.preview', $gallery) : asset('images/bluehour_archive_icon/bluehour_archive_icon_transparent_128.png') }}"
                                    alt="{{ $gallery->title }} preview image"
                                >
                            </a>
                            <div class="gallery-update-body">
                                <p class="gallery-update-owner">
                                    <a href="{{ route('galleries.show', $gallery) }}"><strong>{{ $gallery->title }}</strong></a>
                                    <span>/</span>
                                    <em title="{{ $ownerName }}">{{ $ownerName }}</em>
                                </p>
                                <p class="meta">Updated {{ $gallery->updated_at?->diffForHumans() ?? 'recently' }}</p>
                            </div>
                        </article>
                    @endforeach
                </div>
            @endif
        </div>
    </template>

    <template id="widget-template-recent_uploads">
        <div>
            @if ($recentUploads->isEmpty())
                <p>{{ $isPersonalUploads ? 'No recent uploads yet.' : 'No recent public uploads yet.' }}</p>
            @else
                <div class="recent-upload-grid">
                    @foreach ($recentUploads as $link)
                        @php
                            $gallery = $link['gallery'];
                            $image = $link['image'];
                        @endphp
                        <article class="recent-upload-card">
                            <a class="recent-upload-thumb-link" href="{{ route('images.show', [$gallery, $image]) }}">
                                <img
                                    class="recent-upload-thumb"
                                    src="{{ $link['thumb_url'] }}"
                                    alt="{{ $image->original_filename }}"
                                >
                                <span class="recent-upload-hover-preview" aria-hidden="true">
                                    <img
                                        src="{{ route('images.variant', [$gallery, $image, 'display']) }}"
                                        alt="{{ $image->original_filename }} preview"
                                    >
                                </span>
                            </a>
                            <div class="recent-upload-body">
                                <h3 class="recent-upload-title">
                                    <a href="{{ route('images.show', [$gallery, $image]) }}" title="{{ $image->original_filename }}">
                                    {{ $image->original_filename }}
                                    </a>
                                </h3>
                                <p class="meta">In <a href="{{ route('galleries.show', $gallery) }}">{{ $gallery->title }}</a></p>
                                <p class="meta">Uploaded {{ $image->created_at?->diffForHumans() ?? 'recently' }}</p>
                            </div>
                        </article>
                    @endforeach
                </div>
            @endif
        </div>
    </template>
@else
    <section class="guest-home-shell">
        <article class="dash-widget guest-signin-widget">
            <header class="dash-widget-header">
                <h3 class="dash-widget-title">Sign in to Bluehour Archive</h3>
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
