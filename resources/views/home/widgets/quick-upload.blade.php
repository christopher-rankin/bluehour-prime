@php
    $quickUploadDraftCount = $quickUploadDrafts->count();
    $quickUploadIsFull = $quickUploadDraftCount >= 10;
    $quickUploadStatus = $quickUploadIsFull
        ? '10 staged uploads ready to apply. Apply or Cancel before uploading more.'
        : ($quickUploadDraftCount > 0
            ? $quickUploadDraftCount.' staged upload'.($quickUploadDraftCount === 1 ? '' : 's').' ready to apply.'
            : 'No staged quick uploads yet. Select a file to begin.');
@endphp

<div class="quick-upload-widget">
    <form
        method="post"
        action="{{ route('upload.quick') }}"
        enctype="multipart/form-data"
        class="quick-upload-form"
        data-quick-upload-form
    >
        @csrf
        <div class="quick-upload-form-row">
            <button type="button" data-quick-upload-browse @disabled($quickUploadIsFull)>Browse</button>
            <div class="quick-upload-feedback" data-quick-upload-feedback>
                <span class="meta quick-upload-status" data-quick-upload-status hidden>{{ $quickUploadStatus }}</span>
                <select data-quick-upload-gallery aria-label="Quick upload destination archive">
                    <option value="">Quick Upload archive</option>
                    @foreach (($manageableGalleries ?? []) as $gallery)
                        <option value="{{ $gallery['id'] }}" data-gallery-uuid-v7="{{ $gallery['uuid_v7'] }}">{{ $gallery['title'] }}</option>
                    @endforeach
                </select>
            </div>
            <span class="meta quick-upload-destination-name" data-quick-upload-destination-name>[Quick Upload archive]</span>
            <span class="meta quick-upload-capacity" data-quick-upload-capacity>{{ $quickUploadDraftCount }} / 10</span>
            <input
                class="quick-upload-input"
                type="file"
                name="image"
                accept="image/*"
                data-quick-upload-input
            >
        </div>
    </form>

    <div class="quick-upload-commit-row">
        <div class="quick-upload-thumb-list" data-quick-upload-list>
            @foreach ($quickUploadDrafts as $item)
                <span class="quick-upload-thumb-link" data-quick-upload-item data-draft-id="{{ $item['id'] }}" title="{{ $item['filename'] }}">
                    <button
                        type="button"
                        class="quick-upload-thumb-discard"
                        data-quick-upload-remove
                        data-remove-url="{{ $item['remove_url'] }}"
                        data-draft-id="{{ $item['id'] }}"
                        aria-label="Discard {{ $item['filename'] }}"
                        title="Discard {{ $item['filename'] }}"
                    >
                        &times;
                    </button>
                    <img
                        class="quick-upload-thumb"
                        src="{{ $item['thumb_url'] }}"
                        alt="{{ $item['filename'] }}"
                    >
                </span>
            @endforeach
        </div>

        <div class="quick-upload-actions" data-quick-upload-actions>
            <button type="button" data-quick-upload-apply @disabled($quickUploadDrafts->isEmpty())>Apply</button>
            <button type="button" data-quick-upload-cancel @disabled($quickUploadDrafts->isEmpty())>Cancel</button>
        </div>
    </div>
</div>
