@if ($galleryUpdates->isEmpty())
    <p>No recent archive updates.</p>
@else
    <div class="gallery-update-grid">
        @foreach ($galleryUpdates as $gallery)
            @php
                $hasPreviewImage = $gallery->hasPreviewImage();
                $ownerName = $gallery->owner?->display_name ?? 'Unknown owner';
                $updatedText = 'Updated '.($gallery->updated_at?->diffForHumans() ?? 'recently');
                $archiveTooltip = implode("\n", [
                    'Archive: '.$gallery->title,
                    'Owner: '.$ownerName,
                    $updatedText,
                ]);
            @endphp
            <article class="gallery-update-card">
                <a class="gallery-update-thumb-link" href="{{ route('galleries.show', $gallery) }}" title="{{ $archiveTooltip }}">
                    @if ($hasPreviewImage)
                        <img
                            class="gallery-update-thumb"
                            src="{{ route('galleries.preview', $gallery) }}"
                            alt="{{ $gallery->title }} preview image"
                            title="{{ $archiveTooltip }}"
                        >
                    @else
                        @include('partials.archive-ghost-thumb', ['class' => 'gallery-update-thumb archive-ghost-thumb--widget'])
                    @endif
                    <span class="widget-media-overlay-title" aria-hidden="true">
                        <span class="widget-media-overlay-title-text">{{ $gallery->title }}</span>
                    </span>
                </a>
                <div class="gallery-update-body">
                    <p class="gallery-update-title">
                        <a href="{{ route('galleries.show', $gallery) }}"><strong>{{ $gallery->title }}</strong></a>
                    </p>
                    <p class="gallery-update-owner">
                        <em title="{{ $ownerName }}">{{ $ownerName }}</em>
                    </p>
                    <p class="meta">{{ $updatedText }}</p>
                </div>
            </article>
        @endforeach
    </div>
@endif
