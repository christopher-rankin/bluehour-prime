@if ($galleryUpdates->isEmpty())
    <p>No recent archive updates.</p>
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
                        src="{{ $gallery->hasPreviewImage() ? route('galleries.preview', $gallery) : asset('images/bluehour_atlas_icon/bluehour_atlas_icon_transparent_128.png') }}"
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
