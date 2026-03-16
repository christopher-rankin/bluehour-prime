@extends('layouts.app')

@section('title', 'Themes')

@section('content')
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
                    <div class="theme-editor-card-preview" style="--theme-preview-page-bg: {{ $theme->tokens['page-bg'] ?? '#111111' }}; --theme-preview-header-bg: {{ $theme->tokens['header-bg'] ?? ($theme->tokens['page-bg'] ?? '#111111') }}; --theme-preview-card: {{ $theme->tokens['card'] ?? '#222222' }}; --theme-preview-border: {{ $theme->tokens['border'] ?? '#444444' }}; --theme-preview-link: {{ $theme->tokens['link'] ?? '#88aaff' }};"></div>
                    <h3><a href="{{ route('admin.themes.edit', $theme) }}">{{ $theme->label }}</a></h3>
                    <p class="meta">Key: {{ $theme->key }}</p>
                    <p class="meta">Texture: {{ $theme->background_texture ?: 'None' }}</p>
                    <p class="meta">Background asset: {{ $theme->backgroundAsset?->label ?? 'None' }}</p>
                    <p class="meta">Status: {{ $theme->is_active ? 'Active' : 'Inactive' }}</p>
                </article>
            @endforeach
        </div>
    @endif
</section>
@endsection
