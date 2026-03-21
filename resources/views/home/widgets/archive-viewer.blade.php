@php
    $gallery = $archiveViewer['gallery'] ?? null;
    $images = $archiveViewer['images'] ?? collect();
    $hideGalleryContext = (bool) ($archiveViewer['hide_gallery_context'] ?? false);
    $photoCountLabel = trim((string) ($archiveViewer['photo_count_label'] ?? ''));
@endphp

<div
    class="archive-viewer-widget"
    @if ($photoCountLabel !== '')
        data-widget-header-meta-text="{{ $photoCountLabel }}"
    @endif
>
    @if (! $gallery)
        <p class="archive-viewer-empty">Select an archive in widget settings to display images here.</p>
    @else
        @unless ($hideGalleryContext)
            <div class="archive-viewer-header">
                <p class="archive-viewer-kicker meta">Showing images from</p>
                <h4 class="archive-viewer-title">
                    <a href="{{ route('galleries.show', $gallery) }}">{{ $gallery->title }}</a>
                </h4>
            </div>
        @endunless

        @if ($images->isEmpty())
            <p class="archive-viewer-empty">This archive does not have any images to show yet.</p>
        @else
            <div class="archive-viewer-grid" data-managed-image-grid>
                @foreach ($images as $link)
                    @php
                        $image = $link['image'];
                        $tooltip = $link['tooltip'] ?? $image->original_filename;
                    @endphp
                    <article class="archive-viewer-card">
                        <div class="archive-viewer-thumb-shell">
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
                            <a class="archive-viewer-thumb-link" href="{{ route('images.show', [$gallery, $image]) }}" title="{{ $tooltip }}">
                                <img
                                    class="archive-viewer-thumb"
                                    src="{{ $link['thumb_url'] }}"
                                    alt="{{ $image->original_filename }}"
                                    title="{{ $tooltip }}"
                                    loading="lazy"
                                    decoding="async"
                                    fetchpriority="low"
                                >
                                <span class="widget-media-overlay-title" aria-hidden="true">
                                    <span class="widget-media-overlay-title-text">{{ $image->original_filename }}</span>
                                </span>
                            </a>
                        </div>
                        <div class="archive-viewer-body">
                            <h5 class="archive-viewer-image-title">
                                <a href="{{ route('images.show', [$gallery, $image]) }}" title="{{ $tooltip }}">
                                    {{ $image->original_filename }}
                                </a>
                            </h5>
                            <p class="meta">Uploaded {{ $image->created_at?->diffForHumans() ?? 'recently' }}</p>
                        </div>
                    </article>
                @endforeach
            </div>
        @endif
    @endif
</div>
