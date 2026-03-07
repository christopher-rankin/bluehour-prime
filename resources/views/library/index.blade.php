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
                    <a class="btn-link" href="{{ route('library.images.galleries.edit', $image) }}">Manage Galleries</a>
                </article>
            @endforeach
        </div>
    @endif
</section>
@endsection
