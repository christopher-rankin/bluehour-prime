@extends('layouts.app')

@section('title', 'Assign Archive Entries')

@section('content')
<section class="gallery-select-shell">
    <h1>Assign Archive Entries</h1>
    <p><strong>{{ $image->original_filename }}</strong></p>

    <form method="post" action="{{ route('library.images.galleries.update', $image) }}" class="stack-form">
        @csrf
        <fieldset>
            <legend>Archive Entries</legend>
            <div class="gallery-select-grid">
                @foreach ($galleries as $gallery)
                    <label class="gallery-select-card">
                        <input type="checkbox" name="gallery_ids[]" value="{{ $gallery->id }}" @checked(in_array($gallery->id, $selectedGalleryIds, true))>
                        @if ($gallery->hasPreviewImage())
                            <img
                                class="gallery-select-thumb"
                                src="{{ route('galleries.preview', $gallery) }}"
                                alt="{{ $gallery->title }} preview image"
                            >
                        @else
                            @include('partials.archive-ghost-thumb', ['class' => 'gallery-select-thumb archive-ghost-thumb--select'])
                        @endif
                        <span class="gallery-select-title">{{ $gallery->title }}</span>
                        <span class="meta">
                            {{ $gallery->visibilityLabel() }}
                            @if ($gallery->owner)
                                · {{ $gallery->owner->display_name }}
                            @endif
                        </span>
                    </label>
                @endforeach
            </div>
        </fieldset>

        <button type="submit">Save Assignments</button>
    </form>
</section>
@endsection
