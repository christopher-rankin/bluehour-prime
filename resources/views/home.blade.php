@extends('layouts.app')

@section('title', 'Home')

@section('content')
<section class="archive-stats-widget">
    <h2>Bluehour Archive Stats</h2>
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
</section>

<section>
    <h2>Gallery Updates</h2>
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
</section>

<section>
    <h2>Recent Uploads</h2>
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
</section>
@endsection
