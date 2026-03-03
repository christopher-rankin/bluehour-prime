@php
    $themePresets = config('themes.presets', []);
    $defaultTheme = config('themes.default', 'light');
    $defaultTokens = $themePresets[$defaultTheme]['tokens'] ?? [];
@endphp
:root,
[data-theme='{{ $defaultTheme }}'] {
@foreach ($defaultTokens as $token => $value)
    --{{ $token }}: {{ $value }};
@endforeach
}

@foreach ($themePresets as $themeName => $theme)
    @if ($themeName === $defaultTheme)
        @continue
    @endif
[data-theme='{{ $themeName }}'] {
    @foreach (($theme['tokens'] ?? []) as $token => $value)
    --{{ $token }}: {{ $value }};
    @endforeach
}

@endforeach
