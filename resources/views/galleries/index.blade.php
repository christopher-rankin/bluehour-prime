@extends('layouts.app')

@section('title', 'Galleries')

@section('header_stats')
    @include('partials.archive-stats-inline', ['archiveStats' => $archiveStats])
@endsection

@section('content')
<section>
    <h1>Galleries</h1>
    @if ($galleries->isEmpty())
        <p>No galleries yet.</p>
    @else
        <div class="gallery-grid">
            @foreach ($galleries as $gallery)
                @php
                    $isPrivateGallery = $gallery->visibility !== 'public';
                    $visibilityTooltip = $isPrivateGallery ? 'Private gallery' : 'Public gallery';
                @endphp
                <article class="card">
                    @if ($gallery->hasPreviewImage())
                        <a class="gallery-preview-link" href="{{ route('galleries.show', $gallery) }}" title="{{ $visibilityTooltip }}">
                            <img
                                class="gallery-preview-image"
                                src="{{ route('galleries.preview', $gallery) }}"
                                alt="{{ $gallery->title }} preview image"
                            >
                            <span class="gallery-visibility-badge" aria-label="{{ $visibilityTooltip }}" title="{{ $visibilityTooltip }}">
                                {{ $isPrivateGallery ? '🔒' : '🪐' }}
                            </span>
                            <span class="gallery-title-overlay" aria-hidden="true">{{ $gallery->title }}</span>
                        </a>
                    @endif
                    <h3 @class(['gallery-title-hidden' => $gallery->hasPreviewImage()])>
                        <a href="{{ route('galleries.show', $gallery) }}">{{ $gallery->title }}</a>
                    </h3>
                    <p>{{ $gallery->description ?: 'No description' }}</p>
                    @auth
                        @if (auth()->id() === (int) $gallery->owner_user_id)
                            <div class="card-actions">
                                <form method="get" action="{{ route('galleries.edit', $gallery) }}" class="inline-form">
                                    <button type="submit">Edit Gallery</button>
                                </form>
                                <form method="post" action="{{ route('galleries.destroy', $gallery) }}" class="inline-form" onsubmit="return confirm('Delete this gallery permanently? This cannot be undone.');">
                                    @csrf
                                    @method('DELETE')
                                    <button type="submit">Delete Gallery</button>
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
        <button type="submit">Create Gallery</button>
    </form>
@endsection
