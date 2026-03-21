@php
    $searchTitle = $imageSearch['title'] ?? '';
    $selectedGalleryId = $imageSearch['gallery_id'] ?? null;
    $galleryOptions = $imageSearch['gallery_options'] ?? [];
    $hasFilters = (bool) ($imageSearch['has_filters'] ?? false);
    $resultCount = (int) ($imageSearch['result_count'] ?? 0);
    $images = $imageSearch['images'] ?? collect();
@endphp

<div class="image-search-widget">
    <form method="get" action="{{ route('library.index') }}" class="image-search-form">
        <label>
            <span class="meta">Archive</span>
            <select name="search_gallery_id">
                <option value="">All archives</option>
                @foreach ($galleryOptions as $gallery)
                    <option value="{{ $gallery['id'] }}" @selected((int) $selectedGalleryId === (int) $gallery['id'])>{{ $gallery['title'] }}</option>
                @endforeach
            </select>
        </label>

        <label>
            <span class="meta">Image Title</span>
            <input type="text" name="search_title" value="{{ $searchTitle }}" placeholder="Search filename or title">
        </label>

        <div class="image-search-actions">
            <button type="submit">Search</button>
            @if ($hasFilters)
                <a class="btn-link" href="{{ route('library.index') }}">Clear</a>
            @endif
        </div>
    </form>

    @if (! $hasFilters)
        <p class="meta image-search-empty">Search your images by archive and title.</p>
    @elseif ($images->isEmpty())
        <p class="meta image-search-empty">No images matched this search.</p>
    @else
        <p class="meta image-search-results-count">{{ $resultCount }} result{{ $resultCount === 1 ? '' : 's' }}</p>
        <div class="recent-upload-grid image-search-results" data-managed-image-grid>
            @foreach ($images as $entry)
                @php
                    $image = $entry['image'];
                    $tooltip = $entry['tooltip'] ?? $image->original_filename;
                    $dimensions = $entry['dimensions'] ?? 'Unknown size';
                    $galleryTitles = collect($entry['gallery_titles'] ?? []);
                @endphp
                <article class="recent-upload-card">
                    <div class="recent-upload-thumb-shell">
                        @if (auth()->id() === (int) $image->owner_user_id || auth()->user()?->isAdmin())
                            <button
                                type="button"
                                class="quick-upload-thumb-discard recent-upload-delete"
                                data-image-delete
                                data-delete-url="{{ route('library.images.destroy', $image) }}"
                                data-filename="{{ $image->original_filename }}"
                                aria-label="Delete {{ $image->original_filename }}"
                                title="Delete {{ $image->original_filename }}"
                            >
                                &times;
                            </button>
                        @endif
                        <img
                            class="recent-upload-thumb"
                            src="{{ route('library.images.thumb', $image) }}"
                            alt="{{ $image->original_filename }}"
                            title="{{ $tooltip }}"
                            loading="lazy"
                            decoding="async"
                            fetchpriority="low"
                        >
                    </div>
                    <div class="recent-upload-body">
                        <h3 class="recent-upload-title" title="{{ $tooltip }}">{{ $image->original_filename }}</h3>
                        @if ($galleryTitles->isNotEmpty())
                            <p class="meta">In {{ $galleryTitles->join(', ') }}</p>
                        @endif
                        <p class="meta">{{ $dimensions }}</p>
                        <div class="card-actions">
                            <a class="btn-link" href="{{ route('library.images.galleries.edit', $image) }}">Manage Archive Entries</a>
                        </div>
                    </div>
                </article>
            @endforeach
        </div>
    @endif
</div>
