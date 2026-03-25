@php
    $class = trim((string) ($class ?? ''));
    $logoClass = trim((string) ($logoClass ?? ''));
    $themeService = app(\App\Services\ThemeService::class);
    $activeThemeKey = auth()->check() ? auth()->user()->preferredTheme() : $themeService->defaultThemeKey();
    $logoUrl = $themeService->archivePlaceholderLogoUrlFor($activeThemeKey);
@endphp

<span class="archive-ghost-thumb{{ $class !== '' ? ' '.$class : '' }}" aria-hidden="true">
    <span class="archive-ghost-thumb-logo-wrap">
        <img
            class="archive-ghost-thumb-logo{{ $logoClass !== '' ? ' '.$logoClass : '' }}"
            src="{{ $logoUrl }}"
            alt=""
        >
    </span>
</span>
