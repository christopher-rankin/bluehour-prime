@extends('layouts.app')

@section('title', 'Upload Images')

@section('content')
<section class="gallery-select-shell upload-page-shell">
    <h1 class="upload-page-title">Upload Images</h1>

    <form id="upload-images-form" method="post" action="{{ route('upload.store') }}" enctype="multipart/form-data" class="stack-form" data-uuid-v7-sync-form data-upload-form>
        @csrf
        <label>Image files
            <input id="upload-images-input" class="upload-file-input" type="file" name="images[]" accept="image/*" multiple required>
        </label>

        <fieldset class="upload-folder-fieldset">
            <legend>Folder Upload</legend>
            <p class="meta">Choose a folder and then filter the uploadable image files that should be uploaded from it.</p>

            <label>Photo folder
                <input id="upload-folder-input" class="upload-file-input" type="file" webkitdirectory directory multiple>
            </label>

            <div class="upload-folder-filters" data-upload-folder-filters>
                <div class="upload-filter-mode-group" role="radiogroup" aria-label="Folder upload pattern">
                    <label class="upload-filter-mode-option">
                        <input type="radio" name="upload_filter_mode" value="all" checked data-upload-filter-mode>
                        <span>All files (*.*)</span>
                    </label>
                    <label class="upload-filter-mode-option">
                        <input type="radio" name="upload_filter_mode" value="types" data-upload-filter-mode>
                        <span>Only selected image types</span>
                    </label>
                    <label class="upload-filter-mode-option">
                        <input type="radio" name="upload_filter_mode" value="dates" data-upload-filter-mode>
                        <span>Files within a date range</span>
                    </label>
                </div>

                <div class="upload-filter-panel" data-upload-filter-panel="types" hidden>
                    <p class="meta">Select the image types to include from the chosen folder.</p>
                    <div class="upload-type-checkbox-grid">
                        @foreach ($allowedUploadExtensions as $extension)
                            <label class="upload-type-checkbox">
                                <input type="checkbox" value="{{ $extension }}" data-upload-type-filter @checked(in_array($extension, ['jpg', 'jpeg', 'png', 'gif', 'webp'], true))>
                                <span>{{ strtoupper($extension) }}</span>
                            </label>
                        @endforeach
                    </div>
                </div>

                <div class="upload-filter-panel" data-upload-filter-panel="dates" hidden>
                    <p class="meta">Date matching uses each file’s last modified date from the selected folder.</p>
                    <div class="upload-date-range-grid">
                        <label>Start Date
                            <input type="date" data-upload-date-start>
                        </label>
                        <label>End Date
                            <input type="date" data-upload-date-end>
                        </label>
                    </div>
                </div>
            </div>

            <p class="meta upload-folder-summary" data-upload-selection-summary>Choose files directly or point to a folder to start.</p>
        </fieldset>

        <section class="upload-progress-shell hidden" data-upload-progress-shell aria-live="polite">
            <div class="upload-progress-header">
                <span class="meta upload-progress-label" data-upload-progress-label>Preparing upload…</span>
                <span class="meta upload-progress-percent" data-upload-progress-percent>0%</span>
            </div>
            <div class="upload-progress-track" data-upload-progress-track hidden aria-hidden="true">
                <span class="upload-progress-bar" data-upload-progress-bar></span>
            </div>
        </section>

        <section id="upload-selected-preview" class="upload-selected-preview hidden" aria-live="polite">
            <h2 class="upload-selected-preview-title">Selected Files</h2>
            <div id="upload-selected-grid" class="recent-upload-grid upload-selected-grid"></div>
        </section>

        <fieldset>
            <legend>Add uploaded files to archive entries</legend>
            <p class="meta">Select at least one archive. Uploads now require a destination archive.</p>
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
    <button id="upload-images-submit" type="submit" form="upload-images-form">Upload</button>
@endsection

@section('scripts')
    <script src="{{ asset('js/upload-preview.js') }}?v={{ filemtime(public_path('js/upload-preview.js')) }}"></script>
    <script src="{{ asset('js/form-uuid-v7-sync.js') }}?v={{ filemtime(public_path('js/form-uuid-v7-sync.js')) }}"></script>
@endsection
