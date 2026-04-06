@extends('layouts.app')

@section('title', 'My Images')

@section('dashboard_header_actions')
    <button type="button" id="dashboard-edit-toggle" data-label-view="Edit Layout" data-label-edit="Apply" class="button-with-glyph">
        <svg class="button-with-glyph-svg button-with-glyph-svg--filled" viewBox="0 0 24 24" aria-hidden="true" focusable="false">
            <rect x="4" y="4" width="6" height="6" rx="1.25"></rect>
            <rect x="14" y="4" width="6" height="6" rx="1.25"></rect>
            <rect x="4" y="14" width="6" height="6" rx="1.25"></rect>
            <rect x="14" y="14" width="6" height="6" rx="1.25"></rect>
        </svg>
        <span data-button-label>Edit Layout</span>
    </button>
    <button type="button" id="dashboard-cancel-toggle" hidden>Cancel</button>
@endsection

@section('header_stats')
    @include('partials.archive-stats-inline', ['archiveStats' => $archiveStats])
@endsection

@section('content')
    @include('partials.dashboard-canvas', [
        'layoutSaveUrl' => route('library.layout.update'),
        'widgetRefreshBaseUrl' => url('/library/widgets'),
        'widgetInstanceBaseUrl' => url('/library/widget-instances'),
        'widgetSettingsBaseUrl' => url('/library/widgets'),
        'workspaceSaveUrl' => route('library.workspaces.store'),
        'workspaceActivateBaseUrl' => url('/library/workspaces'),
        'workspaceContextSaveUrl' => route('library.workspaces.context'),
    ])

    <div
        class="workspace-save-as-modal"
        id="dashboard-workspace-save-as-modal"
        hidden
        role="dialog"
        aria-modal="true"
        aria-labelledby="dashboard-workspace-save-as-title"
    >
        <div class="workspace-save-as-modal-card">
            <h2 class="workspace-save-as-modal-title" id="dashboard-workspace-save-as-title">Save Workspace As</h2>
            <label for="dashboard-workspace-save-as-name" class="meta">Workspace Name</label>
            <input
                type="text"
                id="dashboard-workspace-save-as-name"
                maxlength="120"
                placeholder="Enter workspace name"
            >
            <p class="meta workspace-save-as-modal-status" id="dashboard-workspace-save-as-status" aria-live="polite"></p>
            <div class="workspace-save-as-modal-actions">
                <button type="button" id="dashboard-workspace-save-as-confirm">Save As...</button>
                <button type="button" id="dashboard-workspace-save-as-cancel" class="dashboard-reset-btn">Cancel</button>
            </div>
        </div>
    </div>
@endsection

@section('header_actions')
    <form method="get" action="{{ route('upload.create') }}" class="inline-form">
        <button type="submit" class="button-with-glyph">
            <svg class="button-with-glyph-svg" viewBox="0 0 24 24" aria-hidden="true" focusable="false">
                <rect x="3" y="5" width="13" height="11" rx="2"></rect>
                <path d="M5.5 14l3.2-3.2 2.8 2.4 2.5-3 2 2.8"></path>
                <circle cx="8" cy="8.5" r="1.2"></circle>
                <path d="M18.5 9v10"></path>
                <path d="M13.5 14h10"></path>
            </svg>
            <span>Upload Image</span>
        </button>
    </form>
    <form method="get" action="{{ route('library.recycle-bin') }}" class="inline-form">
        <button type="submit" class="button-with-glyph">
            <span class="button-with-glyph-icon library-thumb-delete-icon library-thumb-delete-icon--classic" aria-hidden="true"></span>
            <span>Recycle Bin</span>
        </button>
    </form>
    <form method="post" action="{{ route('library.recycle-bin.empty') }}" class="inline-form" onsubmit="return confirm('Permanently delete all images in the Recycle Bin?');">
        @csrf
        <button type="submit" class="button-with-glyph">
            <svg class="button-with-glyph-svg" viewBox="0 0 24 24" aria-hidden="true" focusable="false">
                <path d="M8 4.5h8l1 2H20"></path>
                <path d="M6.5 8.5h11"></path>
                <path d="M8 8.5l1 10h6l1-10"></path>
                <path d="M6.5 18.5l11-11"></path>
            </svg>
            <span>Empty Recycle Bin</span>
        </button>
    </form>
@endsection

@section('footer_panel')
    @if (!empty($dashboardWorkspaceEnabled))
        <div class="footer-workspace-drawer footer-workspace-drawer--view-mode-accessible" id="dashboard-workspace-drawer" data-workspace-view-mode-accessible="true">
            <div class="footer-workspace-drawer-body">
                <label for="dashboard-workspace-select" class="meta">Workspace</label>
                <select id="dashboard-workspace-select">
                    <option value="">Current Desktop</option>
                    @foreach (($dashboardWorkspaces ?? []) as $workspace)
                        <option value="{{ $workspace['id'] }}" @selected(($dashboardActiveWorkspaceId ?? null) === $workspace['id'])>{{ $workspace['name'] }}</option>
                    @endforeach
                </select>
                <button type="button" id="dashboard-workspace-save" data-workspace-edit-only hidden>Save</button>
                <button type="button" id="dashboard-workspace-save-as" data-workspace-edit-only hidden>Save As...</button>
                <button type="button" id="dashboard-workspace-reset" class="dashboard-reset-btn" data-workspace-edit-only hidden>Reset</button>
                <p class="meta dashboard-workspace-status" id="dashboard-workspace-status" aria-live="polite"></p>
            </div>
        </div>
    @endif
@endsection

@section('scripts')
    <script src="{{ asset('js/widget-runtime.js') }}?v={{ config('app.asset_version') }}"></script>
    <script src="{{ asset('js/home-dashboard.js') }}?v={{ config('app.asset_version') }}"></script>
@endsection
