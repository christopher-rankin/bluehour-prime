@extends('layouts.app')

@section('title', 'The Archive')

@section('header_stats')
    @include('partials.archive-stats-inline', ['archiveStats' => $archiveStats])
@endsection

@section('content')
<section>
    <h1>The Archive</h1>
    @if ($galleries->isEmpty())
        <p>No archive entries yet.</p>
    @else
        <div class="gallery-grid">
            @foreach ($galleries as $gallery)
                @php
                    $hasPreviewImage = $gallery->hasPreviewImage();
                    $isPrivateGallery = $gallery->visibility !== 'public';
                    $visibilityTooltip = $isPrivateGallery ? 'Private gallery' : 'Public gallery';
                @endphp
                <article class="card">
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
                        <span class="gallery-visibility-badge" aria-label="{{ $visibilityTooltip }}" title="{{ $visibilityTooltip }}">
                            {{ $isPrivateGallery ? '🔒' : '🌎' }}
                        </span>
                        <span class="gallery-title-overlay" aria-hidden="true">{{ $gallery->title }}</span>
                    </a>
                    <h3 @class(['gallery-title-hidden' => true])>
                        <a href="{{ route('galleries.show', $gallery) }}">{{ $gallery->title }}</a>
                    </h3>
                    <p>{{ $gallery->description ?: 'No description' }}</p>
                    @auth
                        @if (auth()->id() === (int) $gallery->owner_user_id)
                            <div class="card-actions">
                                <form method="get" action="{{ route('galleries.edit', $gallery) }}" class="inline-form">
                                    <button type="submit">Edit Entry</button>
                                </form>
                                <form method="post" action="{{ route('galleries.destroy', $gallery) }}" class="inline-form" onsubmit="return confirm('Delete this archive entry permanently? This cannot be undone.');">
                                    @csrf
                                    @method('DELETE')
                                    <button type="submit">Delete Entry</button>
                                </form>
                            </div>
                        @endif
                    @endauth
                </article>
            @endforeach
        </div>
    @endif
</section>
@endsection

@section('footer_actions')
    <form method="get" action="{{ route('galleries.create') }}" class="inline-form">
        <button type="submit">Create Entry</button>
    </form>
@endsection
