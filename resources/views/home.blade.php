@extends('layouts.app')

@section('title', 'Home')

@section('content')
<section>
    <h1>Bluehour Archive</h1>
    <p class="meta">Welcome to the archive.</p>
</section>

<section>
    <h2>Gallery Updates</h2>
    @if ($galleryUpdates->isEmpty())
        <p>No recent gallery updates.</p>
    @else
        <div class="home-link-list">
            @foreach ($galleryUpdates as $gallery)
                <article class="panel">
                    <h3><a href="{{ route('galleries.show', $gallery) }}">{{ $gallery->title }}</a></h3>
                    <p class="meta">
                        Updated {{ $gallery->updated_at?->diffForHumans() ?? 'recently' }}
                        @if ($gallery->owner)
                            · {{ $gallery->owner->display_name }}
                        @endif
                    </p>
                </article>
            @endforeach
        </div>
    @endif
</section>

<section>
    <h2>Recent Uploads</h2>
    @if ($recentUploads->isEmpty())
        <p>{{ $isPersonalUploads ? 'No recent uploads yet.' : 'No recent public uploads yet.' }}</p>
    @else
        <div class="home-link-list">
            @foreach ($recentUploads as $link)
                @php
                    $gallery = $link->gallery;
                    $image = $link->image;
                @endphp
                <article class="panel">
                    <h3>
                        <a href="{{ route('images.show', [$gallery, $image]) }}">
                            {{ $image->original_filename }}
                        </a>
                    </h3>
                    <p class="meta">
                        In <a href="{{ route('galleries.show', $gallery) }}">{{ $gallery->title }}</a>
                        · Uploaded {{ $image->created_at?->diffForHumans() ?? 'recently' }}
                    </p>
                </article>
            @endforeach
        </div>
    @endif
</section>
@endsection
