@php
    $archiveSource = $archiveSource ?? 'private';
@endphp

@if ($myArchives->isEmpty())
    <p>{{ $archiveSource === 'public' ? 'No public archives yet.' : 'No private archives yet.' }}</p>
@else
    <div class="gallery-update-grid my-archives-grid">
        @foreach ($myArchives as $gallery)
            @php
                $hasPreviewImage = $gallery->hasPreviewImage();
                $visibilityLabel = $gallery->visibility === 'public' ? 'Public archive' : 'Private archive';
                $archiveTooltip = implode("\n", [
                    'Archive: '.$gallery->title,
                    'Visibility: '.$visibilityLabel,
                    'Updated: '.($gallery->updated_at?->diffForHumans() ?? 'recently'),
                ]);
            @endphp
            <article class="gallery-update-card my-archives-card">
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
                </a>
                <div class="gallery-update-body">
                    <h4 class="gallery-update-title">
                        <a href="{{ route('galleries.show', $gallery) }}" title="{{ $archiveTooltip }}">{{ $gallery->title }}</a>
                    </h4>
                    <p class="meta">{{ $visibilityLabel }}</p>
                    <p>{{ $gallery->description ?: 'No description' }}</p>
                </div>
            </article>
        @endforeach
    </div>
@endif
