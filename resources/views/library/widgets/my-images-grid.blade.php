<div data-managed-image-grid>
    @if ($images->isEmpty())
        <p>No images uploaded yet.</p>
    @else
        <div class="thumb-grid">
            @foreach ($images as $entry)
                @php
                    $image = $entry['image'];
                    $tooltip = $entry['tooltip'] ?? $image->original_filename;
                    $dimensions = $entry['dimensions'] ?? 'Unknown size';
                @endphp
                <article class="thumb-card">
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
                        <img
                            src="{{ route('library.images.thumb', $image) }}"
                            alt="{{ $image->original_filename }}"
                            title="{{ $tooltip }}"
                            loading="lazy"
                            decoding="async"
                            fetchpriority="low"
                        >
                    </div>
                    <p title="{{ $tooltip }}">{{ $image->original_filename }}</p>
                    <p class="meta">{{ $dimensions }}</p>
                    <div class="card-actions">
                        <a class="btn-link" href="{{ route('library.images.galleries.edit', $image) }}">Manage Archive Entries</a>
                    </div>
                </article>
            @endforeach
        </div>
    @endif
</div>
