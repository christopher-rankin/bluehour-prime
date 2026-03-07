@php
    $liveStatsUrl = $liveStatsUrl ?? null;
@endphp
<div
    class="archive-stats-inline"
    aria-label="Archive statistics"
    @if ($liveStatsUrl)
        data-live-stats-url="{{ $liveStatsUrl }}"
    @endif
>
    <span class="archive-stats-inline-item"><span class="stats-key">Last Login</span><span class="stats-value" data-stats-field="last_login_text">{{ $archiveStats['last_login_text'] }}</span></span>
    <span class="archive-stats-inline-item"><span class="stats-key">Galleries</span><span class="stats-value" data-stats-field="accessible_gallery_count_text">{{ number_format($archiveStats['accessible_gallery_count']) }}</span></span>
    <span class="archive-stats-inline-item"><span class="stats-key">Images</span><span class="stats-value" data-stats-field="accessible_image_count_text">{{ number_format($archiveStats['accessible_image_count']) }}</span></span>
</div>
