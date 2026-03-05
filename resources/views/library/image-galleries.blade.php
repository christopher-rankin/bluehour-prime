@extends('layouts.app')

@section('title', 'Assign Galleries')

@section('content')
<section class="gallery-select-shell">
    <h1>Assign Galleries</h1>
    <p><strong>{{ $image->original_filename }}</strong></p>

    <form method="post" action="{{ route('library.images.galleries.update', $image) }}" class="stack-form">
        @csrf
        <fieldset>
            <legend>Galleries</legend>
            <div class="gallery-select-grid">
                @foreach ($galleries as $gallery)
                    <label class="gallery-select-card">
                        <input type="checkbox" name="gallery_ids[]" value="{{ $gallery->id }}" @checked(in_array($gallery->id, $selectedGalleryIds, true))>
                        <img
                            class="gallery-select-thumb"
                            src="{{ $gallery->hasPreviewImage() ? route('galleries.preview', $gallery) : asset('images/bluehour_archive_icon/bluehour_archive_icon_transparent_128.png') }}"
                            alt="{{ $gallery->title }} preview image"
                        >
                        <span class="gallery-select-title">{{ $gallery->title }}</span>
                        <span class="meta">
                            {{ ucfirst($gallery->visibility) }}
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
