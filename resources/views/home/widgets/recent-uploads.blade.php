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
