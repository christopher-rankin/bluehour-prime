@php
    $gallery = $imageOfDay['gallery'] ?? null;
    $image = $imageOfDay['image'] ?? null;
    $thumbUrl = $imageOfDay['thumb_url'] ?? null;
    $displayUrl = $imageOfDay['display_url'] ?? null;
    $showUrl = $imageOfDay['show_url'] ?? null;
    $tooltip = $imageOfDay['tooltip'] ?? null;
@endphp

<div
    class="image-of-day-widget"
    @if ($image)
        data-random-imagery-image-id="{{ $image->id }}"
        data-random-imagery-image-uuid="{{ $image->uuid_v7_text }}"
    @endif
>
    @if (! $gallery || ! $image || ! $showUrl)
        <p class="image-of-day-empty">No accessible images are available for this source yet.</p>
    @else
        <a class="image-of-day-hero" href="{{ $showUrl }}" title="{{ $tooltip }}">
            <img
                class="image-of-day-image"
                src="{{ $displayUrl ?: $thumbUrl }}"
                alt="{{ $image->original_filename }}"
                title="{{ $tooltip }}"
                decoding="async"
                fetchpriority="low"
            >
            <span class="widget-media-overlay-title" aria-hidden="true">
                <span class="widget-media-overlay-title-text">{{ $image->original_filename }}</span>
            </span>
        </a>
        <div class="image-of-day-body">
            <p class="image-of-day-kicker meta">Random Image</p>
            <h4 class="image-of-day-title">
                <a href="{{ $showUrl }}" title="{{ $image->original_filename }}">{{ $image->original_filename }}</a>
            </h4>
            <p class="meta">From <a href="{{ route('galleries.show', $gallery) }}">{{ $gallery->title }}</a></p>
            <p class="meta">Uploaded {{ $image->created_at?->diffForHumans() ?? 'recently' }}</p>
        </div>
    @endif
</div>
