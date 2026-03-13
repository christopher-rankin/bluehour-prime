@extends('layouts.app')

@section('title', 'Account Settings')

@section('content')
@php
    $selectedAvatarSource = old('avatar_source', $user->avatar_source ?: 'none');
    $selectedGravatarUrl = old('gravatar_url', $user->gravatar_url ?: ($gravatarCandidates[0]['url'] ?? ''));
    $selectedBackgroundSource = old(
        'background_source',
        $user->hasUploadedBackgroundImage() ? 'image' : ($user->preferredBackgroundTexture() ? 'texture' : 'none')
    );
    $selectedBackgroundTexture = old('background_texture_slug', $user->preferredBackgroundTexture() ?? '');
    $currentBackgroundImageUrl = $user->hasUploadedBackgroundImage()
        ? route('account.background-image', ['v' => $user->updated_at?->timestamp ?? 0])
        : null;
@endphp
<section class="form-shell">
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

        <label>Theme Preference
            <select
                name="theme_preference"
                data-theme-preference-select
                data-theme-update-url="{{ route('account.theme') }}"
                data-current-theme="{{ $user->preferredTheme() }}"
            >
                @foreach ($themeOptions as $themeKey => $theme)
                    <option value="{{ $themeKey }}" @selected(old('theme_preference', $user->preferredTheme()) === $themeKey)>
                        {{ $theme['label'] ?? \Illuminate\Support\Str::headline($themeKey) }}
                    </option>
                @endforeach
            </select>
            <span class="meta account-theme-status" data-account-theme-status aria-live="polite"></span>
        </label>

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

        <section class="panel">
            <h2>Background</h2>
            <p class="meta">Choose a custom background image, one of the built-in textures, or reset back to the theme background.</p>

            <label class="option-row">
                <input type="radio" name="background_source" value="none" @checked($selectedBackgroundSource === 'none')>
                Use theme background only
            </label>

            <label class="option-row">
                <input type="radio" name="background_source" value="image" @checked($selectedBackgroundSource === 'image')>
                Use a custom background image
            </label>
            <input type="file" name="background_image_upload" accept="image/*">

            @if ($currentBackgroundImageUrl)
                <div class="account-background-preview">
                    <img src="{{ $currentBackgroundImageUrl }}" alt="Current background image preview">
                    <p class="meta">Current uploaded background image</p>
                </div>
            @endif

            <label class="option-row">
                <input type="radio" name="background_source" value="texture" @checked($selectedBackgroundSource === 'texture')>
                Use a background texture
            </label>
            <label>Background Texture
                <select name="background_texture_slug">
                    <option value="">Select a texture</option>
                    @foreach ($backgroundTextureOptions as $textureSlug => $texture)
                        <option value="{{ $textureSlug }}" @selected($selectedBackgroundTexture === $textureSlug)>
                            {{ $texture['label'] }}
                        </option>
                    @endforeach
                </select>
            </label>

            <div class="account-background-texture-list">
                @foreach ($backgroundTextureOptions as $textureSlug => $texture)
                    <p class="meta">
                        <strong>{{ $texture['label'] }}:</strong> {{ $texture['description'] }}
                    </p>
                @endforeach
            </div>
        </section>
    </form>
</section>
@endsection

@section('footer_actions')
    <button
        type="submit"
        form="account-settings-form"
        data-account-save-button
        disabled
    >Apply</button>
@endsection

@section('scripts')
    <script src="{{ asset('js/account-settings.js') }}?v={{ filemtime(public_path('js/account-settings.js')) }}"></script>
@endsection
