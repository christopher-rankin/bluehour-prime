@extends('layouts.app')

@section('title', 'System Images')

@section('header_stats')
    @include('partials.archive-stats-inline', ['archiveStats' => $archiveStats])
@endsection

@section('content')
<section>
    <h1>System Images</h1>
    @if ($images->isEmpty())
        <p>No system images are currently assigned to theme backgrounds.</p>
    @else
        <div class="thumb-grid">
            @foreach ($images as $image)
                <article class="thumb-card">
                    <div class="library-thumb-shell">
                        <img src="{{ route('library.images.thumb', $image) }}" alt="{{ $image->original_filename }}">
                    </div>
                    <p>{{ $image->original_filename }}</p>
                    <p class="meta">{{ $image->width }}x{{ $image->height }}</p>
                    <p class="meta">
                        Used by {{ $image->theme_background_assets_count }} theme background {{ \Illuminate\Support\Str::plural('preset', $image->theme_background_assets_count) }}
                    </p>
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
@endsection
