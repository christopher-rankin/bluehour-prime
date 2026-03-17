@extends('layouts.app')

@section('title', 'Edit Theme')

@section('header_actions')
    <div class="inline-form">
        <button type="submit" form="theme-editor-form" data-theme-save-button disabled>Save</button>
    </div>
    <form method="get" action="{{ route('admin.themes') }}" class="inline-form">
        <button type="submit" data-theme-cancel-button>Cancel</button>
    </form>
@endsection

@section('content')
<section class="form-shell">
    <div class="section-head">
        <h1>Edit Theme: {{ $theme->label }}</h1>
    </div>

    <form method="post" action="{{ route('admin.themes.update', $theme) }}" class="stack-form" id="theme-editor-form" data-theme-editor-form>
        @csrf
        @method('PUT')

        <div class="theme-editor-preview panel" style="--theme-preview-page-bg: {{ old('tokens.page-bg', $theme->tokens['page-bg'] ?? '#111111') }}; --theme-preview-header-bg: {{ old('tokens.header-bg', $theme->tokens['header-bg'] ?? ($theme->tokens['page-bg'] ?? '#111111')) }}; --theme-preview-card: {{ old('tokens.card', $theme->tokens['card'] ?? '#222222') }}; --theme-preview-border: {{ old('tokens.border', $theme->tokens['border'] ?? '#444444') }}; --theme-preview-link: {{ old('tokens.link', $theme->tokens['link'] ?? '#88aaff') }}; --theme-preview-ink: {{ old('tokens.ink', $theme->tokens['ink'] ?? '#f3f3f3') }}; --theme-preview-radius: {{ old('tokens.box-radius', $theme->tokens['box-radius'] ?? '10px') }};">
            <div class="theme-editor-preview-header"></div>
            <div class="theme-editor-preview-card">
                <span class="theme-editor-preview-title">{{ old('label', $theme->label) }}</span>
                <span class="theme-editor-preview-link">Sample link</span>
            </div>
        </div>

        <label>Theme Key
            <input type="text" value="{{ $theme->key }}" readonly>
        </label>

        <div class="theme-editor-grid">
            <label>Theme Name
                <input type="text" name="label" value="{{ old('label', $theme->label) }}" required>
            </label>

            <label>Sort Order
                <input type="number" name="sort_order" min="0" max="9999" value="{{ old('sort_order', $theme->sort_order) }}" required>
            </label>
        </div>

        <div class="theme-editor-grid">
            <label>Background Texture
                <select name="background_texture">
                    <option value="">None</option>
                    @foreach ($backgroundTextures as $textureKey => $texture)
                        <option value="{{ $textureKey }}" @selected(old('background_texture', $theme->background_texture) === $textureKey)>
                            {{ $texture['label'] ?? \Illuminate\Support\Str::headline($textureKey) }}
                        </option>
                    @endforeach
                </select>
            </label>

            <label>Background Asset
                <select name="theme_background_asset_uuid_v7">
                    <option value="">None</option>
                    @foreach ($backgroundAssets as $asset)
                        <option value="{{ $asset->uuid_v7_text }}" @selected(old('theme_background_asset_uuid_v7', $theme->backgroundAsset?->uuid_v7_text) === $asset->uuid_v7_text)>
                            {{ $asset->label }} ({{ $asset->asset_key }})
                        </option>
                    @endforeach
                </select>
            </label>
        </div>

        <fieldset class="theme-token-fieldset">
            <legend>Upload Background Asset</legend>
            <div class="theme-editor-grid">
                <label>Asset Label
                    <input type="text" name="asset_label" form="theme-background-upload-form" value="{{ old('asset_label') }}" placeholder="Qo'noS skyline">
                </label>

                <label>Asset Key
                    <input type="text" name="asset_key" form="theme-background-upload-form" value="{{ old('asset_key') }}" placeholder="Optional stable key">
                </label>
            </div>

            <div class="theme-editor-grid">
                <label>Background Image
                    <input type="file" name="background_upload" form="theme-background-upload-form" accept="image/*" required>
                </label>

                <label class="theme-editor-checkbox theme-editor-checkbox-inline">
                    <input type="hidden" name="assign_uploaded_asset" form="theme-background-upload-form" value="0">
                    <input type="checkbox" name="assign_uploaded_asset" form="theme-background-upload-form" value="1" checked>
                    Assign uploaded asset to this theme
                </label>
            </div>

            <button type="submit" form="theme-background-upload-form">Upload Background Image</button>
        </fieldset>

        <label class="theme-editor-checkbox">
            <input type="hidden" name="is_active" value="0">
            <input type="checkbox" name="is_active" value="1" @checked(old('is_active', $theme->is_active))>
            Active
        </label>

        <fieldset class="theme-token-fieldset">
            <legend>Theme Tokens</legend>
            <div class="theme-token-grid">
                @foreach ($tokenKeys as $tokenKey)
                    <label>
                        <span>{{ $tokenKey }}</span>
                        <input type="text" name="tokens[{{ $tokenKey }}]" value="{{ old('tokens.'.$tokenKey, $theme->tokens[$tokenKey] ?? '') }}">
                    </label>
                @endforeach
            </div>
        </fieldset>

    </form>

    <form
        id="theme-background-upload-form"
        method="post"
        action="{{ route('admin.themes.background-assets.store', $theme) }}"
        enctype="multipart/form-data"
        style="display: none;"
    >
        @csrf
    </form>
</section>
@endsection

@section('scripts')
    <script src="{{ asset('js/theme-editor-form.js') }}?v={{ filemtime(public_path('js/theme-editor-form.js')) }}"></script>
@endsection
