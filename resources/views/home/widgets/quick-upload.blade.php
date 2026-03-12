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
            <label class="quick-upload-browse" aria-label="Browse for image">
                <span>Browse</span>
                <input
                    class="quick-upload-input"
                    type="file"
                    name="image"
                    accept="image/*"
                    data-quick-upload-input
                >
            </label>
            <span class="quick-upload-filename" data-quick-upload-filename>No image selected</span>
            <button type="submit" data-quick-upload-submit disabled>Upload</button>
        </div>
        <p class="meta quick-upload-status" data-quick-upload-status>
            Uploads are added to your private Quick Upload archive automatically.
        </p>
    </form>

    <div class="quick-upload-thumb-list" data-quick-upload-list>
        @foreach ($quickUploadItems as $item)
            @php
                $gallery = $item['gallery'];
                $image = $item['image'];
            @endphp
            <a
                class="quick-upload-thumb-link"
                href="{{ route('images.show', [$gallery, $image]) }}"
                title="{{ $image->original_filename }}"
            >
                <img
                    class="quick-upload-thumb"
                    src="{{ $item['thumb_url'] }}"
                    alt="{{ $image->original_filename }}"
                >
            </a>
        @endforeach
    </div>

    <p class="meta quick-upload-empty" data-quick-upload-empty @if ($quickUploadItems->isNotEmpty()) hidden @endif>
        No quick uploads yet.
    </p>
</div>
