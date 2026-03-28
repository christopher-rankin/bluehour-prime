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
    $themeService = app(\App\Services\ThemeService::class);
    $previewTokens = [
        'bg' => ['label' => 'Site Backdrop', 'description' => 'The deep site backdrop behind the main page surfaces.'],
        'bg-glow' => ['label' => 'Ambient Glow', 'description' => 'The ambient glow tone used in textured and atmospheric surfaces.'],
        'widget-glow' => ['label' => 'Widget Border Glow', 'description' => 'The optional glow color cast just outside widget and grouped box borders.'],
        'page-bg' => ['label' => 'Page Surface', 'description' => 'The main page content background color.'],
        'card' => ['label' => 'Panel Surface', 'description' => 'The main panel and widget body background color.'],
        'header-bg' => ['label' => 'Header Surface', 'description' => 'The background color for the page header region.'],
        'menu-stripe-bg' => ['label' => 'Menu Stripe Surface', 'description' => 'The background color of the rounded menu stripe behind the main navigation links.'],
        'menu-stripe-edge' => ['label' => 'Menu Stripe Edge', 'description' => 'The thin edge line around the rounded menu stripe behind the main navigation links.'],
        'border' => ['label' => 'Frame / Border', 'description' => 'The edge color for panels, cards, widgets, and separators.'],
        'ink' => ['label' => 'Primary Text', 'description' => 'The primary text color for navigation and body copy.'],
        'muted' => ['label' => 'Secondary Text', 'description' => 'The subdued text color for labels, metadata, and helper copy.'],
        'link' => ['label' => 'Link', 'description' => 'The standard link color.'],
        'link-visited' => ['label' => 'Visited Link', 'description' => 'The visited or alternate link accent color.'],
        'button-ink' => ['label' => 'Button Text', 'description' => 'The text color used on accent-colored buttons.'],
        'overlay-ink' => ['label' => 'Overlay Text', 'description' => 'The text color used on image or overlay banners.'],
        'accent' => ['label' => 'Primary Action', 'description' => 'Used for primary buttons and highlighted actions.'],
        'header-line-top' => ['label' => 'Header Divider Highlight', 'description' => 'The highlight tone in the 3D divider lines under the header.'],
        'header-line-mid' => ['label' => 'Header Divider Midtone', 'description' => 'The midtone in the 3D divider lines under the header.'],
        'header-line-bottom' => ['label' => 'Header Divider Shadow', 'description' => 'The deepest tone in the 3D divider lines under the header.'],
    ];
    $themeColorGroups = [
        'Surfaces & Atmosphere' => ['bg', 'bg-glow', 'widget-glow', 'page-bg', 'card', 'header-bg', 'menu-stripe-bg', 'menu-stripe-edge', 'border'],
        'Text & Links' => ['ink', 'muted', 'link', 'link-visited', 'button-ink', 'overlay-ink'],
        'Actions & Dividers' => ['accent', 'header-line-top', 'header-line-mid', 'header-line-bottom'],
    ];

    $allTokenKeys = $tokenKeys;
    $visibleTokenKeys = array_fill_keys($allTokenKeys, true);
    $themeColorGroups = array_filter(array_map(
        static fn (array $groupTokens): array => array_values(array_filter(
            $groupTokens,
            static fn (string $tokenKey): bool => isset($visibleTokenKeys[$tokenKey])
        )),
        $themeColorGroups
    ));
    $advancedTokenKeys = array_values(array_diff($allTokenKeys, array_merge(array_keys($previewTokens), ['box-radius'])));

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
    $previewLogoUrl = $themeService->headerLogoUrlFor($theme->key);
    $selectedBackgroundTexture = old('background_texture', $theme->background_texture);
    $selectedBackgroundAsset = old('theme_background_asset_uuid_v7', $theme->backgroundAsset?->uuid_v7_text);
    $selectedBackgroundAssetRecord = $backgroundAssets->first(
        fn ($asset) => $asset->uuid_v7_text === $selectedBackgroundAsset
    );
    $selectedBackgroundAssetWidth = old('background_asset_width_percent', (string) min(100, max(0, (float) ($selectedBackgroundAssetRecord?->width_percent ?? 100))));
    $selectedBackgroundAssetHeight = old('background_asset_height_percent', (string) min(100, max(0, (float) ($selectedBackgroundAssetRecord?->height_percent ?? 100))));
    $selectedBackgroundAssetPositionX = old('background_asset_position_x_percent', (string) min(100, max(0, (float) ($selectedBackgroundAssetRecord?->position_x_percent ?? 50))));
    $selectedBackgroundAssetPositionY = old('background_asset_position_y_percent', (string) min(100, max(0, (float) ($selectedBackgroundAssetRecord?->position_y_percent ?? 50))));
    $selectedBackgroundAssetOpacity = old('background_asset_opacity', (string) min(100, max(0, round(((float) ($selectedBackgroundAssetRecord?->opacity ?? 1)) * 100))));
    $themeImagesByVariant = $theme->themeImages->keyBy('variant_key');
    $customMenuStripePresetOptions = $themeService->customMenuStripePresetOptions();
    $customMenuStripeAvailable = count($customMenuStripePresetOptions) > 0;
    $customMenuStripePreset = $themeService->customMenuStripePresetFor($theme->key, is_array($theme->tokens) ? $theme->tokens : []);
    $customMenuStripeSelectedPreset = old(
        'custom_menu_stripe_preset',
        $themeService->customMenuStripePresetSelectionFor($theme->key, is_array($theme->tokens) ? $theme->tokens : [])
            ?? $customMenuStripePreset
            ?? array_key_first($customMenuStripePresetOptions)
            ?? ''
    );
    $customMenuStripeEnabled = old(
        'custom_menu_stripe_enabled',
        $themeService->customMenuStripeEnabledFor($theme->key, is_array($theme->tokens) ? $theme->tokens : [])
    );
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
                    data-theme-key="{{ $theme->key }}"
                    data-custom-menu-stripe-preset="{{ $customMenuStripeSelectedPreset ?: ($customMenuStripePreset ?? '') }}"
                    data-custom-menu-stripe-available="{{ $customMenuStripeAvailable ? 'true' : 'false' }}"
                    data-custom-menu-stripe-enabled="{{ $customMenuStripeEnabled ? 'true' : 'false' }}"
                    style="
                        --theme-preview-accent: {{ old('tokens.accent', $theme->tokens['accent'] ?? '#d6b18c') }};
                        --theme-preview-bg: {{ old('tokens.bg', $theme->tokens['bg'] ?? '#0f1018') }};
                        --theme-preview-bg-glow: {{ old('tokens.bg-glow', $theme->tokens['bg-glow'] ?? '#293348') }};
                        --theme-preview-border: {{ old('tokens.border', $theme->tokens['border'] ?? '#444444') }};
                        --theme-preview-button-ink: {{ old('tokens.button-ink', $theme->tokens['button-ink'] ?? '#101010') }};
                        --theme-preview-card: {{ old('tokens.card', $theme->tokens['card'] ?? '#222222') }};
                        --theme-preview-header-bg: {{ old('tokens.header-bg', $theme->tokens['header-bg'] ?? ($theme->tokens['page-bg'] ?? '#111111')) }};
                        --theme-preview-menu-stripe-bg: {{ old('tokens.menu-stripe-bg', $theme->tokens['menu-stripe-bg'] ?? 'color-mix(in srgb, var(--theme-preview-header-bg) 76%, white 24%)') }};
                        --theme-preview-menu-stripe-edge: {{ old('tokens.menu-stripe-edge', $theme->tokens['menu-stripe-edge'] ?? 'rgb(255 255 255 / 0.12)') }};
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
                        --theme-preview-widget-glow: {{ old('tokens.widget-glow', $theme->tokens['widget-glow'] ?? 'transparent') }};
                    "
                >
                    <h2 class="theme-editor-preview-heading">Preview</h2>
                    <div class="theme-editor-live-preview">
                        <img class="theme-editor-live-preview-logo" src="{{ $previewLogoUrl }}" alt="">
                        <div class="theme-editor-live-preview-header" data-theme-preview-tooltip data-token-key="header-bg" data-token-label="Header Surface">
                            <div class="theme-editor-live-preview-stripe" data-theme-preview-tooltip data-token-key="menu-stripe-bg" data-token-label="Menu Stripe Surface">
                                <span class="borg-spine" aria-hidden="true"></span>
                                <span class="borg-assimilation" aria-hidden="true"></span>
                                <span class="borg-erode" aria-hidden="true"></span>
                                <span class="borg-energy" aria-hidden="true"></span>
                                <div class="theme-editor-live-preview-line-row theme-editor-live-preview-line-row--menu">
                                    <span class="theme-editor-live-preview-menu-line" data-theme-preview-tooltip data-token-key="ink" data-token-label="Primary Text" style="--line-width: 31%; --line-height: 6px;"></span>
                                    <span class="theme-editor-live-preview-menu-line" data-theme-preview-tooltip data-token-key="ink" data-token-label="Primary Text" style="--line-width: 12%; --line-height: 4px;"></span>
                                    <span class="theme-editor-live-preview-menu-line theme-editor-live-preview-menu-line--visited" data-theme-preview-tooltip data-token-key="link-visited" data-token-label="Visited Link" style="--line-width: 19%; --line-height: 5px;"></span>
                                </div>
                                <div class="theme-editor-live-preview-line-row theme-editor-live-preview-line-row--menu theme-editor-live-preview-line-row--menu-secondary">
                                    <span class="theme-editor-live-preview-menu-line" data-theme-preview-tooltip data-token-key="ink" data-token-label="Primary Text" style="--line-width: 14%; --line-height: 4px;"></span>
                                    <span class="theme-editor-live-preview-menu-line" data-theme-preview-tooltip data-token-key="ink" data-token-label="Primary Text" style="--line-width: 17%; --line-height: 5px;"></span>
                                </div>
                            </div>
                            <div class="theme-editor-live-preview-divider">
                                <span class="theme-editor-live-preview-divider-line theme-editor-live-preview-divider-line--top" data-theme-preview-tooltip data-token-key="header-line-top" data-token-label="Header Divider Highlight"></span>
                                <span class="theme-editor-live-preview-divider-line theme-editor-live-preview-divider-line--mid" data-theme-preview-tooltip data-token-key="header-line-mid" data-token-label="Header Divider Midtone"></span>
                                <span class="theme-editor-live-preview-divider-line theme-editor-live-preview-divider-line--bottom" data-theme-preview-tooltip data-token-key="header-line-bottom" data-token-label="Header Divider Shadow"></span>
                            </div>
                        </div>
                        <div class="theme-editor-live-preview-content" data-theme-preview-tooltip data-token-key="page-bg" data-token-label="Page Surface">
                            <article class="theme-editor-live-preview-widget" data-theme-preview-tooltip data-token-key="card" data-token-label="Panel Surface">
                                <div class="theme-editor-live-preview-widget-header">
                                    <span class="theme-editor-live-preview-widget-title" data-theme-preview-name data-theme-preview-tooltip data-token-key="ink" data-token-label="Primary Text">{{ $themeName }}</span>
                                    <span class="theme-editor-live-preview-widget-badge" data-theme-preview-tooltip data-token-key="accent" data-token-label="Primary Action"></span>
                                </div>
                                <div class="theme-editor-live-preview-widget-body">
                                    <div class="theme-editor-live-preview-line-row">
                                        <span class="theme-editor-live-preview-text theme-editor-live-preview-text--ink" data-theme-preview-tooltip data-token-key="ink" data-token-label="Primary Text" style="--line-width: 74%; --line-height: 6px;"></span>
                                    </div>
                                    <div class="theme-editor-live-preview-line-row">
                                        <span class="theme-editor-live-preview-text theme-editor-live-preview-text--muted" data-theme-preview-tooltip data-token-key="muted" data-token-label="Secondary Text" style="--line-width: 42%; --line-height: 4px;"></span>
                                        <span class="theme-editor-live-preview-text theme-editor-live-preview-text--muted" data-theme-preview-tooltip data-token-key="muted" data-token-label="Secondary Text" style="--line-width: 18%; --line-height: 3px;"></span>
                                    </div>
                                    <div class="theme-editor-live-preview-line-row">
                                        <span class="theme-editor-live-preview-text theme-editor-live-preview-text--link" data-theme-preview-tooltip data-token-key="link" data-token-label="Link" style="--line-width: 32%; --line-height: 4px;"></span>
                                        <span class="theme-editor-live-preview-text theme-editor-live-preview-text--visited" data-theme-preview-tooltip data-token-key="link-visited" data-token-label="Visited Link" style="--line-width: 24%; --line-height: 5px;"></span>
                                    </div>
                                    <div class="theme-editor-live-preview-button-row">
                                        <span class="theme-editor-live-preview-button theme-editor-live-preview-button--mini" data-theme-preview-tooltip data-token-key="accent" data-token-label="Primary Action">
                                            <span class="theme-editor-live-preview-button-line" data-theme-preview-tooltip data-token-key="button-ink" data-token-label="Button Text"></span>
                                        </span>
                                        <span class="theme-editor-live-preview-button theme-editor-live-preview-button--mini" data-theme-preview-tooltip data-token-key="accent" data-token-label="Primary Action">
                                            <span class="theme-editor-live-preview-button-line" data-theme-preview-tooltip data-token-key="button-ink" data-token-label="Button Text"></span>
                                        </span>
                                    </div>
                                    <span class="theme-editor-live-preview-button" data-theme-preview-tooltip data-token-key="accent" data-token-label="Primary Action">
                                        <span class="theme-editor-live-preview-button-text" data-theme-preview-tooltip data-token-key="button-ink" data-token-label="Button Text">Go</span>
                                    </span>
                                </div>
                            </article>
                            <article class="theme-editor-live-preview-widget theme-editor-live-preview-widget--media" data-theme-preview-tooltip data-token-key="card" data-token-label="Panel Surface">
                                <div class="theme-editor-live-preview-media">
                                    <span class="theme-editor-live-preview-photo-card theme-editor-live-preview-photo-card--one" data-theme-preview-tooltip data-token-key="border" data-token-label="Frame / Border">
                                        <span class="theme-editor-live-preview-photo-pixels"></span>
                                    </span>
                                    <span class="theme-editor-live-preview-photo-card theme-editor-live-preview-photo-card--two" data-theme-preview-tooltip data-token-key="border" data-token-label="Frame / Border">
                                        <span class="theme-editor-live-preview-photo-pixels"></span>
                                    </span>
                                    <span class="theme-editor-live-preview-photo-card theme-editor-live-preview-photo-card--three" data-theme-preview-tooltip data-token-key="border" data-token-label="Frame / Border">
                                        <span class="theme-editor-live-preview-photo-pixels"></span>
                                    </span>
                                    <span class="theme-editor-live-preview-photo-card theme-editor-live-preview-photo-card--four" data-theme-preview-tooltip data-token-key="border" data-token-label="Frame / Border">
                                        <span class="theme-editor-live-preview-photo-pixels"></span>
                                    </span>
                                    <span class="theme-editor-live-preview-photo-card theme-editor-live-preview-photo-card--five" data-theme-preview-tooltip data-token-key="border" data-token-label="Frame / Border">
                                        <span class="theme-editor-live-preview-photo-pixels"></span>
                                    </span>
                                    <span class="theme-editor-live-preview-photo-card theme-editor-live-preview-photo-card--six" data-theme-preview-tooltip data-token-key="border" data-token-label="Frame / Border">
                                        <span class="theme-editor-live-preview-photo-pixels"></span>
                                    </span>
                                    <span class="theme-editor-live-preview-photo-card theme-editor-live-preview-photo-card--seven" data-theme-preview-tooltip data-token-key="border" data-token-label="Frame / Border">
                                        <span class="theme-editor-live-preview-photo-pixels"></span>
                                    </span>
                                </div>
                                <div class="theme-editor-live-preview-overlay">
                                    <span class="theme-editor-live-preview-overlay-line" data-theme-preview-tooltip data-token-key="overlay-ink" data-token-label="Overlay Text"></span>
                                </div>
                            </article>
                            <div class="theme-editor-live-preview-widget-cluster">
                                <article class="theme-editor-live-preview-widget theme-editor-live-preview-widget--mini" data-theme-preview-tooltip data-token-key="card" data-token-label="Panel Surface">
                                    <div class="theme-editor-live-preview-widget-header"></div>
                                    <div class="theme-editor-live-preview-widget-body">
                                        <div class="theme-editor-live-preview-line-row">
                                            <span class="theme-editor-live-preview-text theme-editor-live-preview-text--link" data-theme-preview-tooltip data-token-key="link" data-token-label="Link" style="--line-width: 72%; --line-height: 5px;"></span>
                                        </div>
                                        <div class="theme-editor-live-preview-line-row">
                                            <span class="theme-editor-live-preview-text theme-editor-live-preview-text--muted" data-theme-preview-tooltip data-token-key="muted" data-token-label="Secondary Text" style="--line-width: 48%; --line-height: 4px;"></span>
                                            <span class="theme-editor-live-preview-text theme-editor-live-preview-text--ink" data-theme-preview-tooltip data-token-key="ink" data-token-label="Primary Text" style="--line-width: 22%; --line-height: 4px;"></span>
                                        </div>
                                        <div class="theme-editor-live-preview-line-row">
                                            <span class="theme-editor-live-preview-text theme-editor-live-preview-text--visited" data-theme-preview-tooltip data-token-key="link-visited" data-token-label="Visited Link" style="--line-width: 38%; --line-height: 4px;"></span>
                                        </div>
                                    </div>
                                </article>
                                <article class="theme-editor-live-preview-widget theme-editor-live-preview-widget--mini" data-theme-preview-tooltip data-token-key="card" data-token-label="Panel Surface">
                                    <div class="theme-editor-live-preview-widget-header"></div>
                                    <div class="theme-editor-live-preview-widget-body">
                                        <div class="theme-editor-live-preview-line-row">
                                            <span class="theme-editor-live-preview-text theme-editor-live-preview-text--ink" data-theme-preview-tooltip data-token-key="ink" data-token-label="Primary Text" style="--line-width: 64%; --line-height: 6px;"></span>
                                        </div>
                                        <div class="theme-editor-live-preview-line-row">
                                            <span class="theme-editor-live-preview-text theme-editor-live-preview-text--visited" data-theme-preview-tooltip data-token-key="link-visited" data-token-label="Visited Link" style="--line-width: 28%; --line-height: 4px;"></span>
                                            <span class="theme-editor-live-preview-text theme-editor-live-preview-text--muted" data-theme-preview-tooltip data-token-key="muted" data-token-label="Secondary Text" style="--line-width: 30%; --line-height: 3px;"></span>
                                        </div>
                                        <div class="theme-editor-live-preview-line-row">
                                            <span class="theme-editor-live-preview-text theme-editor-live-preview-text--link" data-theme-preview-tooltip data-token-key="link" data-token-label="Link" style="--line-width: 44%; --line-height: 4px;"></span>
                                        </div>
                                    </div>
                                </article>
                            </div>
                        </div>
                        <div class="theme-editor-live-preview-footer">
                            <div class="theme-editor-live-preview-line-row theme-editor-live-preview-line-row--footer">
                                <span class="theme-editor-live-preview-footer-line" style="--line-width: 22%; --line-height: 3px;"></span>
                                <span class="theme-editor-live-preview-footer-line" style="--line-width: 11%; --line-height: 2px;"></span>
                            </div>
                        </div>
                        <div class="theme-editor-preview-tooltip-popover" id="theme-editor-preview-tooltip" data-theme-preview-tooltip-box hidden></div>
                    </div>
                </section>

                <section class="panel">
                    <h2>Theme Name</h2>

                    <label>Theme Name
                        <input type="text" name="label" value="{{ $themeName }}" data-theme-name-input required>
                    </label>
                </section>

                <section class="panel">
                    <h2>Theme Settings</h2>

                    <label>Theme Key
                        <input type="text" value="{{ $theme->key }}" readonly>
                    </label>

                    <div class="theme-editor-grid">
                        <label>Sort Order
                            <input type="number" name="sort_order" min="0" max="9999" value="{{ old('sort_order', $theme->sort_order) }}" required>
                        </label>
                    </div>

                    <fieldset class="theme-token-fieldset">
                        <legend>Background Texture</legend>
                        <div class="account-background-texture-grid theme-background-texture-grid">
                            <label class="account-background-texture-option theme-background-texture-option--none">
                                <input type="radio" name="background_texture" value="" @checked($selectedBackgroundTexture === null || $selectedBackgroundTexture === '')>
                                <span class="theme-background-texture-empty">None</span>
                                <span class="account-background-texture-label">No texture</span>
                            </label>
                            @foreach ($backgroundTextures as $textureKey => $texture)
                                <label class="account-background-texture-option">
                                    <input
                                        type="radio"
                                        name="background_texture"
                                        value="{{ $textureKey }}"
                                        @checked($selectedBackgroundTexture === $textureKey)
                                    >
                                    <span class="texture-swatch account-background-texture-swatch" data-texture="{{ $textureKey }}"></span>
                                    <span class="account-background-texture-label">{{ $texture['label'] ?? \Illuminate\Support\Str::headline($textureKey) }}</span>
                                </label>
                            @endforeach
                        </div>
                    </fieldset>

                    <label>Box Radius
                        <input type="text" name="tokens[box-radius]" value="{{ old('tokens.box-radius', $theme->tokens['box-radius'] ?? '10px') }}" data-theme-radius-input spellcheck="false" autocomplete="off">
                    </label>

                    <div class="theme-editor-grid theme-editor-menu-stripe-controls">
                        <label class="theme-editor-checkbox-stack">
                            <input type="hidden" name="custom_menu_stripe_enabled" value="0">
                            <input
                                type="checkbox"
                                name="custom_menu_stripe_enabled"
                                value="1"
                                data-theme-custom-menu-stripe-toggle
                                @checked($customMenuStripeEnabled)
                                @disabled(! $customMenuStripeAvailable)
                            >
                            <span>
                                <strong>Custom Menu Stripe</strong>
                                @if ($customMenuStripeAvailable)
                                    Use a custom CSS menu stripe treatment instead of the shared default stripe.
                                @else
                                    No custom menu stripe preset exists for this theme yet.
                                @endif
                            </span>
                        </label>

                        <label class="theme-editor-select-stack">
                            <span>Custom Menu Stripe Preset</span>
                            <select
                                name="custom_menu_stripe_preset"
                                data-theme-custom-menu-stripe-preset
                                @disabled(! $customMenuStripeAvailable)
                            >
                                @forelse ($customMenuStripePresetOptions as $presetKey => $presetLabel)
                                    <option value="{{ $presetKey }}" @selected($customMenuStripeSelectedPreset === $presetKey)>{{ $presetLabel }}</option>
                                @empty
                                    <option value="">No presets available</option>
                                @endforelse
                            </select>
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

            <div class="account-settings-column theme-editor-column">
                <section class="panel">
                    <h2>Theme Colors</h2>
                    <p class="meta">These controls drive the live preview above as you edit them.</p>
                    <div class="theme-color-groups">
                        @foreach ($themeColorGroups as $groupLabel => $groupTokens)
                            <fieldset class="theme-color-group">
                                <legend>{{ $groupLabel }}</legend>
                                <div class="theme-color-grid">
                                    @foreach ($groupTokens as $tokenKey)
                                        @php
                                            $description = $previewTokens[$tokenKey];
                                            $currentValue = old('tokens.'.$tokenKey, $theme->tokens[$tokenKey] ?? '');
                                            $pickerValue = $toHex($currentValue, '#888888');
                                        @endphp
                                        <div class="theme-color-field">
                                            <span class="theme-color-label" title="{{ $description['description'] }}">{{ $description['label'] }}</span>
                                            <span class="theme-color-description">{{ $description['description'] }}</span>
                                            <div class="theme-color-inputs">
                                                <input
                                                    type="color"
                                                    value="{{ $pickerValue }}"
                                                    class="theme-color-picker"
                                                    data-theme-token-picker
                                                    data-token-key="{{ $tokenKey }}"
                                                    aria-label="{{ $description['label'] }} color picker"
                                                >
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
                            </fieldset>
                        @endforeach
                    </div>
                </section>

                <section class="panel">
                    <h2>Background Image Presets</h2>
                    <p class="meta">Each preset stores an image plus width, height, start position, and opacity.</p>
                    <div class="theme-background-asset-grid" data-theme-background-asset-grid>
                        <div class="theme-background-asset-card">
                            <label class="theme-background-asset-option theme-background-asset-option--none">
                                <input
                                    type="radio"
                                    name="theme_background_asset_uuid_v7"
                                    value=""
                                    data-theme-background-asset-option="none"
                                    data-preview-url=""
                                    @checked($selectedBackgroundAsset === null || $selectedBackgroundAsset === '')
                                >
                                <span class="theme-background-asset-thumb theme-background-asset-thumb--empty">No image</span>
                                <span class="theme-background-asset-meta">
                                    <strong>None</strong>
                                    <span>Use only the selected texture and theme colors.</span>
                                </span>
                            </label>
                        </div>
                        @foreach ($backgroundAssets as $asset)
                            @php
                                $thumbUrl = $asset->image ? route('library.images.thumb', $asset->image) : null;
                                $previewUrl = $asset->image ? route('theme.background-image', $asset) : null;
                            @endphp
                            <div class="theme-background-asset-card" data-theme-background-asset-card>
                                <label class="theme-background-asset-option">
                                    <input
                                        type="radio"
                                        name="theme_background_asset_uuid_v7"
                                        value="{{ $asset->uuid_v7_text }}"
                                        data-theme-background-asset-option="asset"
                                        data-preview-url="{{ $previewUrl }}"
                                        data-width-percent="{{ min(100, max(0, (float) ($asset->width_percent ?? 100))) }}"
                                        data-height-percent="{{ min(100, max(0, (float) ($asset->height_percent ?? 100))) }}"
                                        data-position-x-percent="{{ min(100, max(0, (float) ($asset->position_x_percent ?? 50))) }}"
                                        data-position-y-percent="{{ min(100, max(0, (float) ($asset->position_y_percent ?? 50))) }}"
                                        data-opacity="{{ min(100, max(0, round(((float) ($asset->opacity ?? 1)) * 100))) }}"
                                        @checked($selectedBackgroundAsset === $asset->uuid_v7_text)
                                    >
                                    <span class="theme-background-asset-thumb-shell">
                                        @if ($thumbUrl)
                                            <img class="theme-background-asset-thumb" src="{{ $thumbUrl }}" alt="{{ $asset->label }} thumbnail">
                                        @else
                                            <span class="theme-background-asset-thumb theme-background-asset-thumb--empty">No preview</span>
                                        @endif
                                        <button
                                            type="button"
                                            class="quick-upload-thumb-discard recent-upload-delete theme-background-asset-delete"
                                            data-theme-background-asset-delete
                                            data-delete-url="{{ route('admin.themes.background-assets.destroy', [$theme, $asset]) }}"
                                            data-asset-label="{{ $asset->label }}"
                                            aria-label="Delete {{ $asset->label }}"
                                            title="Delete {{ $asset->label }}"
                                        >
                                            &times;
                                        </button>
                                    </span>
                                    <span class="theme-background-asset-meta">
                                        <strong>{{ $asset->label }}</strong>
                                        <span>{{ $asset->image?->original_filename ?? $asset->asset_key }}</span>
                                    </span>
                                </label>
                            </div>
                        @endforeach
                    </div>

                    <fieldset class="theme-token-fieldset">
                        <legend>Selected Preset Settings</legend>
                        <label class="theme-editor-checkbox theme-editor-checkbox-inline">
                            <input type="checkbox" data-theme-background-link-dimensions>
                            Link width and height
                        </label>
                        <div class="theme-editor-grid">
                            <label class="theme-background-slider-field">
                                <span class="theme-background-slider-label">
                                    <span>Width</span>
                                    <output data-theme-background-attr-value="width">{{ $selectedBackgroundAssetWidth }}%</output>
                                </span>
                                <input
                                    type="range"
                                    name="background_asset_width_percent"
                                    min="0"
                                    max="100"
                                    step="1"
                                    value="{{ $selectedBackgroundAssetWidth }}"
                                    data-theme-background-attr="width"
                                    @disabled(! $selectedBackgroundAssetRecord)
                                >
                            </label>

                            <label class="theme-background-slider-field">
                                <span class="theme-background-slider-label">
                                    <span>Height</span>
                                    <output data-theme-background-attr-value="height">{{ $selectedBackgroundAssetHeight }}%</output>
                                </span>
                                <input
                                    type="range"
                                    name="background_asset_height_percent"
                                    min="0"
                                    max="100"
                                    step="1"
                                    value="{{ $selectedBackgroundAssetHeight }}"
                                    data-theme-background-attr="height"
                                    @disabled(! $selectedBackgroundAssetRecord)
                                >
                            </label>

                            <label class="theme-background-slider-field">
                                <span class="theme-background-slider-label">
                                    <span>Start X</span>
                                    <output data-theme-background-attr-value="position-x">{{ $selectedBackgroundAssetPositionX }}%</output>
                                </span>
                                <input
                                    type="range"
                                    name="background_asset_position_x_percent"
                                    min="0"
                                    max="100"
                                    step="1"
                                    value="{{ $selectedBackgroundAssetPositionX }}"
                                    data-theme-background-attr="position-x"
                                    @disabled(! $selectedBackgroundAssetRecord)
                                >
                            </label>

                            <label class="theme-background-slider-field">
                                <span class="theme-background-slider-label">
                                    <span>Start Y</span>
                                    <output data-theme-background-attr-value="position-y">{{ $selectedBackgroundAssetPositionY }}%</output>
                                </span>
                                <input
                                    type="range"
                                    name="background_asset_position_y_percent"
                                    min="0"
                                    max="100"
                                    step="1"
                                    value="{{ $selectedBackgroundAssetPositionY }}"
                                    data-theme-background-attr="position-y"
                                    @disabled(! $selectedBackgroundAssetRecord)
                                >
                            </label>

                            <label class="theme-background-slider-field">
                                <span class="theme-background-slider-label">
                                    <span>Opacity</span>
                                    <output data-theme-background-attr-value="opacity">{{ $selectedBackgroundAssetOpacity }}%</output>
                                </span>
                                <input
                                    type="range"
                                    name="background_asset_opacity"
                                    min="0"
                                    max="100"
                                    step="1"
                                    value="{{ $selectedBackgroundAssetOpacity }}"
                                    data-theme-background-attr="opacity"
                                    @disabled(! $selectedBackgroundAssetRecord)
                                >
                            </label>
                        </div>
                    </fieldset>

                    <fieldset class="theme-token-fieldset">
                        <legend>Save Current as Preset</legend>
                        <div class="theme-editor-grid">
                            <label>Preset Name
                                <input
                                    type="text"
                                    name="preset_label"
                                    form="theme-background-preset-form"
                                    value="{{ old('preset_label') }}"
                                    placeholder="Qo'noS Skyline Wide"
                                    data-theme-background-preset-label
                                >
                            </label>
                        </div>

                        <button
                            type="submit"
                            form="theme-background-preset-form"
                            data-theme-background-preset-submit
                            @disabled(! $selectedBackgroundAssetRecord)
                        >
                            Save Background Image Preset
                        </button>
                    </fieldset>

                    <fieldset class="theme-token-fieldset">
                        <legend>Upload Background Image</legend>
                        <div class="theme-editor-grid">
                            <label>Preset Name
                                <input type="text" name="asset_label" form="theme-background-upload-form" value="{{ old('asset_label') }}" placeholder="Qo'noS skyline">
                            </label>

                            <label>Preset Key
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
                                <strong>Assign uploaded preset to this theme</strong><br>
                                Use the new upload as this theme's selected background image preset right away.
                            </span>
                        </label>

                        <button type="submit" form="theme-background-upload-form">Upload Background Image Preset</button>
                    </fieldset>
                </section>

                <section class="panel">
                    <h2>Theme Image Set</h2>
                    <p class="meta">Upload a zip that includes a favicon plus one image at each required resolution. Bluehour scans the archive before saving anything.</p>

                    <div class="theme-image-set-grid">
                        @foreach ($themeImageVariants as $variantKey => $variant)
                            @php
                                $themeImage = $themeImagesByVariant->get($variantKey);
                                $imageUrl = $themeImage ? route('theme.image', $themeImage) : null;
                            @endphp
                            <article class="theme-image-set-card">
                                <div class="theme-image-set-thumb-shell">
                                    @if ($imageUrl && $variantKey !== \App\Models\ThemeImage::VARIANT_FAVICON)
                                        <img class="theme-image-set-thumb" src="{{ $imageUrl }}" alt="{{ $variant['label'] }} preview">
                                    @elseif ($imageUrl)
                                        <div class="theme-image-set-favicon-chip">ICO</div>
                                    @else
                                        <div class="theme-image-set-empty">Missing</div>
                                    @endif
                                </div>
                                <div class="theme-image-set-meta">
                                    <strong>{{ $variant['label'] }}</strong>
                                    <span>{{ $variant['description'] }}</span>
                                    @if ($themeImage)
                                        <span>{{ $themeImage->filename }}</span>
                                    @endif
                                </div>
                            </article>
                        @endforeach
                    </div>

                    <fieldset class="theme-token-fieldset">
                        <legend>Upload Theme Image Set</legend>
                        <label>
                            Theme image zip
                            <input type="file" name="theme_image_zip" form="theme-image-set-upload-form" accept=".zip,application/zip" required>
                        </label>
                        <p class="meta">Required contents: favicon.ico, 32x32, 64x64, 128x128, 180x180, 192x192, 256x256, 512x512, and 1024x1024.</p>
                        <button type="submit" form="theme-image-set-upload-form">Upload Theme Image Set</button>
                    </fieldset>
                </section>
            </div>
        </div>

    </form>

    <form
        id="theme-background-preset-form"
        method="post"
        action="{{ route('admin.themes.background-presets.store', $theme) }}"
        class="stack-form"
        hidden
    >
        @csrf
        <input type="hidden" name="source_background_asset_uuid_v7" value="{{ $selectedBackgroundAsset }}" data-theme-background-preset-source>
        <input type="hidden" name="preset_width_percent" value="{{ $selectedBackgroundAssetWidth }}" data-theme-background-preset-width>
        <input type="hidden" name="preset_height_percent" value="{{ $selectedBackgroundAssetHeight }}" data-theme-background-preset-height>
        <input type="hidden" name="preset_position_x_percent" value="{{ $selectedBackgroundAssetPositionX }}" data-theme-background-preset-position-x>
        <input type="hidden" name="preset_position_y_percent" value="{{ $selectedBackgroundAssetPositionY }}" data-theme-background-preset-position-y>
        <input type="hidden" name="preset_opacity" value="{{ $selectedBackgroundAssetOpacity }}" data-theme-background-preset-opacity>
    </form>

    <form
        id="theme-image-set-upload-form"
        method="post"
        action="{{ route('admin.themes.image-set.store', $theme) }}"
        enctype="multipart/form-data"
        style="display: none;"
    >
        @csrf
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
    <script src="{{ asset('js/theme-editor-form.js') }}?v={{ config('app.asset_version') }}"></script>
@endsection
