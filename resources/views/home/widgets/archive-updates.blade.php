@if ($galleryUpdates->isEmpty())
    <p>No recent archive updates.</p>
@else
    <div class="gallery-update-grid">
        @foreach ($galleryUpdates as $gallery)
            @php
                $hasPreviewImage = $gallery->hasPreviewImage();
                $ownerName = $gallery->owner?->display_name ?? 'Unknown owner';
            @endphp
            <article class="gallery-update-card">
                <a class="gallery-update-thumb-link" href="{{ route('galleries.show', $gallery) }}">
                    @if ($hasPreviewImage)
                        <img
                            class="gallery-update-thumb"
                            src="{{ route('galleries.preview', $gallery) }}"
                            alt="{{ $gallery->title }} preview image"
                        >
                    @else
                        @include('partials.archive-ghost-thumb', ['class' => 'gallery-update-thumb archive-ghost-thumb--widget'])
                    @endif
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
