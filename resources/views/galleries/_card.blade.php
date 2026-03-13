@php
    $hasPreviewImage = $gallery->hasPreviewImage();
    $isPrivateGallery = $gallery->visibility !== 'public';
    $visibilityTooltip = $isPrivateGallery ? 'Private archive' : 'Public archive';
    $isOwnedByCurrentUser = auth()->id() === (int) $gallery->owner_user_id;
    $ownerName = $gallery->owner?->display_name ?? 'Unknown owner';
@endphp

<article class="card gallery-card">
    <a class="gallery-preview-link" href="{{ route('galleries.show', $gallery) }}" title="{{ $visibilityTooltip }}">
        @if ($hasPreviewImage)
            <img
                class="gallery-preview-image"
                src="{{ route('galleries.preview', $gallery) }}"
                alt="{{ $gallery->title }} preview image"
            >
        @else
            @include('partials.archive-ghost-thumb', ['class' => 'gallery-preview-image archive-ghost-thumb--gallery'])
        @endif
        <span class="gallery-title-overlay" aria-hidden="true">{{ $gallery->title }}</span>
    </a>
    <span class="gallery-visibility-badge" aria-label="{{ $visibilityTooltip }}" title="{{ $visibilityTooltip }}">
        {{ $isPrivateGallery ? '🔒' : '🌎' }}
    </span>
    @if ($isOwnedByCurrentUser)
        <form
            method="post"
            action="{{ route('galleries.destroy', $gallery) }}"
            class="gallery-card-delete-form"
            onsubmit="return confirm('Move this archive to the Recycle Bin? Images that only live in this archive will move there too.');"
        >
            @csrf
            @method('DELETE')
            <button
                type="submit"
                class="gallery-card-delete"
                aria-label="Delete {{ $gallery->title }}"
                title="Delete {{ $gallery->title }}"
            >
                &times;
            </button>
        </form>
    @endif
    <h3 @class(['gallery-title-hidden' => true])>
        <a href="{{ route('galleries.show', $gallery) }}">{{ $gallery->title }}</a>
    </h3>
    @unless ($isOwnedByCurrentUser)
        <p class="meta gallery-card-owner">By {{ $ownerName }}</p>
    @endunless
    <p>{{ $gallery->description ?: 'No description' }}</p>
    @if ($isOwnedByCurrentUser)
        <div class="card-actions">
            <form method="get" action="{{ route('galleries.edit', $gallery) }}" class="inline-form">
                <button type="submit">Edit</button>
            </form>
        </div>
    @endif
</article>
