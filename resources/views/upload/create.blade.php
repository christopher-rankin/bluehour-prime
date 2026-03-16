@extends('layouts.app')

@section('title', 'Upload Images')

@section('content')
<section class="gallery-select-shell upload-page-shell">
    <h1 class="upload-page-title">Upload Images</h1>

    <form id="upload-images-form" method="post" action="{{ route('upload.store') }}" enctype="multipart/form-data" class="stack-form" data-uuid-v7-sync-form>
        @csrf
        <label>Image files
            <input id="upload-images-input" class="upload-file-input" type="file" name="images[]" accept="image/*" multiple required>
        </label>
        <section id="upload-selected-preview" class="upload-selected-preview hidden" aria-live="polite">
            <h2 class="upload-selected-preview-title">Selected Files</h2>
            <div id="upload-selected-grid" class="recent-upload-grid upload-selected-grid"></div>
        </section>

        <fieldset>
            <legend>Add uploaded files to archive entries</legend>
            @php
                $selectedGalleryIds = collect(old('gallery_ids', []))->map(fn ($id) => (int) $id)->all();
            @endphp
            <div class="gallery-select-grid">
                @foreach ($galleries as $gallery)
                    <label class="gallery-select-card">
                        <input
                            type="checkbox"
                            name="gallery_ids[]"
                            value="{{ $gallery->id }}"
                            data-uuid-v7-name="gallery_uuid_v7s[]"
                            data-uuid-v7-value="{{ $gallery->uuid_v7_text }}"
                            @checked(in_array((int) $gallery->id, $selectedGalleryIds, true))
                        >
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
    </form>
</section>
@endsection

@section('header_actions')
    <button type="submit" form="upload-images-form">Upload</button>
@endsection

@section('scripts')
    <script src="{{ asset('js/upload-preview.js') }}?v={{ filemtime(public_path('js/upload-preview.js')) }}"></script>
    <script src="{{ asset('js/form-uuid-v7-sync.js') }}?v={{ filemtime(public_path('js/form-uuid-v7-sync.js')) }}"></script>
@endsection
