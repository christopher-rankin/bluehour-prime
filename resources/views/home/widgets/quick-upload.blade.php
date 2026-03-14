@php
    $quickUploadDraftCount = $quickUploadDrafts->count();
    $quickUploadIsFull = $quickUploadDraftCount >= 10;
    $quickUploadRemainingCount = max(0, 10 - $quickUploadDraftCount);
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
            <span class="meta quick-upload-status" data-quick-upload-status>{{ $quickUploadStatus }}</span>
            <span class="meta quick-upload-capacity" data-quick-upload-capacity>{{ $quickUploadRemainingCount }} remaining</span>
            <input
                class="quick-upload-input"
                type="file"
                name="image"
                accept="image/*"
                data-quick-upload-input
            >
        </div>

        <label class="quick-upload-target-field">
            <span class="meta">Destination</span>
            <select data-quick-upload-gallery>
                <option value="">Quick Upload archive</option>
                @foreach (($manageableGalleries ?? []) as $gallery)
                    <option value="{{ $gallery['id'] }}">{{ $gallery['title'] }}</option>
                @endforeach
            </select>
        </label>
    </form>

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
