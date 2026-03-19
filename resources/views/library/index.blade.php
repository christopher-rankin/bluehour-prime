@extends('layouts.app')

@section('title', 'My Images')

@section('header_stats')
    @include('partials.archive-stats-inline', ['archiveStats' => $archiveStats])
@endsection

@section('content')
<section>
    <h1>My Images</h1>
    @if ($images->isEmpty())
        <p>No images uploaded yet.</p>
    @else
        <div class="thumb-grid">
            @foreach ($images as $image)
                <article class="thumb-card">
                    <div class="library-thumb-shell">
                        @if (auth()->id() === (int) $image->owner_user_id)
                            <form method="post" action="{{ route('library.images.destroy', $image) }}" class="library-thumb-delete-form">
                                @csrf
                                @method('DELETE')
                                <button
                                    type="submit"
                                    class="library-thumb-delete"
                                    aria-label="Move {{ $image->original_filename }} to the Recycle Bin"
                                    title="Move {{ $image->original_filename }} to the Recycle Bin"
                                >
                                    <span class="library-thumb-delete-icon" aria-hidden="true"></span>
                                </button>
                            </form>
                        @endif
                        <img src="{{ route('library.images.thumb', $image) }}" alt="{{ $image->original_filename }}">
                    </div>
                    <p>{{ $image->original_filename }}</p>
                    <p class="meta">{{ $image->width }}x{{ $image->height }}</p>
                    <div class="card-actions">
                        <a class="btn-link" href="{{ route('library.images.galleries.edit', $image) }}">Manage Archive Entries</a>
                    </div>
                </article>
            @endforeach
        </div>
    @endif
</section>
@endsection

@section('header_actions')
    <form method="get" action="{{ route('library.recycle-bin') }}" class="inline-form">
        <button type="submit">Recycle Bin</button>
    </form>
    <form method="get" action="{{ route('upload.create') }}" class="inline-form">
        <button type="submit">Upload Image</button>
    </form>
    <form method="post" action="{{ route('library.recycle-bin.empty') }}" class="inline-form" onsubmit="return confirm('Permanently delete all images in the Recycle Bin?');">
        @csrf
        <button type="submit">Empty Recycle Bin</button>
    </form>
    @if (auth()->user()->isAdmin())
        <form method="get" action="{{ route('library.system-images') }}" class="inline-form">
            <button type="submit">System Images</button>
        </form>
    @endif
@endsection
