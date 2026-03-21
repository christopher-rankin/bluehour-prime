<div class="archive-selector-widget" data-page-widget="archive-selector">
    <div class="archive-selector-toolbar">
        <label class="archive-selector-filter">
            <span class="meta">Filter Archives</span>
            <input type="search" placeholder="Search archives" data-archive-selector-filter>
        </label>
        <button type="button" class="archive-selector-clear" data-archive-selector-clear>All Images</button>
    </div>

    @if ($archives->isEmpty())
        <p class="archive-selector-empty">No archives are available yet.</p>
    @else
        <div class="archive-selector-list" data-archive-selector-list>
            @foreach ($archives as $archive)
                <button
                    type="button"
                    class="archive-selector-item"
                    data-archive-selector-item
                    data-archive-id="{{ $archive['id'] }}"
                    data-archive-title="{{ $archive['title'] }}"
                    title="{{ $archive['tooltip'] }}"
                >
                    <span class="archive-selector-thumb">
                        @if (!empty($archive['preview_url']))
                            <img src="{{ $archive['preview_url'] }}" alt="{{ $archive['title'] }} preview">
                        @else
                            @include('partials.archive-ghost-thumb', ['class' => 'archive-ghost-thumb archive-ghost-thumb--selector'])
                        @endif
                    </span>
                    <span class="archive-selector-copy">
                        <span class="archive-selector-name">{{ $archive['title'] }}</span>
                        <span class="meta">{{ $archive['image_count'] }} image{{ $archive['image_count'] === 1 ? '' : 's' }}</span>
                        <span class="meta">{{ $archive['visibility_label'] }}</span>
                    </span>
                </button>
            @endforeach
        </div>
    @endif
</div>
