@extends('layouts.app')

@section('title', 'Modifying '.$theme->label)

@section('header_actions')
    <div class="inline-form">
        <button type="button" data-theme-reset-button disabled>Reset</button>
    </div>
    <div class="inline-form">
        <button type="submit" form="theme-editor-form" data-theme-save-button disabled>Save</button>
    </div>
    <form method="get" action="{{ route('admin.themes') }}" class="inline-form">
        <button type="submit" data-theme-cancel-button>Cancel</button>
    </form>
@endsection

@section('content')
@php
    $previewTokens = [
        'accent' => 'Used for primary buttons and highlighted actions.',
        'bg' => 'The deep site backdrop behind the main page surfaces.',
        'bg-glow' => 'The ambient glow tone used in textured and atmospheric surfaces.',
        'border' => 'The edge color for panels, cards, widgets, and separators.',
        'button-ink' => 'The text color used on accent-colored buttons.',
        'card' => 'The main panel and widget body background color.',
        'header-bg' => 'The background color for the page header region.',
        'header-line-bottom' => 'The deepest tone in the 3D divider lines under the header.',
        'header-line-mid' => 'The midtone in the 3D divider lines under the header.',
        'header-line-top' => 'The highlight tone in the 3D divider lines under the header.',
        'ink' => 'The primary text color for navigation and body copy.',
        'link' => 'The standard link color.',
        'link-visited' => 'The visited or alternate link accent color.',
        'muted' => 'The subdued text color for labels, metadata, and helper copy.',
        'overlay-ink' => 'The text color used on image or overlay banners.',
        'page-bg' => 'The main page content background color.',
    ];

    $allTokenKeys = $tokenKeys;
    $advancedTokenKeys = array_values(array_diff($allTokenKeys, array_keys($previewTokens)));

    $toHex = static function (?string $value, string $fallback = '#888888'): string {
        if (! is_string($value) || trim($value) === '') {
            return $fallback;
        }

        $normalized = strtolower(trim($value));
        if (preg_match('/^#([0-9a-f]{6})$/', $normalized)) {
            return $normalized;
        }

        if (preg_match('/^rgb\(\s*([0-9]{1,3})\s*[,\s]\s*([0-9]{1,3})\s*[,\s]\s*([0-9]{1,3})\s*\)$/', $normalized, $matches)) {
            return sprintf('#%02x%02x%02x', (int) $matches[1], (int) $matches[2], (int) $matches[3]);
        }

        return $fallback;
    };

    $themeName = old('label', $theme->label);
    $previewLogoUrl = asset('images/bluehour_atlas_icon/bluehour_atlas_256.png');
