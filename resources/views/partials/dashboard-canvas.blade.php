@php
    $settingsWidgetTypes = collect($dashboardSettingsWidgetTypes ?? [])->values()->all();
    $refreshWidgetTypes = collect($dashboardRefreshWidgetTypes ?? [])->values()->all();
    $copyWidgetTypes = ['debug_shared_context', 'debug_recent_events', 'debug_registered_widgets'];
@endphp

<section class="dashboard-shell is-view-mode">
    <div class="dashboard-toolbar" id="dashboard-toolbar">
        <label for="dashboard-widget-type" class="meta">Add Widget</label>
        <select id="dashboard-widget-type">
            @foreach ($dashboardWidgetOptions as $option)
                <option value="{{ $option['type'] }}">{{ $option['label'] }}</option>
            @endforeach
        </select>
        <button id="dashboard-add-widget" type="button">Add Widget</button>
        <button id="dashboard-reset-layout" type="button" class="dashboard-reset-btn">Reset Layout</button>
        <p class="meta dashboard-toolbar-status" id="dashboard-toolbar-status" aria-live="polite"></p>
    </div>

    <div
        id="dashboard-grid"
        class="dashboard-grid"
        data-columns="48"
        data-row-height="7"
        data-grid-gap="6"
        data-grid-version="3"
        data-page-id="{{ $dashboardPageId ?? '' }}"
        data-layout-id="{{ $dashboardLayoutId ?? '' }}"
        data-page-context='@json($dashboardPageContext ?? [])'
        data-event-catalog='@json($dashboardEventCatalog ?? [])'
        data-workspaces='@json($dashboardWorkspaces ?? [])'
        data-active-workspace-id="{{ $dashboardActiveWorkspaceId ?? '' }}"
        data-workspace-save-url="{{ $workspaceSaveUrl ?? '' }}"
        data-workspace-activate-base-url="{{ $workspaceActivateBaseUrl ?? '' }}"
        data-workspace-context-save-url="{{ $workspaceContextSaveUrl ?? '' }}"
        data-storage-key="bluehour-atlas-dashboard-{{ auth()->id() ?? 'guest' }}-{{ $dashboardStorageKeySuffix }}"
        data-default-layout='@json($dashboardDefaultLayout)'
        data-initial-layout='@json($dashboardLayout)'
        data-widget-meta='@json($dashboardWidgetMeta)'
        data-widget-preferences='@json($widgetPreferences)'
        data-widget-card-styles='@json($widgetCardStyles)'
        data-available-widget-types='@json($dashboardAvailableWidgetTypes)'
        data-single-instance-messages='@json($singleInstanceWidgetMessages)'
        data-viewable-galleries='@json($viewableGalleries)'
        data-layout-save-url="{{ $layoutSaveUrl }}"
        data-widget-refresh-base-url="{{ $widgetRefreshBaseUrl }}"
        data-widget-instance-base-url="{{ $widgetInstanceBaseUrl }}"
        data-widget-settings-base-url="{{ $widgetSettingsBaseUrl }}"
        data-csrf-token="{{ csrf_token() }}"
    >
        @foreach ($dashboardLayout as $widget)
            @php
                $widgetType = $widget['type'];
                $widgetTitle = $dashboardWidgetTitles[$widget['id'] ?? ''] ?? ($dashboardWidgetMeta[$widgetType]['title'] ?? 'Widget');
            @endphp
            <article
                class="dash-widget"
                data-widget-id="{{ $widget['id'] ?? '' }}"
                data-widget-type="{{ $widgetType }}"
                data-widget-height="{{ $widget['h'] ?? 16 }}"
                style="grid-column: {{ ($widget['x'] ?? 0) + 1 }} / span {{ $widget['w'] ?? 24 }}; grid-row: {{ ($widget['y'] ?? 0) + 1 }} / span {{ $widget['h'] ?? 16 }};"
            >
                <header class="dash-widget-header">
                    <div class="dash-widget-header-main">
                        <h3 class="dash-widget-title">{{ $widgetTitle }}</h3>
                        @if ($widgetType === 'quick_upload')
                            <div class="dash-widget-header-progress" data-quick-upload-progress hidden aria-hidden="true">
                                <span class="dash-widget-header-progress-bar" data-quick-upload-progress-bar></span>
                            </div>
                        @endif
                    </div>
                    <div class="dash-widget-header-aside">
                        <span class="dash-widget-header-meta" data-widget-header-meta hidden></span>
                        @if (in_array($widgetType, $settingsWidgetTypes, true) || in_array($widgetType, $copyWidgetTypes, true))
                            <div class="dash-widget-tools">
                                @if (in_array($widgetType, $refreshWidgetTypes, true))
                                    <button
                                        type="button"
                                        class="dash-widget-gear"
                                        data-widget-refresh-button
                                        aria-label="Refresh {{ $widgetTitle }}"
                                        title="Refresh"
                                    >&#8635;</button>
                                @endif
                                @if (in_array($widgetType, $copyWidgetTypes, true))
                                    <button
                                        type="button"
                                        class="dash-widget-gear"
                                        data-widget-copy-button
                                        aria-label="Copy {{ $widgetTitle }} widget contents"
                                        title="Copy contents"
                                    >
                                        <span class="dash-widget-copy-icon-stack" aria-hidden="true">
                                            <span class="dash-widget-copy-icon dash-widget-copy-icon--copy" data-widget-copy-icon-copy>&#10697;</span>
                                            <span class="dash-widget-copy-icon dash-widget-copy-icon--check" data-widget-copy-icon-check>&#10003;</span>
                                        </span>
                                    </button>
                                @endif
                                @if ($widgetType === 'archive_selector')
                                    <button
                                        type="button"
                                        class="dash-widget-gear"
                                        data-archive-selector-search-clear
                                        aria-label="Clear current search"
                                        title="Clear current search"
                                        hidden
                                    >
                                        <svg class="dash-widget-clear-search-icon" viewBox="0 0 24 24" aria-hidden="true" focusable="false">
                                            <path d="M9 7.5h8.5a1.5 1.5 0 0 1 1.2 2.4l-3.6 4.8a1.5 1.5 0 0 1-1.2.6H5.5a1.5 1.5 0 0 1-1.2-2.4l3.5-4.8A1.5 1.5 0 0 1 9 7.5Z"></path>
                                            <path d="M14.5 9.5l-3.5 3.5"></path>
                                            <path d="M11 9.5l3.5 3.5"></path>
                                        </svg>
                                    </button>
                                    <button
                                        type="button"
                                        class="dash-widget-gear"
                                        data-archive-selector-search-open
                                        aria-label="Search archives"
                                        aria-haspopup="dialog"
                                        aria-expanded="false"
                                        title="Search archives"
                                    >
                                        <svg class="dash-widget-search-icon" viewBox="0 0 24 24" aria-hidden="true" focusable="false">
                                            <circle cx="11" cy="11" r="6.5"></circle>
                                            <path d="M16 16l4.5 4.5"></path>
                                        </svg>
                                    </button>
                                    <button
                                        type="button"
                                        class="dash-widget-gear"
                                        data-archive-selector-maximize-toggle
                                        aria-label="Maximize widget"
                                        aria-pressed="false"
                                        title="Maximize widget"
                                    >
                                        <svg class="dash-widget-maximize-icon" viewBox="0 0 24 24" aria-hidden="true" focusable="false">
                                            <path d="M9.5 9.5 4.5 4.5"></path>
                                            <path d="M4.5 8.5v-4h4"></path>
                                            <path d="M14.5 9.5 19.5 4.5"></path>
                                            <path d="M15.5 4.5h4v4"></path>
                                            <path d="M9.5 14.5 4.5 19.5"></path>
                                            <path d="M4.5 15.5v4h4"></path>
                                            <path d="M14.5 14.5 19.5 19.5"></path>
                                            <path d="M15.5 19.5h4v-4"></path>
                                        </svg>
                                    </button>
                                @endif
                                @if ($widgetType === 'my_images_grid')
                                    <button
                                        type="button"
                                        class="dash-widget-gear"
                                        data-image-grid-maximize-toggle
                                        aria-label="Maximize widget"
                                        aria-pressed="false"
                                        title="Maximize widget"
                                    >
                                        <svg class="dash-widget-maximize-icon" viewBox="0 0 24 24" aria-hidden="true" focusable="false">
                                            <path d="M9.5 9.5 4.5 4.5"></path>
                                            <path d="M4.5 8.5v-4h4"></path>
                                            <path d="M14.5 9.5 19.5 4.5"></path>
                                            <path d="M15.5 4.5h4v4"></path>
                                            <path d="M9.5 14.5 4.5 19.5"></path>
                                            <path d="M4.5 15.5v4h4"></path>
                                            <path d="M14.5 14.5 19.5 19.5"></path>
                                            <path d="M15.5 19.5h4v-4"></path>
                                        </svg>
                                    </button>
                                @endif
                                @if ($widgetType === 'image_inspector')
                                    <button
                                        type="button"
                                        class="dash-widget-gear"
                                        data-image-inspector-maximize-toggle
                                        aria-label="Maximize widget"
                                        aria-pressed="false"
                                        title="Maximize widget"
                                    >
                                        <svg class="dash-widget-maximize-icon" viewBox="0 0 24 24" aria-hidden="true" focusable="false">
                                            <path d="M9.5 9.5 4.5 4.5"></path>
                                            <path d="M4.5 8.5v-4h4"></path>
                                            <path d="M14.5 9.5 19.5 4.5"></path>
                                            <path d="M15.5 4.5h4v4"></path>
                                            <path d="M9.5 14.5 4.5 19.5"></path>
                                            <path d="M4.5 15.5v4h4"></path>
                                            <path d="M14.5 14.5 19.5 19.5"></path>
                                            <path d="M15.5 19.5h4v-4"></path>
                                        </svg>
                                    </button>
                                @endif
                                @if (in_array($widgetType, $settingsWidgetTypes, true))
                                    <button
                                        type="button"
                                        class="dash-widget-gear"
                                        data-widget-settings-button
                                        data-widget-settings-title="{{ $widgetTitle }}"
                                        aria-label="Open {{ $widgetTitle }} widget settings"
                                        title="Adjust widget settings"
                                        aria-haspopup="dialog"
                                        aria-expanded="false"
                                    >
                                        <svg class="dash-widget-settings-icon" viewBox="0 0 24 24" aria-hidden="true" focusable="false">
                                            <path d="M12.22 2h-.44a2 2 0 0 0-2 2v.18a2 2 0 0 1-1 1.73l-.43.25a2 2 0 0 1-2 0l-.15-.09a2 2 0 0 0-2.73.73l-.22.38a2 2 0 0 0 .73 2.73l.15.09a2 2 0 0 1 1 1.73v.5a2 2 0 0 1-1 1.73l-.15.09a2 2 0 0 0-.73 2.73l.22.38a2 2 0 0 0 2.73.73l.15-.09a2 2 0 0 1 2 0l.43.25a2 2 0 0 1 1 1.73V20a2 2 0 0 0 2 2h.44a2 2 0 0 0 2-2v-.18a2 2 0 0 1 1-1.73l.43-.25a2 2 0 0 1 2 0l.15.09a2 2 0 0 0 2.73-.73l.22-.38a2 2 0 0 0-.73-2.73l-.15-.09a2 2 0 0 1-1-1.73v-.5a2 2 0 0 1 1-1.73l.15-.09a2 2 0 0 0 .73-2.73l-.22-.38a2 2 0 0 0-2.73-.73l-.15.09a2 2 0 0 1-2 0l-.43-.25a2 2 0 0 1-1-1.73V4a2 2 0 0 0-2-2Z"></path>
                                            <circle cx="12" cy="12" r="3"></circle>
                                        </svg>
                                    </button>
                                @endif
                            </div>
                        @endif
                        <div class="dash-widget-controls">
                            <button type="button" class="dash-widget-remove">Remove</button>
                        </div>
                    </div>
                </header>
                <div class="dash-widget-body" data-widget-body>
                    <div class="dash-widget-loading" data-widget-loading>
                        <span class="dash-widget-loading-label">Loading widget...</span>
                    </div>
                </div>
                <button type="button" class="dash-widget-resize dash-widget-resize-left" aria-label="Resize widget from lower left corner"></button>
                <button type="button" class="dash-widget-resize dash-widget-resize-right" aria-label="Resize widget from lower right corner"></button>
            </article>
        @endforeach
    </div>
</section>

<div class="dashboard-scroll-top-wrap" aria-hidden="true">
    <button type="button" id="dashboard-scroll-top" class="dashboard-scroll-top" aria-label="Scroll page content to top" aria-hidden="true" tabindex="-1">
        <span aria-hidden="true">&uarr;</span>
    </button>
</div>
