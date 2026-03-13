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
            <button type="button" data-quick-upload-browse>Browse</button>
            <span class="quick-upload-filename" data-quick-upload-filename>No image selected</span>
            <input
                class="quick-upload-input"
                type="file"
                name="image"
                accept="image/*"
                data-quick-upload-input
            >
        </div>
        <p class="meta quick-upload-status" data-quick-upload-status>
            Selected files upload immediately as pending changes. Nothing is saved until you click Save Uploads.
        </p>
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
                    x
                </button>
                <img
                    class="quick-upload-thumb"
                    src="{{ $item['thumb_url'] }}"
                    alt="{{ $item['filename'] }}"
                >
            </span>
        @endforeach
    </div>

    <div class="quick-upload-actions" data-quick-upload-actions @if ($quickUploadDrafts->isEmpty()) hidden @endif>
        <button type="button" data-quick-upload-apply>Save Uploads</button>
        <button type="button" class="dashboard-reset-btn" data-quick-upload-cancel>Cancel</button>
    </div>

    <p class="meta quick-upload-empty" data-quick-upload-empty @if ($quickUploadDrafts->isNotEmpty()) hidden @endif>
        No staged quick uploads yet.
    </p>
</div>
