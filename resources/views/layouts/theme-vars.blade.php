@php
    $themePresets = $themePresets ?? app(\App\Services\ThemeService::class)->options();
    $defaultTheme = $defaultTheme ?? app(\App\Services\ThemeService::class)->defaultThemeKey();
    $defaultTokens = $themePresets[$defaultTheme]['tokens'] ?? [];
    $customMenuStripeEnabledToken = \App\Services\ThemeService::CUSTOM_MENU_STRIPE_ENABLED_TOKEN;
    $customMenuStripePresetToken = \App\Services\ThemeService::CUSTOM_MENU_STRIPE_PRESET_TOKEN;
    $logoTintRgb = static function (?string $color): string {
        if (! is_string($color) || $color === '') {
            return '19 13 48';
        }

        $normalized = trim($color);
        if (preg_match('/^#([0-9a-f]{6})$/i', $normalized, $matches)) {
            $hex = $matches[1];

            return sprintf(
                '%d %d %d',
                hexdec(substr($hex, 0, 2)),
                hexdec(substr($hex, 2, 2)),
                hexdec(substr($hex, 4, 2))
            );
        }

        if (preg_match('/^rgb\(\s*([0-9]{1,3})\s*[,\s]\s*([0-9]{1,3})\s*[,\s]\s*([0-9]{1,3})\s*\)$/i', $normalized, $matches)) {
            return $matches[1].' '.$matches[2].' '.$matches[3];
        }

        return '19 13 48';
    };
    $archiveGhostLogoTintRgb = static function (?string $color) use ($logoTintRgb): string {
        return $logoTintRgb($color);
    };
    $logoTintOpacity = static function (string $themeName, string $defaultThemeName): string {
        return $themeName === $defaultThemeName ? '0' : '0.12';
    };
    $layoutEditorGridLine = static function (?string $color): string {
        if (! is_string($color) || trim($color) === '') {
            return 'rgb(126 140 168)';
        }

        $normalized = trim($color);
        $rgb = null;

        if (preg_match('/^#([0-9a-f]{6})$/i', $normalized, $matches)) {
            $hex = $matches[1];
            $rgb = [
                hexdec(substr($hex, 0, 2)),
                hexdec(substr($hex, 2, 2)),
                hexdec(substr($hex, 4, 2)),
            ];
        } elseif (preg_match('/^rgb\(\s*([0-9]{1,3})\s*[,\s]\s*([0-9]{1,3})\s*[,\s]\s*([0-9]{1,3})\s*\)$/i', $normalized, $matches)) {
            $rgb = [(int) $matches[1], (int) $matches[2], (int) $matches[3]];
        }

        if (! $rgb) {
            return 'rgb(126 140 168)';
        }

        [$r, $g, $b] = $rgb;
        $luminance = ((0.2126 * $r) + (0.7152 * $g) + (0.0722 * $b)) / 255;
        $delta = $luminance < 0.5 ? 16 : -14;

        $r = max(0, min(255, $r + $delta));
        $g = max(0, min(255, $g + $delta));
        $b = max(0, min(255, $b + $delta));

        return "rgb({$r} {$g} {$b})";
    };
    $contentScrollbarThumb = static function (?string $color): string {
        if (! is_string($color) || trim($color) === '') {
            return 'rgb(168 181 208)';
        }

        $normalized = trim($color);
        $rgb = null;

        if (preg_match('/^#([0-9a-f]{6})$/i', $normalized, $matches)) {
            $hex = $matches[1];
            $rgb = [
                hexdec(substr($hex, 0, 2)),
                hexdec(substr($hex, 2, 2)),
                hexdec(substr($hex, 4, 2)),
            ];
        } elseif (preg_match('/^rgb\(\s*([0-9]{1,3})\s*[,\s]\s*([0-9]{1,3})\s*[,\s]\s*([0-9]{1,3})\s*\)$/i', $normalized, $matches)) {
            $rgb = [(int) $matches[1], (int) $matches[2], (int) $matches[3]];
        }

        if (! $rgb) {
            return 'rgb(168 181 208)';
        }

        [$r, $g, $b] = $rgb;
        $luminance = ((0.2126 * $r) + (0.7152 * $g) + (0.0722 * $b)) / 255;
        $delta = $luminance < 0.5 ? 82 : -104;

        $r = max(0, min(255, $r + $delta));
        $g = max(0, min(255, $g + $delta));
        $b = max(0, min(255, $b + $delta));

        return "rgb({$r} {$g} {$b})";
    };
    $archiveGhostLogoBrightness = static function (?string $color): string {
        if (! is_string($color) || trim($color) === '') {
            return '0.94';
        }

        $normalized = trim($color);
        $rgb = null;

        if (preg_match('/^#([0-9a-f]{6})$/i', $normalized, $matches)) {
            $hex = $matches[1];
            $rgb = [
                hexdec(substr($hex, 0, 2)),
                hexdec(substr($hex, 2, 2)),
                hexdec(substr($hex, 4, 2)),
            ];
        } elseif (preg_match('/^rgb\(\s*([0-9]{1,3})\s*[,\s]\s*([0-9]{1,3})\s*[,\s]\s*([0-9]{1,3})\s*\)$/i', $normalized, $matches)) {
            $rgb = [(int) $matches[1], (int) $matches[2], (int) $matches[3]];
        }

        if (! $rgb) {
            return '0.94';
        }

        [$r, $g, $b] = $rgb;
        $luminance = ((0.2126 * $r) + (0.7152 * $g) + (0.0722 * $b)) / 255;

        if ($luminance < 0.24) {
            return '1.14';
        }

        if ($luminance < 0.42) {
            return '1.08';
        }

        if ($luminance < 0.62) {
            return '0.99';
        }

        return '0.93';
    };
    $archiveGhostLogoOpacity = static function (?string $color): string {
        if (! is_string($color) || trim($color) === '') {
            return '0.46';
        }

        $normalized = trim($color);
        $rgb = null;

        if (preg_match('/^#([0-9a-f]{6})$/i', $normalized, $matches)) {
            $hex = $matches[1];
            $rgb = [
                hexdec(substr($hex, 0, 2)),
                hexdec(substr($hex, 2, 2)),
                hexdec(substr($hex, 4, 2)),
            ];
        } elseif (preg_match('/^rgb\(\s*([0-9]{1,3})\s*[,\s]\s*([0-9]{1,3})\s*[,\s]\s*([0-9]{1,3})\s*\)$/i', $normalized, $matches)) {
            $rgb = [(int) $matches[1], (int) $matches[2], (int) $matches[3]];
        }

        if (! $rgb) {
            return '0.46';
        }

        [$r, $g, $b] = $rgb;
        $luminance = ((0.2126 * $r) + (0.7152 * $g) + (0.0722 * $b)) / 255;

        if ($luminance < 0.24) {
            return '0.54';
        }

        if ($luminance < 0.42) {
            return '0.5';
        }

        return '0.46';
    };
    $widgetDropShadow = static function (?string $color, bool $active = false): string {
        if (! is_string($color) || trim($color) === '') {
            return $active
                ? '0 22px 54px color-mix(in srgb, var(--header-line-bottom, rgb(var(--shadow-rgb, 5 4 16))) 72%, transparent), 0 10px 24px color-mix(in srgb, var(--header-line-bottom, rgb(var(--shadow-rgb, 5 4 16))) 56%, transparent)'
                : '0 18px 42px color-mix(in srgb, var(--header-line-bottom, rgb(var(--shadow-rgb, 5 4 16))) 60%, transparent), 0 8px 18px color-mix(in srgb, var(--header-line-bottom, rgb(var(--shadow-rgb, 5 4 16))) 44%, transparent)';
        }

        $normalized = trim($color);
        $rgb = null;

        if (preg_match('/^#([0-9a-f]{6})$/i', $normalized, $matches)) {
            $hex = $matches[1];
            $rgb = [
                hexdec(substr($hex, 0, 2)),
                hexdec(substr($hex, 2, 2)),
                hexdec(substr($hex, 4, 2)),
            ];
        } elseif (preg_match('/^rgb\(\s*([0-9]{1,3})\s*[,\s]\s*([0-9]{1,3})\s*[,\s]\s*([0-9]{1,3})\s*\)$/i', $normalized, $matches)) {
            $rgb = [(int) $matches[1], (int) $matches[2], (int) $matches[3]];
        }

        if (! $rgb) {
            return $active
                ? '0 22px 54px color-mix(in srgb, var(--header-line-bottom, rgb(var(--shadow-rgb, 5 4 16))) 72%, transparent), 0 10px 24px color-mix(in srgb, var(--header-line-bottom, rgb(var(--shadow-rgb, 5 4 16))) 56%, transparent)'
                : '0 18px 42px color-mix(in srgb, var(--header-line-bottom, rgb(var(--shadow-rgb, 5 4 16))) 60%, transparent), 0 8px 18px color-mix(in srgb, var(--header-line-bottom, rgb(var(--shadow-rgb, 5 4 16))) 44%, transparent)';
        }

        [$r, $g, $b] = $rgb;
        $luminance = ((0.2126 * $r) + (0.7152 * $g) + (0.0722 * $b)) / 255;

        if ($luminance < 0.36) {
            return $active
                ? '0 0 0 1px color-mix(in srgb, var(--header-line-top, #ffffff) 42%, transparent), 0 22px 48px color-mix(in srgb, var(--header-line-top, #ffffff) 30%, transparent), 0 10px 22px color-mix(in srgb, var(--header-line-top, #ffffff) 20%, transparent)'
                : '0 0 0 1px color-mix(in srgb, var(--header-line-top, #ffffff) 28%, transparent), 0 18px 38px color-mix(in srgb, var(--header-line-top, #ffffff) 22%, transparent), 0 8px 18px color-mix(in srgb, var(--header-line-top, #ffffff) 14%, transparent)';
        }

        return $active
            ? '0 22px 54px color-mix(in srgb, var(--header-line-bottom, rgb(var(--shadow-rgb, 5 4 16))) 72%, transparent), 0 10px 24px color-mix(in srgb, var(--header-line-bottom, rgb(var(--shadow-rgb, 5 4 16))) 56%, transparent)'
            : '0 18px 42px color-mix(in srgb, var(--header-line-bottom, rgb(var(--shadow-rgb, 5 4 16))) 60%, transparent), 0 8px 18px color-mix(in srgb, var(--header-line-bottom, rgb(var(--shadow-rgb, 5 4 16))) 44%, transparent)';
    };
    $menuStripeDropShadow = static function (?string $color): string {
        if (! is_string($color) || trim($color) === '') {
            return '0 9px 18px color-mix(in srgb, var(--header-line-bottom, rgb(var(--shadow-rgb, 5 4 16))) 60%, transparent), 0 5px 10px color-mix(in srgb, var(--header-line-bottom, rgb(var(--shadow-rgb, 5 4 16))) 44%, transparent)';
        }

        $normalized = trim($color);
        $rgb = null;

        if (preg_match('/^#([0-9a-f]{6})$/i', $normalized, $matches)) {
            $hex = $matches[1];
            $rgb = [
                hexdec(substr($hex, 0, 2)),
                hexdec(substr($hex, 2, 2)),
                hexdec(substr($hex, 4, 2)),
            ];
        } elseif (preg_match('/^rgb\(\s*([0-9]{1,3})\s*[,\s]\s*([0-9]{1,3})\s*[,\s]\s*([0-9]{1,3})\s*\)$/i', $normalized, $matches)) {
            $rgb = [(int) $matches[1], (int) $matches[2], (int) $matches[3]];
        }

        if (! $rgb) {
            return '0 9px 18px color-mix(in srgb, var(--header-line-bottom, rgb(var(--shadow-rgb, 5 4 16))) 60%, transparent), 0 5px 10px color-mix(in srgb, var(--header-line-bottom, rgb(var(--shadow-rgb, 5 4 16))) 44%, transparent)';
        }

        [$r, $g, $b] = $rgb;
        $luminance = ((0.2126 * $r) + (0.7152 * $g) + (0.0722 * $b)) / 255;

        if ($luminance < 0.36) {
            return '0 9px 18px color-mix(in srgb, var(--header-line-top, #ffffff) 22%, transparent), 0 5px 10px color-mix(in srgb, var(--header-line-top, #ffffff) 14%, transparent)';
        }

        return '0 9px 18px color-mix(in srgb, var(--header-line-bottom, rgb(var(--shadow-rgb, 5 4 16))) 60%, transparent), 0 5px 10px color-mix(in srgb, var(--header-line-bottom, rgb(var(--shadow-rgb, 5 4 16))) 44%, transparent)';
    };
    $customMenuStripePreset = static function (string $themeName, array $theme) use ($customMenuStripePresetToken): ?string {
        $availablePresets = config('themes.custom_menu_stripe_presets', []);
        $selectedPreset = strtolower(trim((string) ($theme['tokens'][$customMenuStripePresetToken] ?? '')));

        if ($selectedPreset !== '' && array_key_exists($selectedPreset, $availablePresets)) {
            return $selectedPreset;
        }

        $preset = $theme['custom_menu_stripe_preset'] ?? (config('themes.custom_menu_stripe_theme_defaults', [])[$themeName] ?? null);

        if (! is_string($preset) || $preset === '') {
            $labelPreset = strtolower(trim((string) ($theme['label'] ?? '')));

            if ($labelPreset !== '') {
                $preset = config('themes.custom_menu_stripe_label_defaults', [])[$labelPreset] ?? null;
            }
        }

        return is_string($preset) && $preset !== '' && array_key_exists($preset, $availablePresets)
            ? $preset
            : null;
    };
    $customMenuStripeEnabled = static function (string $themeName, array $theme) use ($customMenuStripeEnabledToken, $customMenuStripePreset): bool {
        $preset = $customMenuStripePreset($themeName, $theme);

        if (! is_string($preset) || $preset === '') {
            return false;
        }

        if (array_key_exists('custom_menu_stripe_enabled', $theme)) {
            return (bool) $theme['custom_menu_stripe_enabled'];
        }

        $value = $theme['tokens'][$customMenuStripeEnabledToken] ?? null;
        $normalized = strtolower(trim((string) $value));

        return in_array($normalized, ['1', 'true', 'yes', 'on'], true);
    };
