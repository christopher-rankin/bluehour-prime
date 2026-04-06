@extends('layouts.app')

@section('title', 'Account Settings')

@section('content')
@php
    $selectedAvatarSource = old('avatar_source', $user->avatar_source ?: 'none');
    $selectedGravatarUrl = old('gravatar_url', $user->gravatar_url ?: ($gravatarCandidates[0]['url'] ?? ''));
@endphp
<section class="form-shell account-settings-shell">
    <h1>Account Settings</h1>

    <form
        id="account-settings-form"
        method="post"
        action="{{ route('account.update') }}"
        enctype="multipart/form-data"
        class="stack-form"
        data-account-settings-form
    >
        @csrf
        @method('PUT')

        <div class="account-settings-columns">
            <div class="account-settings-column">
                <section class="panel account-settings-profile-panel">
                    <label>Title
                        <select name="title">
                            <option value="">None</option>
                            @foreach ($titleOptions as $titleOption)
                                <option value="{{ $titleOption }}" @selected($selectedTitle === $titleOption)>{{ $titleOption }}</option>
                            @endforeach
                        </select>
                    </label>

                    <label>First Name
                        <input type="text" name="first_name" value="{{ $firstName }}" required>
                    </label>

                    <label>Last Name
                        <input type="text" name="last_name" value="{{ $lastName }}" required>
                    </label>

                    <label>Current Email
                        <input type="email" value="{{ $currentEmail }}" disabled>
                    </label>

                    <label>Email Address
                        <input type="email" name="email" value="{{ old('email', $currentEmail) }}" required>
                    </label>

                    <label>Automatic Logout After Inactivity (Minutes)
                        <input
                            type="number"
                            name="inactivity_timeout_minutes"
                            min="1"
                            max="1440"
                            step="1"
                            value="{{ $selectedInactivityTimeoutMinutes }}"
                            required
                        >
                    </label>
                    <p class="meta">Choose how many minutes the site can sit idle before your account is signed out automatically.</p>
                </section>

                <section class="panel">
                    <h2>Avatar</h2>
                    <div class="avatar-row">
                        <img class="avatar avatar-lg" src="{{ $user->avatarUrl(180) }}" alt="{{ $user->display_name }} avatar">
                        <p class="meta">Current account image</p>
                    </div>

                    <label class="option-row">
                        <input type="radio" name="avatar_source" value="none" @checked($selectedAvatarSource === 'none')>
                        Use automatic default avatar
                    </label>

                    <label class="option-row">
                        <input type="radio" name="avatar_source" value="upload" @checked($selectedAvatarSource === 'upload')>
                        Upload a custom avatar
                    </label>
                    <input type="file" name="avatar_upload" accept="image/*">

                    <label class="option-row">
                        <input type="radio" name="avatar_source" value="gravatar" @checked($selectedAvatarSource === 'gravatar')>
                        Select from Gravatar images
                    </label>
                    <label>Gravatar Email
                        <input type="email" name="gravatar_email" value="{{ old('gravatar_email', $gravatarEmail) }}">
                    </label>

                    @if (count($gravatarCandidates) === 0)
                        <p class="meta">No profile photos were returned from Gravatar for that email.</p>
                    @else
                        <div class="gravatar-grid">
                            @foreach ($gravatarCandidates as $candidate)
                                <label class="gravatar-option">
                                    <input type="radio" name="gravatar_url" value="{{ $candidate['url'] }}" @checked($selectedGravatarUrl === $candidate['url'])>
                                    <img class="avatar" src="{{ $candidate['url'] }}" alt="{{ $candidate['label'] }}">
                                    <span>{{ $candidate['label'] }}</span>
                                </label>
                            @endforeach
                        </div>
                    @endif
                </section>
            </div>

            <div class="account-settings-column">
                <section class="panel account-settings-theme-panel">
                    <label>Theme Preference
                    <select
                        name="theme_preference"
                        data-theme-preference-select
                        data-theme-update-url="{{ route('account.theme') }}"
                        data-current-theme="{{ $selectedThemePreference }}"
                        data-current-theme-key="{{ $user->preferredTheme() }}"
                    >
                        @foreach ($themeOptions as $themeIdentifier => $theme)
                            <option value="{{ $themeIdentifier }}" @selected($selectedThemePreference === $themeIdentifier)>
                                {{ $theme['label'] ?? \Illuminate\Support\Str::headline($theme['key'] ?? $themeIdentifier) }}
                            </option>
                        @endforeach
                    </select>
                    <span class="meta account-theme-status" data-account-theme-status aria-live="polite"></span>
                    </label>
                </section>

                <section class="panel">
                    <h2>Background</h2>
                    <p class="meta">Choose a built-in texture, or pick an archive and then an image from it for the site background.</p>
                    @if ($themeBackgroundTexture)
                        <p class="meta">This theme includes a default texture when no personal background is selected.</p>
                    @endif

                    <label class="option-row">
                        <input type="radio" name="background_source" value="none" @checked($selectedBackgroundSource === 'none')>
                        Use theme background only
                    </label>

                    <label class="option-row">
                        <input type="radio" name="background_source" value="texture" @checked($selectedBackgroundSource === 'texture')>
                        Use a background texture
                    </label>
                    <div class="account-background-texture-grid">
                        @foreach ($backgroundTextureOptions as $textureSlug => $texture)
                            <label class="account-background-texture-option">
                                <input
                                    type="radio"
                                    name="background_texture_slug"
                                    value="{{ $textureSlug }}"
                                    data-account-background-texture-option
                                    data-background-update-url="{{ route('account.background.preference') }}"
                                    @checked($selectedBackgroundTexture === $textureSlug)
                                >
                                <span class="texture-swatch account-background-texture-swatch" data-texture="{{ $textureSlug }}"></span>
                                <span class="account-background-texture-label">{{ $texture['label'] }}</span>
                            </label>
                        @endforeach
                    </div>

                    <label class="option-row">
                        <input type="radio" name="background_source" value="image" @checked($selectedBackgroundSource === 'image')>
                        Use one of my accessible images
                    </label>
                    <label>Archive
                        <select
                            name="background_gallery_id"
                            data-account-background-gallery-select
                            data-background-gallery-images-url="{{ route('account.background.gallery-images') }}"
                        >
                            <option value="">Select an archive</option>
                            @foreach ($backgroundGalleryOptions as $galleryOption)
                                <option
                                    value="{{ $galleryOption['id'] }}"
                                    data-gallery-uuid-v7="{{ $galleryOption['uuid_v7'] }}"
                                    @selected($selectedBackgroundGalleryId === (int) $galleryOption['id'])
                                >
                                    {{ $galleryOption['title'] }}
                                </option>
                            @endforeach
                        </select>
                    </label>

                    <input
                        type="hidden"
                        name="background_gallery_uuid_v7"
                        value=""
                        data-account-background-gallery-uuid-input
                    >

                    <input
                        type="hidden"
                        name="background_image_uuid_v7"
                        value=""
                        data-account-background-image-uuid-input
                    >

                    <div data-account-background-image-browser>
                        @include('account.partials.background-image-options', [
                            'backgroundImageOptions' => $backgroundImageOptions,
                            'selectedBackgroundGalleryId' => $selectedBackgroundGalleryId,
                            'selectedBackgroundImageId' => $selectedBackgroundImageId,
                        ])
                    </div>

                    @if ($currentBackgroundImageUrl)
                        <div class="account-background-preview">
                            <img src="{{ $currentBackgroundImageUrl }}" alt="Current background image preview">
                            <p class="meta">Current background image</p>
                        </div>
                    @endif

                    <span class="meta account-theme-status" data-account-background-status aria-live="polite"></span>
                </section>
            </div>
        </div>
    </form>
</section>
@endsection

@section('header_actions')
    <button
        type="submit"
        form="account-settings-form"
        data-account-save-button
        disabled
    >Apply</button>
@endsection

@section('scripts')
    <script src="{{ asset('js/account-settings.js') }}?v={{ config('app.asset_version') }}"></script>
@endsection
