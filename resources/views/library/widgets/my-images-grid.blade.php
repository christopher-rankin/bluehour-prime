@php
    $gridPage = (int) ($pagination['page'] ?? 1);
    $gridPerPage = (int) ($pagination['per_page'] ?? 60);
    $gridHasMore = (bool) ($pagination['has_more'] ?? false);
    $gridNextPage = $pagination['next_page'] ?? null;
@endphp

<div
    data-managed-image-grid
    data-page-widget="image-grid"
    data-grid-page="{{ $gridPage }}"
    data-grid-per-page="{{ $gridPerPage }}"
    data-grid-has-more="{{ $gridHasMore ? 'true' : 'false' }}"
    data-grid-next-page="{{ $gridNextPage ?? '' }}"
    data-empty-message-no-selection="Select an archive in the Archive Selector to view images."
    data-empty-message-no-results="There are no images to display from the selected archive."
>
    @if ($images->isEmpty())
        <p data-page-image-grid-empty>{{ $emptyMessage ?? 'Select an archive in the Archive Selector to view images.' }}</p>
    @else
        <p class="meta managed-image-grid-summary" data-page-image-grid-summary></p>
        <div class="thumb-grid">
            @foreach ($images as $entry)
                @php
                    $image = $entry['image'];
                    $tooltip = $entry['tooltip'] ?? $image->original_filename;
                    $dimensions = $entry['dimensions'] ?? 'Unknown size';
                @endphp
                <article
                    class="thumb-card managed-image-card"
                    data-managed-image-card
                    data-image-id="{{ $entry['image_id'] ?? $image->id }}"
                    data-image-uuid-v7="{{ $entry['image_uuid_v7'] ?? $image->uuid_v7_text }}"
                    data-image-title="{{ $image->original_filename }}"
                    data-image-dimensions="{{ $dimensions }}"
                    data-image-owner="{{ $entry['owner_name'] ?? 'Unknown owner' }}"
                    data-image-uploaded-label="{{ $entry['uploaded_at_label'] ?? 'recently' }}"
                    data-image-uploaded-iso="{{ $entry['uploaded_at_iso'] ?? '' }}"
                    data-image-thumb-url="{{ $entry['thumb_url'] ?? route('library.images.thumb', $image) }}"
                    data-image-manage-url="{{ $entry['manage_url'] ?? route('library.images.galleries.edit', $image) }}"
                    data-image-delete-url="{{ $entry['delete_url'] ?? route('library.images.destroy', $image) }}"
                    data-image-archive-ids='@json($entry['gallery_ids'] ?? [])'
                    data-image-archive-titles='@json(($entry['gallery_titles'] ?? collect())->values()->all())'
                >
                    <div class="library-thumb-shell">
                        @if (auth()->id() === (int) $image->owner_user_id)
                            <button
                                type="button"
                                class="library-thumb-delete"
                                data-image-delete
                                data-delete-url="{{ route('library.images.destroy', $image) }}"
                                data-filename="{{ $image->original_filename }}"
                                aria-label="Move {{ $image->original_filename }} to the Recycle Bin"
                                title="Move {{ $image->original_filename }} to the Recycle Bin"
                            >
                                <span class="library-thumb-delete-icon library-thumb-delete-icon--classic" aria-hidden="true"></span>
                            </button>
                        @endif
                        <button type="button" class="library-thumb-select" data-image-select data-image-id="{{ $entry['image_id'] ?? $image->id }}" title="{{ $tooltip }}">
                            <img
                                src="{{ $entry['thumb_url'] ?? route('library.images.thumb', $image) }}"
                                alt="{{ $image->original_filename }}"
                                title="{{ $tooltip }}"
                                loading="lazy"
                                decoding="async"
                                fetchpriority="low"
                            >
                        </button>
                        <div class="managed-image-card-glyphs" aria-label="Image actions">
                            <a
                                class="managed-image-card-glyph managed-image-card-glyph--copy"
                                href="{{ $entry['manage_url'] ?? route('library.images.galleries.edit', $image) }}"
                                title="Copy to other archives"
                                aria-label="Copy {{ $image->original_filename }} to other archives"
                            >
                                <svg class="managed-image-card-glyph-icon" viewBox="0 0 24 24" aria-hidden="true">
                                    <rect x="5" y="7" width="8" height="8" rx="1.4"></rect>
                                    <path d="M9 11h10.2"></path>
                                    <path d="M16.2 8.2 19.2 11l-3 2.8"></path>
                                </svg>
                            </a>
                        </div>
                    </div>
                    <p class="managed-image-card-title" title="{{ $tooltip }}">{{ $image->original_filename }}</p>
                    <p class="meta managed-image-card-dimensions">{{ $dimensions }}</p>
                </article>
            @endforeach
        </div>
        <div class="managed-image-grid-footer" @if (! $gridHasMore) hidden @endif>
            <button type="button" class="btn-link managed-image-grid-more" data-managed-image-grid-more @if (! $gridHasMore) hidden @endif>
                Load More
            </button>
            <p class="meta managed-image-grid-status" data-managed-image-grid-status></p>
        </div>
    @endif
</div>
