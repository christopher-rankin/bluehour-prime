@php
    $class = trim((string) ($class ?? ''));
    $logoClass = trim((string) ($logoClass ?? ''));
@endphp

<span class="archive-ghost-thumb{{ $class !== '' ? ' '.$class : '' }}" aria-hidden="true">
    <img
        class="archive-ghost-thumb-logo{{ $logoClass !== '' ? ' '.$logoClass : '' }}"
        src="{{ asset('images/bluehour_atlas_icon/bluehour_atlas_icon_transparent_256.png') }}"
        alt=""
    >
    <span class="archive-ghost-thumb-tint"></span>
</span>
