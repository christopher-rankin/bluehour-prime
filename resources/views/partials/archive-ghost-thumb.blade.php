@php
    $class = trim((string) ($class ?? ''));
    $logoClass = trim((string) ($logoClass ?? ''));
@endphp

<span class="archive-ghost-thumb{{ $class !== '' ? ' '.$class : '' }}" aria-hidden="true">
    <span class="archive-ghost-thumb-logo-wrap">
        <img
            class="archive-ghost-thumb-logo{{ $logoClass !== '' ? ' '.$logoClass : '' }}"
            src="{{ asset('images/bluehour_atlas_icon/bluehour_atlas_256.png') }}"
            alt=""
        >
    </span>
</span>
