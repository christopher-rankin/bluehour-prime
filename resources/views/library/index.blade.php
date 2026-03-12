@extends('layouts.app')

@section('title', 'Library')

@section('header_stats')
    @include('partials.archive-stats-inline', ['archiveStats' => $archiveStats])
@endsection

@section('content')
<section>
    <h1>Image Library</h1>
    @if ($images->isEmpty())
        <p>No images uploaded yet.</p>
    @else
        <div class="thumb-grid">
            @foreach ($images as $image)
                <article class="thumb-card">
                    <img src="{{ route('library.images.thumb', $image) }}" alt="{{ $image->original_filename }}">
                    <p>{{ $image->original_filename }}</p>
                    <p class="meta">{{ $image->width }}x{{ $image->height }}</p>
                    <div class="card-actions">
                        <a class="btn-link" href="{{ route('library.images.galleries.edit', $image) }}">Manage Archive Entries</a>
                        @if (auth()->id() === (int) $image->owner_user_id)
                            <form method="post" action="{{ route('library.images.destroy', $image) }}" class="inline-form" onsubmit="return confirm('Delete this image permanently? This cannot be undone.');">
                                @csrf
                                @method('DELETE')
                                <button type="submit">Delete Image</button>
                            </form>
                        @endif
                    </div>
                </article>
            @endforeach
        </div>
    @endif
</section>
@endsection

@section('footer_actions')
    <form method="get" action="{{ route('upload.create') }}" class="inline-form">
        <button type="submit">Upload Image</button>
    </form>
@endsection
