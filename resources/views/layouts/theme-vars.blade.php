@php
    $themePresets = app(\App\Services\ThemeService::class)->options();
    $defaultTheme = app(\App\Services\ThemeService::class)->defaultThemeKey();
    $defaultTokens = $themePresets[$defaultTheme]['tokens'] ?? [];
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
    $logoTintOpacity = static function (string $themeName, string $defaultThemeName): string {
        return $themeName === $defaultThemeName ? '0' : '0.12';
    };
@endphp
:root,
[data-theme='{{ $defaultTheme }}'] {
@foreach ($defaultTokens as $token => $value)
    --{{ $token }}: {{ $value }};
@endforeach
    --logo-tint-rgb: {{ $logoTintRgb($defaultTokens['page-bg'] ?? $defaultTokens['header-bg'] ?? null) }};
    --logo-tint-opacity: {{ $logoTintOpacity($defaultTheme, $defaultTheme) }};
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
}

@endforeach