@endphp
:root,
[data-theme='{{ $defaultTheme }}'] {
@foreach ($defaultTokens as $token => $value)
    --{{ $token }}: {{ $value }};
@endforeach
    --logo-tint-rgb: {{ $logoTintRgb($defaultTokens['page-bg'] ?? $defaultTokens['header-bg'] ?? null) }};
    --logo-tint-opacity: {{ $logoTintOpacity($defaultTheme, $defaultTheme) }};
    --layout-editor-grid-line: {{ $layoutEditorGridLine($defaultTokens['page-bg'] ?? null) }};
    --box-radius-xs: max(4px, calc(var(--box-radius, 10px) - 4px));
    --box-radius-sm: max(6px, calc(var(--box-radius, 10px) - 2px));
    --box-radius-md: var(--box-radius, 10px);
    --box-radius-lg: calc(var(--box-radius, 10px) + 2px);
    --box-radius-xl: calc(var(--box-radius, 10px) + 4px);
    --widget-border-glow-shadow: 0 0 18px color-mix(in srgb, var(--widget-glow, transparent) 46%, transparent);
    --widget-border-glow-shadow-strong: 0 0 28px color-mix(in srgb, var(--widget-glow, transparent) 58%, transparent);
    --widget-drop-shadow: {{ $widgetDropShadow($defaultTokens['page-bg'] ?? null, false) }};
    --widget-drop-shadow-strong: {{ $widgetDropShadow($defaultTokens['page-bg'] ?? null, true) }};
    --header-menu-drop-shadow: {{ $menuStripeDropShadow($defaultTokens['page-bg'] ?? null) }};
    --menu-stripe-default-surface: var(--menu-stripe-bg, color-mix(in srgb, var(--header-bg) 76%, white 24%));
    --menu-stripe-default-border: var(--menu-stripe-edge, rgb(255 255 255 / 0.12));
    --menu-stripe-default-shadow: var(--header-menu-drop-shadow);
    --menu-stripe-surface: var(--menu-stripe-default-surface);
    --menu-stripe-border: var(--menu-stripe-default-border);
    --menu-stripe-shadow: var(--menu-stripe-default-shadow);
    @if ($customMenuStripeEnabled($defaultTheme, $themePresets[$defaultTheme] ?? ['tokens' => $defaultTokens]))
    --menu-stripe-surface: var(--menu-stripe-custom-surface, var(--menu-stripe-default-surface));
    --menu-stripe-border: var(--menu-stripe-custom-border, var(--menu-stripe-default-border));
    --menu-stripe-shadow: var(--menu-stripe-custom-shadow, var(--menu-stripe-default-shadow));
    @endif
    --archive-ghost-logo-brightness: {{ $archiveGhostLogoBrightness($defaultTokens['page-bg'] ?? null) }};
    --archive-ghost-logo-opacity: {{ $archiveGhostLogoOpacity($defaultTokens['page-bg'] ?? null) }};
    --archive-ghost-logo-tint-rgb: {{ $archiveGhostLogoTintRgb($defaultTokens['header-bg'] ?? $defaultTokens['page-bg'] ?? null) }};
    --content-scrollbar-thumb: {{ $contentScrollbarThumb($defaultTokens['page-bg'] ?? null) }};
}

