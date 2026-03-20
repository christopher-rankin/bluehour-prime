@extends('layouts.app')

@section('title', 'Image Recycle Bin')

@section('header_stats')
    @include('partials.archive-stats-inline', ['archiveStats' => $archiveStats])
@endsection

@section('content')
<section>
    <h1>Image Recycle Bin</h1>
    @if ($images->isEmpty())
        <p>No recycled images right now.</p>
    @else
        <div class="thumb-grid">
            @foreach ($images as $image)
                <article class="thumb-card">
                    <div class="library-thumb-shell">
                        <form method="post" action="{{ route('library.images.restore', $image) }}" class="library-thumb-restore-form">
                            @csrf
                            <button
                                type="submit"
                                class="library-thumb-action library-thumb-action--restore"
                                data-image-restore
                                aria-label="Restore {{ $image->original_filename }}"
                                title="Restore {{ $image->original_filename }}"
                            >
                                <span class="library-thumb-action-icon library-thumb-action-icon--restore" aria-hidden="true"></span>
                            </button>
                        </form>
                        <img src="{{ route('library.recycle-bin.images.thumb', $image) }}" alt="{{ $image->original_filename }}">
                    </div>
                    <p>{{ $image->original_filename }}</p>
                    <p class="meta">{{ $image->width }}x{{ $image->height }}</p>
                    <p class="meta">Recycled {{ $image->deleted_at?->diffForHumans() ?? 'recently' }}</p>
                </article>
            @endforeach
        </div>
    @endif
</section>
@endsection

@section('header_actions')
    <form method="get" action="{{ route('library.index') }}" class="inline-form">
        <button type="submit">My Images</button>
    </form>
    <form method="post" action="{{ route('library.recycle-bin.empty') }}" class="inline-form" onsubmit="return confirm('Permanently delete all images in the Recycle Bin?');">
        @csrf
        <button type="submit">Empty</button>
    </form>
@endsection
