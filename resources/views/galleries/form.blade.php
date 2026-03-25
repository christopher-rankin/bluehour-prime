@extends('layouts.app')

@section('title', $gallery ? 'Edit Archive' : 'New Archive')

@section('content')
<section class="form-shell">
    <h1>{{ $gallery ? 'Edit Archive Entry' : 'Create Archive Entry' }}</h1>

    <form id="gallery-form" method="post" action="{{ $gallery ? route('galleries.update', $gallery) : route('galleries.store') }}" enctype="multipart/form-data" class="stack-form" data-uuid-v7-sync-form data-gallery-form>
        @csrf
        @if ($gallery)
            @method('PUT')
        @endif

        <label>Title
            <input type="text" name="title" value="{{ old('title', $gallery->title ?? '') }}" required>
        </label>

        <label>Slug
            <input type="text" name="slug" value="{{ old('slug', $gallery->slug ?? '') }}">
        </label>

        <label>Description
            <textarea name="description" rows="4">{{ old('description', $gallery->description ?? '') }}</textarea>
        </label>

        <label>Visibility
            <select name="visibility">
                @php $selectedVisibility = old('visibility', $gallery->visibility ?? 'public'); @endphp
                <option value="public" @selected($selectedVisibility === 'public')>Public</option>
                <option value="restricted" @selected($selectedVisibility === 'restricted')>Private</option>
            </select>
        </label>

        @php
            $selectedParentGalleryUuidV7 = old('parent_gallery_uuid_v7', $selectedParentGalleryUuidV7 ?? '');
        @endphp
        <label>Parent Archive
            <select name="parent_gallery_uuid_v7">
                <option value="">Top level archive</option>
                @foreach ($parentGalleryOptions as $parentGalleryOption)
                    <option
                        value="{{ $parentGalleryOption['uuid_v7'] }}"
                        title="{{ $parentGalleryOption['path'] }}"
                        @selected($selectedParentGalleryUuidV7 === $parentGalleryOption['uuid_v7'])
                    >
                        {{ $parentGalleryOption['label'] }}
                    </option>
                @endforeach
            </select>
            <span class="meta">Choose another one of your archives if this archive should live inside it.</span>
        </label>

        <fieldset>
            <legend>Allowed Users (for private archive entries)</legend>
            <div class="allowed-users-grid">
                @php
                    $oldPermitted = old('permitted_user_ids');
                    $selected = is_array($oldPermitted) ? array_map('intval', $oldPermitted) : $selectedUserIds;
                @endphp
                @foreach ($users as $user)
                    @if (! $gallery || $gallery->owner_user_id !== $user->id)
                        <label class="allowed-user-option">
                            <input
                                type="checkbox"
                                name="permitted_user_ids[]"
                                value="{{ $user->id }}"
                                data-uuid-v7-name="permitted_user_uuid_v7s[]"
                                data-uuid-v7-value="{{ $user->uuid_v7_text }}"
                                @checked(in_array($user->id, $selected, true))
                            >
                            <img class="avatar avatar-sm allowed-user-avatar" src="{{ $user->avatarUrl(48) }}" alt="{{ $user->display_name }} avatar">
                            <span class="allowed-user-detail">
                                <span class="allowed-user-name">{{ $user->display_name }}</span>
                                <span class="allowed-user-email">({{ $user->email }})</span>
                            </span>
                        </label>
                    @endif
                @endforeach
            </div>
        </fieldset>

        @php
            $hasCurrentPreview = (bool) ($gallery && $gallery->hasPreviewImage());
            $defaultPreviewMode = $hasCurrentPreview ? 'keep' : (old('preview_image_id') ? 'library' : 'none');
            $previewMode = old('preview_mode', $defaultPreviewMode);
            if (! $hasCurrentPreview && $previewMode === 'keep') {
                $previewMode = 'none';
            }
            $selectedPreviewImageId = (int) old('preview_image_id', '');
        @endphp

        <fieldset>
            <legend>Archive Preview Image</legend>
            <div class="stack-form">
                @if ($hasCurrentPreview)
                    <div class="gallery-preview-current">
                        <img src="{{ route('galleries.preview', $gallery) }}" alt="{{ $gallery->title }} current preview">
                        <p class="meta">Current preview image</p>
                    </div>
                @endif

                @if ($hasCurrentPreview)
                    <label class="option-row">
                        <input type="radio" name="preview_mode" value="keep" @checked($previewMode === 'keep')>
                        Keep current preview
                    </label>
                @endif

                <label class="option-row">
                    <input type="radio" name="preview_mode" value="none" @checked($previewMode === 'none')>
                    No preview image
                </label>

                <label class="option-row">
                    <input type="radio" name="preview_mode" value="library" @checked($previewMode === 'library')>
                    Choose from uploaded photos
                </label>
                @if ($gallery)
                    <div class="gallery-preview-image-picker">
                        <p class="meta">Uploaded image selection</p>
                        @if ($previewImages->isEmpty())
                            <p class="meta">No images in this gallery yet.</p>
                        @else
                            <div class="preview-image-grid">
                                @foreach ($previewImages as $previewImage)
                                    @php
                                        $themeService = app(\App\Services\ThemeService::class);
                                        $thumbVariant = $previewImage->variant('thumb');
                                        $thumbUrl = $thumbVariant
                                            ? route('images.variant', [$gallery, $previewImage, 'thumb'])
                                            : $themeService->themeImageUrlFor(auth()->user()?->preferredTheme(), \App\Models\ThemeImage::VARIANT_ICON_128);
                                    @endphp
                                    <label class="preview-image-card">
                                        <input
                                            type="radio"
                                            name="preview_image_id"
                                            value="{{ $previewImage->id }}"
                                            data-uuid-v7-name="preview_image_uuid_v7"
                                            data-uuid-v7-value="{{ $previewImage->uuid_v7_text }}"
                                            @checked($selectedPreviewImageId === (int) $previewImage->id)
                                        >
                                        <img
                                            class="preview-image-thumb"
                                            src="{{ $thumbUrl }}"
                                            alt="{{ $previewImage->original_filename }} thumbnail"
                                            loading="lazy"
                                        >
                                        <span class="preview-image-title" title="{{ $previewImage->original_filename }}">
                                            {{ $previewImage->original_filename }}
                                        </span>
                                    </label>
                                @endforeach
                            </div>
                        @endif
                    </div>
                @else
                    <label>
                        Uploaded image selection
                        <select name="preview_image_id" data-uuid-v7-name="preview_image_uuid_v7">
                            <option value="">Select an image</option>
                            @foreach ($previewImages as $previewImage)
                                <option
                                    value="{{ $previewImage->id }}"
                                    data-uuid-v7="{{ $previewImage->uuid_v7_text }}"
                                    @selected($selectedPreviewImageId === (int) $previewImage->id)
                                >
                                    {{ $previewImage->original_filename }}
                                    @if ($previewImage->owner)
                                        — {{ $previewImage->owner->display_name }}
                                    @endif
                                </option>
                            @endforeach
                        </select>
                    </label>
                @endif

                <label class="option-row">
                    <input type="radio" name="preview_mode" value="upload" @checked($previewMode === 'upload')>
                    Upload a new preview image
                </label>
                <label>
                    Upload preview
                    <input type="file" name="preview_upload" accept="image/*">
                </label>
            </div>
        </fieldset>

    </form>
</section>
@endsection

@section('scripts')
    <script src="{{ asset('js/form-uuid-v7-sync.js') }}?v={{ filemtime(public_path('js/form-uuid-v7-sync.js')) }}"></script>
    <script src="{{ asset('js/gallery-form.js') }}?v={{ filemtime(public_path('js/gallery-form.js')) }}"></script>
@endsection

@section('header_actions')
    <button
        type="submit"
        form="gallery-form"
        data-gallery-save-button
        @if (! $gallery) disabled @endif
    >{{ $gallery ? 'Save Changes' : 'Save' }}</button>
    @if (! $gallery)
        <button type="button" form="gallery-form" data-gallery-cancel-button disabled>Cancel</button>
    @endif
@endsection
