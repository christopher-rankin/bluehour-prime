@if (! $selectedBackgroundGalleryId)
    <p class="meta">Select an archive to load images you can use for the site background.</p>
@elseif (count($backgroundImageOptions) === 0)
    <p class="meta">This archive does not have any accessible images available for background use yet.</p>
@else
    <div class="account-background-image-grid" data-account-background-image-grid>
        @foreach ($backgroundImageOptions as $backgroundImage)
            <label class="account-background-image-option">
                <input
                    type="radio"
                    name="background_image_id"
                    value="{{ $backgroundImage['id'] }}"
                    data-image-uuid-v7="{{ $backgroundImage['uuid_v7'] }}"
                    data-account-background-image-option
                    @checked($selectedBackgroundImageId === (int) $backgroundImage['id'])
                >
                <span class="account-background-image-frame">
                    <img src="{{ $backgroundImage['thumb_url'] }}" alt="{{ $backgroundImage['filename'] }}">
                </span>
                <span class="account-background-image-label">{{ $backgroundImage['filename'] }}</span>
                <span class="meta">{{ $backgroundImage['gallery_title'] }}</span>
            </label>
        @endforeach
    </div>
@endif
