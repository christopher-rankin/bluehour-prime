@if ($recentUploads->isEmpty())
    <p>{{ $isPersonalUploads ? 'No recent uploads yet.' : 'No recent public uploads yet.' }}</p>
@else
    <div class="recent-upload-grid" data-managed-image-grid>
        @foreach ($recentUploads as $link)
            @php
                $gallery = $link['gallery'];
                $image = $link['image'];
                $tooltip = $link['tooltip'] ?? $image->original_filename;
            @endphp
            <article class="recent-upload-card">
                <div class="recent-upload-thumb-shell">
                    @if (!empty($link['delete_url']))
                        <button
                            type="button"
                            class="quick-upload-thumb-discard recent-upload-delete"
                            data-image-delete
                            data-delete-url="{{ $link['delete_url'] }}"
                            data-filename="{{ $image->original_filename }}"
                            aria-label="Delete {{ $image->original_filename }}"
                            title="Delete {{ $image->original_filename }}"
                        >
                            &times;
                        </button>
                    @endif
                    <a class="recent-upload-thumb-link" href="{{ route('images.show', [$gallery, $image]) }}" title="{{ $tooltip }}">
                    <img
                        class="recent-upload-thumb"
                        src="{{ $link['thumb_url'] }}"
                        alt="{{ $image->original_filename }}"
                        title="{{ $tooltip }}"
                        loading="lazy"
                        decoding="async"
                        fetchpriority="low"
                    >
                    <span class="recent-upload-hover-preview" aria-hidden="true">
                        <img
                            src="{{ route('images.variant', [$gallery, $image, 'display']) }}"
                            alt="{{ $image->original_filename }} preview"
                            title="{{ $tooltip }}"
                            loading="lazy"
                            decoding="async"
                            fetchpriority="low"
                        >
                    </span>
                    <span class="widget-media-overlay-title" aria-hidden="true">
                        <span class="widget-media-overlay-title-text">{{ $image->original_filename }}</span>
                    </span>
                    </a>
                </div>
                <div class="recent-upload-body">
                    <h3 class="recent-upload-title">
                        <a href="{{ route('images.show', [$gallery, $image]) }}" title="{{ $tooltip }}">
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
