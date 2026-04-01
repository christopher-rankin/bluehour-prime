<div class="archive-selector-widget" data-page-widget="archive-selector">
    @if ($archives->isEmpty())
        <p class="archive-selector-empty">No archives are available yet.</p>
    @else
        <div class="archive-selector-active-searches" data-archive-active-searches hidden>
            <template data-archive-search-pill-template>
                <button type="button" class="archive-selector-search-pill" data-archive-search-clear="title">
                    <span data-archive-search-pill-label></span>
                    <span class="archive-selector-search-pill-clear" aria-hidden="true">&times;</span>
                </button>
            </template>
        </div>
        <p class="archive-selector-empty" data-archive-selector-no-results hidden>No archives match the current archive search.</p>
        <div class="archive-selector-list" data-archive-selector-list>
            @foreach ($archives as $archive)
                <button
                    type="button"
                    class="archive-selector-item"
                    data-archive-selector-item
                    data-archive-id="{{ $archive['id'] }}"
                    data-archive-title="{{ $archive['title'] }}"
                    data-archive-visibility="{{ $archive['visibility'] }}"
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

        <div class="widget-modal archive-search-modal" data-archive-search-modal hidden>
            <form class="widget-modal-card archive-search-modal-card" data-archive-search-form role="dialog" aria-modal="true" aria-label="Search Archives">
                <div class="widget-modal-header archive-search-modal-header">
                    <h3 class="widget-modal-title archive-search-modal-title">Search Archives...</h3>
                    <button type="button" class="widget-modal-close archive-search-modal-close" data-archive-search-close aria-label="Close archive search" title="Close archive search">&times;</button>
                </div>
                <div class="widget-modal-body archive-search-modal-body">
                <div class="archive-search-modal-field">
                    <div class="archive-search-modal-filter-builder">
                        <div class="archive-search-modal-filter-rows" data-archive-search-title-rows></div>
                        <template data-archive-search-title-row-template>
                            <div class="archive-search-modal-filter-row" data-archive-search-row>
                                <div class="archive-search-modal-filter-prefix">
                                    <span class="archive-search-modal-field-label" data-archive-search-title-label>Archive Title</span>
                                    <fieldset class="archive-search-modal-joiner-group" data-archive-search-joiner-group aria-label="Join title filters">
                                        <label class="archive-search-modal-joiner-option">
                                            <input type="radio" name="" value="and" data-archive-search-joiner>
                                            <span>and</span>
                                        </label>
                                        <label class="archive-search-modal-joiner-option">
                                            <input type="radio" name="" value="or" data-archive-search-joiner>
                                            <span>or</span>
                                        </label>
                                    </fieldset>
                                </div>
                                <input type="search" name="title" data-archive-search-title autocomplete="off" aria-label="Archive title filter">
                                <div class="archive-search-modal-row-actions">
                                    <button type="button" class="archive-search-modal-row-add" data-archive-search-add-row aria-label="Add title filter">+</button>
                                    <button type="button" class="archive-search-modal-row-remove" data-archive-search-remove-row aria-label="Remove title filter">&times;</button>
                                </div>
                            </div>
                        </template>
                    </div>
                </div>
                <div class="archive-search-modal-field archive-search-modal-scope" data-archive-search-scope-field>
                    <span class="archive-search-modal-scope-label">Search Scope</span>
                    <div class="archive-search-modal-scope-options">
                        <label class="archive-search-modal-scope-option">
                            <input type="radio" name="archive-search-scope" value="all" data-archive-search-scope checked>
                            <span>All</span>
                        </label>
                        <label class="archive-search-modal-scope-option">
                            <input type="radio" name="archive-search-scope" value="public" data-archive-search-scope>
                            <span>Public</span>
                        </label>
                        <label class="archive-search-modal-scope-option">
                            <input type="radio" name="archive-search-scope" value="private" data-archive-search-scope>
                            <span>Private</span>
                        </label>
                    </div>
                </div>
                </div>
                <div class="widget-modal-actions archive-search-modal-actions">
                    <button type="submit" class="widget-modal-action archive-search-modal-submit">Search</button>
                    <button type="button" class="widget-modal-cancel archive-search-modal-cancel" data-archive-search-cancel>Cancel</button>
                </div>
            </form>
        </div>
    @endif
</div>
