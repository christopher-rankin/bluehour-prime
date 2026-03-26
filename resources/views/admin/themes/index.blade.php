@extends('layouts.app')

@section('title', 'Themes')

@section('content')
@php($themeService = app(\App\Services\ThemeService::class))
<section>
    <div class="section-head">
        <h1>Theme Editor</h1>
    </div>

    @if ($themes->isEmpty())
        <p>No themes are currently defined.</p>
    @else
        <div class="gallery-grid">
            @foreach ($themes as $theme)
                <article class="card theme-editor-card">
                    <div
                        class="theme-editor-card-preview"
                        style="--theme-preview-page-bg: {{ $theme->tokens['page-bg'] ?? '#111111' }}; --theme-preview-header-bg: {{ $theme->tokens['header-bg'] ?? ($theme->tokens['page-bg'] ?? '#111111') }}; --theme-preview-menu-stripe-bg: {{ $theme->tokens['menu-stripe-bg'] ?? 'color-mix(in srgb, var(--theme-preview-header-bg) 66%, white 34%)' }}; --theme-preview-menu-stripe-edge: {{ $theme->tokens['menu-stripe-edge'] ?? 'rgb(255 255 255 / 0.14)' }}; --theme-preview-card: {{ $theme->tokens['card'] ?? '#222222' }}; --theme-preview-border: {{ $theme->tokens['border'] ?? '#444444' }}; --theme-preview-link: {{ $theme->tokens['link'] ?? '#88aaff' }}; --theme-preview-ink: {{ $theme->tokens['ink'] ?? '#f3f3f3' }}; --theme-preview-muted: {{ $theme->tokens['muted'] ?? '#b9bdd0' }}; --theme-preview-accent: {{ $theme->tokens['accent'] ?? '#d6b18c' }}; --theme-preview-radius: {{ $theme->tokens['box-radius'] ?? '10px' }}; --theme-preview-widget-glow: {{ $theme->tokens['widget-glow'] ?? 'transparent' }};"
                    >
                        <img class="theme-editor-card-preview-logo" src="{{ $themeService->headerLogoUrlFor($theme->key) }}" alt="">
                        <div class="theme-editor-card-preview-header">
                            <div class="theme-editor-card-preview-stripe">
                                <span class="theme-editor-card-preview-menu-line"></span>
                            </div>
                        </div>
                        <div class="theme-editor-card-preview-content">
                            <div class="theme-editor-card-preview-widget">
                                <div class="theme-editor-card-preview-widget-head"></div>
                                <div class="theme-editor-card-preview-widget-body">
                                    <span class="theme-editor-card-preview-text-line theme-editor-card-preview-text-line--strong"></span>
                                    <span class="theme-editor-card-preview-text-line"></span>
                                    <span class="theme-editor-card-preview-text-line theme-editor-card-preview-text-line--short"></span>
                                </div>
                            </div>
                            <div class="theme-editor-card-preview-widget theme-editor-card-preview-widget--secondary">
                                <div class="theme-editor-card-preview-widget-head"></div>
                                <div class="theme-editor-card-preview-widget-body">
                                    <span class="theme-editor-card-preview-text-line theme-editor-card-preview-text-line--mid"></span>
                                    <span class="theme-editor-card-preview-text-line theme-editor-card-preview-text-line--short"></span>
                                </div>
                            </div>
                        </div>
                        <div class="theme-editor-card-preview-footer">
                            <span class="theme-editor-card-preview-footer-line"></span>
                        </div>
                    </div>
                    <h3><a href="{{ route('admin.themes.edit', $theme) }}">{{ $theme->label }}</a></h3>
                    <p class="meta">Key: {{ $theme->key }}</p>
                    <p class="meta">Texture: {{ $theme->background_texture ?: 'None' }}</p>
                    <p class="meta">Background asset: {{ $theme->backgroundAsset?->label ?? 'None' }}</p>
                    <p class="meta">Logo image set: {{ $theme->themeImages->count() }}/{{ count(\App\Models\ThemeImage::requiredVariantKeys()) }}</p>
                    <p class="meta">Status: {{ $theme->is_active ? 'Active' : 'Inactive' }}</p>
                </article>
            @endforeach
        </div>
    @endif
</section>
@endsection
