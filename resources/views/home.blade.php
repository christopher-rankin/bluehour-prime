@extends('layouts.app')

@section('title', 'Home')

@section('content')
<section class="dashboard-shell is-view-mode">
    <div class="dashboard-toolbar" id="dashboard-toolbar">
        <label for="dashboard-widget-type" class="meta">Add Widget</label>
        <select id="dashboard-widget-type">
            <option value="archive_stats">Archive Stats</option>
            <option value="gallery_updates">Gallery Updates</option>
            <option value="recent_uploads">Recent Uploads</option>
        </select>
        <button id="dashboard-add-widget" type="button">Add Widget</button>
        <button id="dashboard-reset-layout" type="button" class="dashboard-reset-btn">Reset Layout</button>
    </div>

    <div
        id="dashboard-grid"
        class="dashboard-grid"
        data-columns="12"
        data-row-height="56"
        data-grid-gap="12"
        data-storage-key="bluehour-dashboard-{{ auth()->id() ?? 'guest' }}"
        data-initial-layout='@json($dashboardLayout)'
        data-layout-save-url="{{ auth()->check() ? route('home.layout.update') : '' }}"
        data-csrf-token="{{ csrf_token() }}"
    >
        <article class="dash-widget" style="grid-column: 1 / span 4; grid-row: 1 / span 3;">
            <header class="dash-widget-header">
                <h3 class="dash-widget-title">Archive Stats</h3>
            </header>
            <div class="dash-widget-body">
                <div class="archive-stats-widget">
                    <ul class="stats-list">
                        <li>
                            <span class="stats-key">Last Login</span>
                            <span class="stats-value">{{ $archiveStats['last_login_text'] }}</span>
                        </li>
                        <li>
                            <span class="stats-key">Galleries</span>
                            <span class="stats-value">{{ number_format($archiveStats['accessible_gallery_count']) }}</span>
                        </li>
                        <li>
                            <span class="stats-key">Images</span>
                            <span class="stats-value">{{ number_format($archiveStats['accessible_image_count']) }}</span>
                        </li>
                    </ul>
                </div>
            </div>
        </article>

        <article class="dash-widget" style="grid-column: 5 / span 8; grid-row: 1 / span 6;">
            <header class="dash-widget-header">
                <h3 class="dash-widget-title">Gallery Updates</h3>
            </header>
            <div class="dash-widget-body">
                @if ($galleryUpdates->isEmpty())
                    <p>No recent gallery updates.</p>
                @else
                    <div class="gallery-update-grid">
                        @foreach ($galleryUpdates as $gallery)
                            <article class="gallery-update-card">
                                <a class="gallery-update-thumb-link" href="{{ route('galleries.show', $gallery) }}">
                                    <img
                                        class="gallery-update-thumb"
                                        src="{{ $gallery->hasPreviewImage() ? route('galleries.preview', $gallery) : asset('images/bluehour_archive_icon/bluehour_archive_icon_transparent_128.png') }}"
                                        alt="{{ $gallery->title }} preview image"
                                    >
                                </a>
                                <div class="gallery-update-body">
                                    <h3 class="gallery-update-title">
                                        <a href="{{ route('galleries.show', $gallery) }}">{{ $gallery->title }}</a>
                                    </h3>
                                    <p class="meta">
                                        @if ($gallery->owner)
                                            {{ $gallery->owner->display_name }}
                                        @else
                                            Unknown owner
                                        @endif
                                    </p>
                                    <p class="meta">Updated {{ $gallery->updated_at?->diffForHumans() ?? 'recently' }}</p>
                                </div>
                            </article>
                        @endforeach
                    </div>
                @endif
            </div>
        </article>

        <article class="dash-widget" style="grid-column: 1 / span 12; grid-row: 7 / span 6;">
            <header class="dash-widget-header">
                <h3 class="dash-widget-title">Recent Uploads</h3>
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
                                </a>
                                <div class="recent-upload-body">
                                    <h3 class="recent-upload-title">
                                        <a href="{{ route('images.show', [$gallery, $image]) }}">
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

<template id="widget-template-archive_stats">
    <div class="archive-stats-widget">
        <ul class="stats-list">
            <li>
                <span class="stats-key">Last Login</span>
                <span class="stats-value">{{ $archiveStats['last_login_text'] }}</span>
            </li>
            <li>
                <span class="stats-key">Galleries</span>
                <span class="stats-value">{{ number_format($archiveStats['accessible_gallery_count']) }}</span>
            </li>
            <li>
                <span class="stats-key">Images</span>
                <span class="stats-value">{{ number_format($archiveStats['accessible_image_count']) }}</span>
            </li>
        </ul>
    </div>
</template>

<template id="widget-template-gallery_updates">
    <div>
        @if ($galleryUpdates->isEmpty())
            <p>No recent gallery updates.</p>
        @else
            <div class="gallery-update-grid">
                @foreach ($galleryUpdates as $gallery)
                    <article class="gallery-update-card">
                        <a class="gallery-update-thumb-link" href="{{ route('galleries.show', $gallery) }}">
                            <img
                                class="gallery-update-thumb"
                                src="{{ $gallery->hasPreviewImage() ? route('galleries.preview', $gallery) : asset('images/bluehour_archive_icon/bluehour_archive_icon_transparent_128.png') }}"
                                alt="{{ $gallery->title }} preview image"
                            >
                        </a>
                        <div class="gallery-update-body">
                            <h3 class="gallery-update-title">
                                <a href="{{ route('galleries.show', $gallery) }}">{{ $gallery->title }}</a>
                            </h3>
                            <p class="meta">
                                @if ($gallery->owner)
                                    {{ $gallery->owner->display_name }}
                                @else
                                    Unknown owner
                                @endif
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
                        </a>
                        <div class="recent-upload-body">
                            <h3 class="recent-upload-title">
                                <a href="{{ route('images.show', [$gallery, $image]) }}">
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
@endsection

@section('scripts')
    <script src="{{ asset('js/home-dashboard.js') }}?v={{ filemtime(public_path('js/home-dashboard.js')) }}"></script>
@endsection