@foreach ($themePresets as $themeName => $theme)
    @if ($themeName === $defaultTheme)
        @continue
    @endif
[data-theme='{{ $themeName }}'] {
    @foreach (($theme['tokens'] ?? []) as $token => $value)
    --{{ $token }}: {{ $value }};
    @endforeach
    --logo-tint-rgb: {{ $logoTintRgb(($theme['tokens']['page-bg'] ?? $theme['tokens']['header-bg'] ?? null)) }};
    --logo-tint-opacity: {{ $logoTintOpacity($themeName, $defaultTheme) }};
    --layout-editor-grid-line: {{ $layoutEditorGridLine(($theme['tokens']['page-bg'] ?? null)) }};
    --widget-border-glow-shadow: 0 0 18px color-mix(in srgb, var(--widget-glow, transparent) 46%, transparent);
    --widget-border-glow-shadow-strong: 0 0 28px color-mix(in srgb, var(--widget-glow, transparent) 58%, transparent);
    --widget-drop-shadow: {{ $widgetDropShadow(($theme['tokens']['page-bg'] ?? null), false) }};
    --widget-drop-shadow-strong: {{ $widgetDropShadow(($theme['tokens']['page-bg'] ?? null), true) }};
    --header-menu-drop-shadow: {{ $menuStripeDropShadow(($theme['tokens']['page-bg'] ?? null) ) }};
    --menu-stripe-default-surface: var(--menu-stripe-bg, color-mix(in srgb, var(--header-bg) 76%, white 24%));
    --menu-stripe-default-border: var(--menu-stripe-edge, rgb(255 255 255 / 0.12));
    --menu-stripe-default-shadow: var(--header-menu-drop-shadow);
    --menu-stripe-surface: var(--menu-stripe-default-surface);
    --menu-stripe-border: var(--menu-stripe-default-border);
    --menu-stripe-shadow: var(--menu-stripe-default-shadow);
    @if ($customMenuStripeEnabled($themeName, $theme))
    --menu-stripe-surface: var(--menu-stripe-custom-surface, var(--menu-stripe-default-surface));
    --menu-stripe-border: var(--menu-stripe-custom-border, var(--menu-stripe-default-border));
    --menu-stripe-shadow: var(--menu-stripe-custom-shadow, var(--menu-stripe-default-shadow));
    @endif
    --archive-ghost-logo-brightness: {{ $archiveGhostLogoBrightness(($theme['tokens']['page-bg'] ?? null)) }};
    --archive-ghost-logo-opacity: {{ $archiveGhostLogoOpacity(($theme['tokens']['page-bg'] ?? null)) }};
    --archive-ghost-logo-tint-rgb: {{ $archiveGhostLogoTintRgb(($theme['tokens']['header-bg'] ?? $theme['tokens']['page-bg'] ?? null)) }};
    --content-scrollbar-thumb: {{ $contentScrollbarThumb(($theme['tokens']['page-bg'] ?? null)) }};
}

@endforeach
