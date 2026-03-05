@extends('layouts.app')

@section('title', 'Upload Images')

@section('content')
<section class="gallery-select-shell">
    <h1>Upload Images</h1>

    <form method="post" action="{{ route('upload.store') }}" enctype="multipart/form-data" class="stack-form">
        @csrf
        <label>Image files
            <input type="file" name="images[]" multiple required>
        </label>

        <fieldset>
            <legend>Add uploaded files to galleries</legend>
            @php
                $selectedGalleryIds = collect(old('gallery_ids', []))->map(fn ($id) => (int) $id)->all();
            @endphp
            <div class="gallery-select-grid">
                @foreach ($galleries as $gallery)
                    <label class="gallery-select-card">
                        <input type="checkbox" name="gallery_ids[]" value="{{ $gallery->id }}" @checked(in_array((int) $gallery->id, $selectedGalleryIds, true))>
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

        <button type="submit">Upload</button>
    </form>
</section>
@endsection
