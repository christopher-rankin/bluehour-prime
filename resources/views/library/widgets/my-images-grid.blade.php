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
                    data-image-rename-url="{{ route('library.images.rename', $image) }}"
                    data-image-metadata-url="{{ route('library.images.metadata.show', $image) }}"
                    data-image-metadata-update-url="{{ route('library.images.metadata.update', $image) }}"
                    data-image-dimensions="{{ $dimensions }}"
                    data-image-width="{{ $entry['width'] ?? ($image->width ?? '') }}"
                    data-image-height="{{ $entry['height'] ?? ($image->height ?? '') }}"
                    data-image-owner="{{ $entry['owner_name'] ?? 'Unknown owner' }}"
                    data-image-uploaded-label="{{ $entry['uploaded_at_label'] ?? 'recently' }}"
                    data-image-uploaded-iso="{{ $entry['uploaded_at_iso'] ?? '' }}"
                    data-image-thumb-url="{{ $entry['thumb_url'] ?? route('library.images.thumb', $image) }}"
                    data-image-display-url="{{ $entry['display_url'] ?? ($entry['thumb_url'] ?? route('library.images.thumb', $image)) }}"
                    data-image-download-url="{{ $entry['download_url'] ?? route('library.images.download', $image) }}"
                    data-image-convert-url="{{ $entry['convert_url'] ?? route('library.images.convert', $image) }}"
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
                            <button
                                type="button"
                                class="managed-image-card-glyph managed-image-card-glyph--convert"
                                data-image-convert
                                data-convert-url="{{ $entry['convert_url'] ?? route('library.images.convert', $image) }}"
                                data-filename="{{ $image->original_filename }}"
                                title="Convert image"
                                aria-label="Convert {{ $image->original_filename }}"
                            >
                                <svg class="managed-image-card-glyph-icon" viewBox="0 0 24 24" aria-hidden="true">
                                    <path d="M7.2 8.6A5.7 5.7 0 0 1 17 7.7"></path>
                                    <path d="M16.9 4.9v3.1h-3.1"></path>
                                    <path d="M16.8 15.4A5.7 5.7 0 0 1 7 16.3"></path>
                                    <path d="M7.1 19.1V16h3.1"></path>
                                </svg>
                            </button>
                            <button
                                type="button"
                                class="managed-image-card-glyph managed-image-card-glyph--download"
                                data-image-download
                                data-download-url="{{ $entry['download_url'] ?? route('library.images.download', $image) }}"
                                data-filename="{{ $image->original_filename }}"
                                title="Download image"
                                aria-label="Download {{ $image->original_filename }}"
                            >
                                <svg class="managed-image-card-glyph-icon" viewBox="0 0 24 24" aria-hidden="true">
                                    <path d="M12 4.5v9.7"></path>
                                    <path d="m8.8 11.2 3.2 3.2 3.2-3.2"></path>
                                    <path d="M5.5 17.5h13"></path>
                                    <path d="M7.5 17.5v2h9v-2"></path>
                                </svg>
                            </button>
                            <a
                                class="managed-image-card-glyph managed-image-card-glyph--copy"
                                href="{{ $entry['manage_url'] ?? route('library.images.galleries.edit', $image) }}"
                                title="Copy to other archives"
                                aria-label="Copy {{ $image->original_filename }} to other archives"
                            >
                                <svg class="managed-image-card-glyph-icon" viewBox="0 0 24 24" aria-hidden="true">
                                    <rect x="2.75" y="3.25" width="7.85" height="11.5" rx="1.5"></rect>
                                    <rect x="6.45" y="7.3" width="7.85" height="11.5" rx="1.5"></rect>
                                    <path d="M10.25 13.05h11.55"></path>
                                    <path d="M18.8 10.3 21.8 13.05 18.8 15.8"></path>
                                </svg>
                            </a>
                            @if (auth()->id() === (int) $image->owner_user_id)
                                <button
                                    type="button"
                                    class="managed-image-card-glyph managed-image-card-glyph--rename"
                                    data-image-rename
                                    data-rename-url="{{ route('library.images.rename', $image) }}"
                                    data-metadata-url="{{ route('library.images.metadata.show', $image) }}"
                                    data-metadata-update-url="{{ route('library.images.metadata.update', $image) }}"
                                    data-image-id="{{ $entry['image_id'] ?? $image->id }}"
                                    data-filename="{{ $image->original_filename }}"
                                    title="Edit image metadata"
                                    aria-label="Edit metadata for {{ $image->original_filename }}"
                                >
                                    <svg class="managed-image-card-glyph-icon" viewBox="0 0 24 24" aria-hidden="true">
                                        <path d="M6 18.5 16.7 7.8l3.5 3.5L9.5 22H6v-3.5Z"></path>
                                        <path d="M14.6 5.9 18.1 2.4 21.6 5.9 18.1 9.4"></path>
                                        <path d="M8.2 15.8 11.7 19.3"></path>
                                        <path d="M4.5 22h7.8"></path>
                                    </svg>
                                </button>
                                <button
                                    type="button"
                                    class="managed-image-card-glyph managed-image-card-glyph--delete"
                                    data-image-delete
                                    data-delete-url="{{ route('library.images.destroy', $image) }}"
                                    data-filename="{{ $image->original_filename }}"
                                    title="Move {{ $image->original_filename }} to the Recycle Bin"
                                    aria-label="Move {{ $image->original_filename }} to the Recycle Bin"
                                >
                                    <span class="library-thumb-delete-icon library-thumb-delete-icon--classic managed-image-card-glyph-trash-icon" aria-hidden="true"></span>
                                </button>
                            @endif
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
