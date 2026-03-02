@extends('layouts.app')

@section('title', 'Galleries')

@section('content')
<section>
    <h1>Galleries</h1>
    @if ($galleries->isEmpty())
        <p>No galleries yet.</p>
    @else
        <div class="gallery-grid">
            @foreach ($galleries as $gallery)
                <article class="card">
                    <h3><a href="{{ route('galleries.show', $gallery) }}">{{ $gallery->title }}</a></h3>
                    <p>{{ $gallery->description ?: 'No description' }}</p>
                    <p class="meta">{{ ucfirst($gallery->visibility) }}</p>
                </article>
            @endforeach
        </div>
    @endif
</section>
@endsection