@endphp
<section class="form-shell account-settings-shell theme-editor-shell">
    <div class="section-head">
        <h1>Modifying {{ $theme->label }}</h1>
    </div>

    <form method="post" action="{{ route('admin.themes.update', $theme) }}" class="stack-form" id="theme-editor-form" data-theme-editor-form>
        @csrf
        @method('PUT')

        <div class="account-settings-columns theme-editor-columns">
            <div class="account-settings-column theme-editor-column">
                <section
                    class="panel theme-editor-preview-panel"
                    data-theme-live-preview
                    style="
                        --theme-preview-accent: {{ old('tokens.accent', $theme->tokens['accent'] ?? '#d6b18c') }};
                        --theme-preview-bg: {{ old('tokens.bg', $theme->tokens['bg'] ?? '#0f1018') }};
                        --theme-preview-bg-glow: {{ old('tokens.bg-glow', $theme->tokens['bg-glow'] ?? '#293348') }};
                        --theme-preview-border: {{ old('tokens.border', $theme->tokens['border'] ?? '#444444') }};
                        --theme-preview-button-ink: {{ old('tokens.button-ink', $theme->tokens['button-ink'] ?? '#101010') }};
                        --theme-preview-card: {{ old('tokens.card', $theme->tokens['card'] ?? '#222222') }};
                        --theme-preview-header-bg: {{ old('tokens.header-bg', $theme->tokens['header-bg'] ?? ($theme->tokens['page-bg'] ?? '#111111')) }};
                        --theme-preview-header-line-top: {{ old('tokens.header-line-top', $theme->tokens['header-line-top'] ?? '#e1e1e1') }};
                        --theme-preview-header-line-mid: {{ old('tokens.header-line-mid', $theme->tokens['header-line-mid'] ?? '#777777') }};
                        --theme-preview-header-line-bottom: {{ old('tokens.header-line-bottom', $theme->tokens['header-line-bottom'] ?? '#222222') }};
                        --theme-preview-ink: {{ old('tokens.ink', $theme->tokens['ink'] ?? '#f3f3f3') }};
                        --theme-preview-link: {{ old('tokens.link', $theme->tokens['link'] ?? '#88aaff') }};
                        --theme-preview-link-visited: {{ old('tokens.link-visited', $theme->tokens['link-visited'] ?? '#c7a7f0') }};
                        --theme-preview-muted: {{ old('tokens.muted', $theme->tokens['muted'] ?? '#b9bdd0') }};
                        --theme-preview-overlay-ink: {{ old('tokens.overlay-ink', $theme->tokens['overlay-ink'] ?? '#f3f0ff') }};
                        --theme-preview-page-bg: {{ old('tokens.page-bg', $theme->tokens['page-bg'] ?? '#111111') }};
                        --theme-preview-radius: {{ old('tokens.box-radius', $theme->tokens['box-radius'] ?? '10px') }};
                    "
                    >
                    <h2 class="theme-editor-preview-heading">Preview</h2>
                    <div class="theme-editor-live-preview">
                        <img class="theme-editor-live-preview-logo" src="{{ $previewLogoUrl }}" alt="">
                        <div class="theme-editor-live-preview-header">
                            <div class="theme-editor-live-preview-stripe">
                                <div class="theme-editor-live-preview-line-row theme-editor-live-preview-line-row--menu">
                                    <span class="theme-editor-live-preview-menu-line" style="--line-width: 31%; --line-height: 6px;"></span>
                                    <span class="theme-editor-live-preview-menu-line" style="--line-width: 12%; --line-height: 4px;"></span>
                                    <span class="theme-editor-live-preview-menu-line theme-editor-live-preview-menu-line--visited" style="--line-width: 19%; --line-height: 5px;"></span>
                                </div>
                                <div class="theme-editor-live-preview-line-row theme-editor-live-preview-line-row--menu theme-editor-live-preview-line-row--menu-secondary">
                                    <span class="theme-editor-live-preview-menu-line" style="--line-width: 14%; --line-height: 4px;"></span>
                                    <span class="theme-editor-live-preview-menu-line" style="--line-width: 17%; --line-height: 5px;"></span>
                                </div>
                            </div>
                            <div class="theme-editor-live-preview-divider">
                                <span class="theme-editor-live-preview-divider-line theme-editor-live-preview-divider-line--top"></span>
                                <span class="theme-editor-live-preview-divider-line theme-editor-live-preview-divider-line--mid"></span>
                                <span class="theme-editor-live-preview-divider-line theme-editor-live-preview-divider-line--bottom"></span>
                            </div>
                        </div>
                        <div class="theme-editor-live-preview-content">
                            <article class="theme-editor-live-preview-widget">
                                <div class="theme-editor-live-preview-widget-header">
                                    <span class="theme-editor-live-preview-widget-title" data-theme-preview-name>{{ $themeName }}</span>
                                    <span class="theme-editor-live-preview-widget-badge"></span>
                                </div>
                                <div class="theme-editor-live-preview-widget-body">
                                    <div class="theme-editor-live-preview-line-row">
                                        <span class="theme-editor-live-preview-text theme-editor-live-preview-text--ink" style="--line-width: 74%; --line-height: 6px;"></span>
                                    </div>
                                    <div class="theme-editor-live-preview-line-row">
                                        <span class="theme-editor-live-preview-text theme-editor-live-preview-text--muted" style="--line-width: 42%; --line-height: 4px;"></span>
                                        <span class="theme-editor-live-preview-text theme-editor-live-preview-text--muted" style="--line-width: 18%; --line-height: 3px;"></span>
                                    </div>
                                    <div class="theme-editor-live-preview-line-row">
                                        <span class="theme-editor-live-preview-text theme-editor-live-preview-text--link" style="--line-width: 32%; --line-height: 4px;"></span>
                                        <span class="theme-editor-live-preview-text theme-editor-live-preview-text--visited" style="--line-width: 24%; --line-height: 5px;"></span>
                                    </div>
                                    <div class="theme-editor-live-preview-photo-row">
                                        <span class="theme-editor-live-preview-photo-frame"></span>
                                        <span class="theme-editor-live-preview-photo-frame"></span>
                                    </div>
                                    <span class="theme-editor-live-preview-button">
                                        <span class="theme-editor-live-preview-button-text"></span>
                                    </span>
                                </div>
                            </article>
                            <article class="theme-editor-live-preview-widget theme-editor-live-preview-widget--media">
                                <div class="theme-editor-live-preview-media"></div>
                                <div class="theme-editor-live-preview-overlay">
                                    <span class="theme-editor-live-preview-overlay-line"></span>
                                </div>
                            </article>
                            <article class="theme-editor-live-preview-widget theme-editor-live-preview-widget--secondary">
                                <div class="theme-editor-live-preview-widget-header"></div>
                                <div class="theme-editor-live-preview-widget-body">
                                    <div class="theme-editor-live-preview-line-row">
                                        <span class="theme-editor-live-preview-text theme-editor-live-preview-text--link" style="--line-width: 68%; --line-height: 6px;"></span>
                                    </div>
                                    <div class="theme-editor-live-preview-line-row">
                                        <span class="theme-editor-live-preview-text theme-editor-live-preview-text--visited" style="--line-width: 29%; --line-height: 4px;"></span>
                                        <span class="theme-editor-live-preview-text theme-editor-live-preview-text--ink" style="--line-width: 35%; --line-height: 5px;"></span>
                                    </div>
                                    <div class="theme-editor-live-preview-line-row">
                                        <span class="theme-editor-live-preview-text theme-editor-live-preview-text--muted theme-editor-live-preview-text--short" style="--line-width: 40%; --line-height: 3px;"></span>
                                        <span class="theme-editor-live-preview-text theme-editor-live-preview-text--muted" style="--line-width: 16%; --line-height: 4px;"></span>
                                    </div>
                                </div>
                            </article>
                        </div>
                        <div class="theme-editor-live-preview-footer">
                            <div class="theme-editor-live-preview-line-row theme-editor-live-preview-line-row--footer">
                                <span class="theme-editor-live-preview-footer-line" style="--line-width: 22%; --line-height: 3px;"></span>
                                <span class="theme-editor-live-preview-footer-line" style="--line-width: 11%; --line-height: 2px;"></span>
                            </div>
                        </div>
                    </div>
                </section>

                <section class="panel">
                    <h2>Theme Colors</h2>
                    <p class="meta">These controls drive the live preview above as you edit them.</p>
                    <div class="theme-color-grid">
                        @foreach ($previewTokens as $tokenKey => $description)
                            @php
                                $currentValue = old('tokens.'.$tokenKey, $theme->tokens[$tokenKey] ?? '');
                                $pickerValue = $toHex($currentValue, '#888888');
                                $pickerId = 'theme-color-picker-'.\Illuminate\Support\Str::slug($tokenKey);
                                $pickerRed = hexdec(substr($pickerValue, 1, 2));
                                $pickerGreen = hexdec(substr($pickerValue, 3, 2));
                                $pickerBlue = hexdec(substr($pickerValue, 5, 2));
                            @endphp
                            <div class="theme-color-field">
                                <span class="theme-color-label" title="{{ $description }}">{{ $tokenKey }}</span>
                                <div class="theme-color-inputs">
                                    <div class="theme-color-picker-shell" data-theme-color-picker-shell>
                                        <button
                                            type="button"
                                            class="theme-color-swatch"
                                            data-theme-token-swatch
                                            data-token-key="{{ $tokenKey }}"
                                            aria-label="Toggle {{ $tokenKey }} color picker"
                                            aria-haspopup="dialog"
                                            aria-expanded="false"
                                            aria-controls="{{ $pickerId }}"
                                            style="--theme-color-swatch: {{ $pickerValue }};"
                                        ></button>
                                        <div
                                            class="theme-color-popover"
                                            id="{{ $pickerId }}"
                                            data-theme-token-popover
                                            data-token-key="{{ $tokenKey }}"
                                            role="dialog"
                                            aria-label="{{ $tokenKey }} color picker"
                                            hidden
                                        >
                                            <p class="theme-color-popover-description">{{ $description }}</p>
                                            <div
                                                class="theme-color-popover-preview"
                                                data-theme-token-preview
                                                data-token-key="{{ $tokenKey }}"
                                                style="--theme-color-swatch: {{ $pickerValue }};"
                                            ></div>
                                            <label class="theme-color-popover-field">
                                                <span>Hex value</span>
                                                <input
                                                    type="text"
                                                    value="{{ $pickerValue }}"
                                                    data-theme-token-hex
                                                    data-token-key="{{ $tokenKey }}"
                                                    aria-label="{{ $tokenKey }} hex value"
                                                    spellcheck="false"
                                                    autocomplete="off"
                                                >
                                            </label>
                                            <div class="theme-color-popover-channels">
                                                <label class="theme-color-channel-field">
                                                    <span class="theme-color-channel-label">Red <output data-theme-token-channel-value data-token-key="{{ $tokenKey }}" data-channel="red">{{ $pickerRed }}</output></span>
                                                    <input type="range" min="0" max="255" value="{{ $pickerRed }}" data-theme-token-channel data-token-key="{{ $tokenKey }}" data-channel="red" aria-label="{{ $tokenKey }} red channel">
                                                </label>
                                                <label class="theme-color-channel-field">
                                                    <span class="theme-color-channel-label">Green <output data-theme-token-channel-value data-token-key="{{ $tokenKey }}" data-channel="green">{{ $pickerGreen }}</output></span>
                                                    <input type="range" min="0" max="255" value="{{ $pickerGreen }}" data-theme-token-channel data-token-key="{{ $tokenKey }}" data-channel="green" aria-label="{{ $tokenKey }} green channel">
                                                </label>
                                                <label class="theme-color-channel-field">
                                                    <span class="theme-color-channel-label">Blue <output data-theme-token-channel-value data-token-key="{{ $tokenKey }}" data-channel="blue">{{ $pickerBlue }}</output></span>
                                                    <input type="range" min="0" max="255" value="{{ $pickerBlue }}" data-theme-token-channel data-token-key="{{ $tokenKey }}" data-channel="blue" aria-label="{{ $tokenKey }} blue channel">
                                                </label>
                                            </div>
                                        </div>
                                    </div>
                                    <input
                                        type="text"
                                        name="tokens[{{ $tokenKey }}]"
                                        value="{{ $currentValue }}"
                                        data-theme-token-text
                                        data-token-key="{{ $tokenKey }}"
                                        aria-label="{{ $tokenKey }} theme value"
                                        spellcheck="false"
                                        autocomplete="off"
                                    >
                                </div>
                            </div>
                        @endforeach
                    </div>
                </section>
            </div>

            <div class="account-settings-column theme-editor-column">
                <section class="panel">
                    <h2>Background Asset</h2>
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
                        </div>

                        <label class="theme-editor-checkbox theme-editor-checkbox-stack">
                            <input type="hidden" name="assign_uploaded_asset" form="theme-background-upload-form" value="0">
                            <input type="checkbox" name="assign_uploaded_asset" form="theme-background-upload-form" value="1" checked>
                            <span>
                                <strong>Assign uploaded asset to this theme</strong><br>
                                Use the new upload as this theme's selected background asset right away.
                            </span>
                        </label>

                        <button type="submit" form="theme-background-upload-form">Upload Background Image</button>
                    </fieldset>
                </section>

                <section class="panel">
                    <h2>Theme Settings</h2>

                    <label>Theme Key
                        <input type="text" value="{{ $theme->key }}" readonly>
                    </label>

                    <div class="theme-editor-grid">
                        <label>Theme Name
                            <input type="text" name="label" value="{{ $themeName }}" data-theme-name-input required>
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

                        <label>Box Radius
                            <input type="text" name="tokens[box-radius]" value="{{ old('tokens.box-radius', $theme->tokens['box-radius'] ?? '10px') }}" data-theme-radius-input spellcheck="false" autocomplete="off">
                        </label>
                    </div>

                    <label class="theme-editor-checkbox">
                        <input type="hidden" name="is_active" value="0">
                        <input type="checkbox" name="is_active" value="1" @checked(old('is_active', $theme->is_active))>
                        Active
                    </label>
                </section>

                @if (count($advancedTokenKeys) > 0)
                    <section class="panel">
                        <fieldset class="theme-token-fieldset">
                            <legend>Advanced Tokens</legend>
                            <div class="theme-token-grid">
                                @foreach ($advancedTokenKeys as $tokenKey)
                                    <label>
                                        <span>{{ $tokenKey }}</span>
                                        <input type="text" name="tokens[{{ $tokenKey }}]" value="{{ old('tokens.'.$tokenKey, $theme->tokens[$tokenKey] ?? '') }}" spellcheck="false" autocomplete="off">
                                    </label>
                                @endforeach
                            </div>
                        </fieldset>
                    </section>
                @endif
            </div>
        </div>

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
