@php
    $settingsWidgetTypes = collect($dashboardSettingsWidgetTypes ?? [])->values()->all();
    $refreshWidgetTypes = collect($dashboardRefreshWidgetTypes ?? [])->values()->all();
@endphp

<section class="dashboard-shell is-view-mode">
    @if (!empty($dashboardWorkspaceEnabled))
        <div class="dashboard-workspace-bar" id="dashboard-workspace-bar">
            <label for="dashboard-workspace-select" class="meta">Workspace</label>
            <select id="dashboard-workspace-select">
                <option value="">Current Desktop</option>
                @foreach (($dashboardWorkspaces ?? []) as $workspace)
                    <option value="{{ $workspace['id'] }}" @selected(($dashboardActiveWorkspaceId ?? null) === $workspace['id'])>{{ $workspace['name'] }}</option>
                @endforeach
            </select>
            <label for="dashboard-workspace-name" class="meta">Save As</label>
            <input
                type="text"
                id="dashboard-workspace-name"
                maxlength="120"
                placeholder="Enter workspace name"
                value="{{ collect($dashboardWorkspaces ?? [])->firstWhere('id', $dashboardActiveWorkspaceId ?? null)['name'] ?? '' }}"
            >
            <button type="button" id="dashboard-workspace-save">Save Workspace</button>
            <p class="meta dashboard-workspace-status" id="dashboard-workspace-status" aria-live="polite"></p>
        </div>
    @endif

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
        @foreach ($dashboardDefaultLayout as $widget)
            @php
                $widgetType = $widget['type'];
                $widgetTitle = $dashboardWidgetMeta[$widgetType]['title'] ?? 'Widget';
            @endphp
            <article class="dash-widget" data-widget-type="{{ $widgetType }}" style="grid-column: {{ ($widget['x'] ?? 0) + 1 }} / span {{ $widget['w'] ?? 24 }}; grid-row: {{ ($widget['y'] ?? 0) + 1 }} / span {{ $widget['h'] ?? 16 }};">
                <header class="dash-widget-header">
                    <h3 class="dash-widget-title">{{ $widgetTitle }}</h3>
                    @if (in_array($widgetType, $settingsWidgetTypes, true))
                        <div class="dash-widget-header-aside">
                            <div class="dash-widget-tools">
                                @if (in_array($widgetType, $refreshWidgetTypes, true))
                                    <button
                                        type="button"
                                        class="dash-widget-gear"
                                        aria-label="Refresh {{ $widgetTitle }}"
                                    >&#8635;</button>
                                @endif
                                <button
                                    type="button"
                                    class="dash-widget-gear"
                                    data-widget-settings-button
                                    data-widget-settings-title="{{ $widgetTitle }}"
                                    aria-label="Open {{ $widgetTitle }} widget settings"
                                    aria-haspopup="dialog"
                                    aria-expanded="false"
                                >&#9881;</button>
                            </div>
                        </div>
                    @endif
                </header>
                <div class="dash-widget-body">
                    @include('partials.dashboard-widget-body', [
                        'widgetType' => $widgetType,
                        'galleryUpdates' => $galleryUpdates,
                        'quickUploadDrafts' => $quickUploadDrafts,
                        'manageableGalleries' => $manageableGalleries,
                        'recentUploads' => $recentUploads,
                        'myArchives' => $myArchives,
                        'archiveSelector' => $archiveSelector,
                        'myImagesGrid' => $myImagesGrid,
                        'imageInspector' => $imageInspector,
                        'imageSearch' => $imageSearch,
                    ])
                </div>
            </article>
        @endforeach
    </div>
</section>

<div class="dashboard-scroll-top-wrap" aria-hidden="true">
    <button type="button" id="dashboard-scroll-top" class="dashboard-scroll-top" aria-label="Scroll page content to top" aria-hidden="true" tabindex="-1">
        <span aria-hidden="true">&uarr;</span>
    </button>
</div>

@foreach ($dashboardWidgetMeta as $widgetType => $widgetMeta)
    <template id="widget-template-{{ $widgetType }}">
        <div>
            @include('partials.dashboard-widget-body', [
                'widgetType' => $widgetType,
                'galleryUpdates' => $galleryUpdates,
                'quickUploadDrafts' => $quickUploadDrafts,
                'manageableGalleries' => $manageableGalleries,
                'recentUploads' => $recentUploads,
                'myArchives' => $myArchives,
                'archiveSelector' => $archiveSelector,
                'myImagesGrid' => $myImagesGrid,
                'imageInspector' => $imageInspector,
                'imageSearch' => $imageSearch,
            ])
        </div>
    </template>
@endforeach

@if (($dashboardPageId ?? null) === 'my-images')
    <details class="widget-runtime-debug" data-widget-runtime-debug hidden>
        <summary>Widget Runtime Debug</summary>
        <div class="widget-runtime-debug-grid">
            <section>
                <h4>Shared Context</h4>
                <pre data-widget-runtime-debug-context>{}</pre>
            </section>
            <section>
                <h4>Recent Events</h4>
                <pre data-widget-runtime-debug-events>[]</pre>
            </section>
            <section>
                <h4>Registered Widgets</h4>
                <pre data-widget-runtime-debug-registry>[]</pre>
            </section>
        </div>
    </details>
@endif
