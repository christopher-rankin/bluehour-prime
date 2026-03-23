@extends('layouts.app')

@section('title', 'My Images')

@section('dashboard_header_actions')
    <button type="button" id="dashboard-edit-toggle" data-label-view="Edit Layout" data-label-edit="Apply">Edit Layout</button>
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
@endsection

@section('header_actions')
    <form method="get" action="{{ route('library.recycle-bin') }}" class="inline-form">
        <button type="submit" class="button-with-glyph">
            <span class="button-with-glyph-icon library-thumb-delete-icon library-thumb-delete-icon--classic" aria-hidden="true"></span>
            <span>Recycle Bin</span>
        </button>
    </form>
    <form method="get" action="{{ route('upload.create') }}" class="inline-form">
        <button type="submit">Upload Image</button>
    </form>
    <form method="post" action="{{ route('library.recycle-bin.empty') }}" class="inline-form" onsubmit="return confirm('Permanently delete all images in the Recycle Bin?');">
        @csrf
        <button type="submit">Empty Recycle Bin</button>
    </form>
@endsection

@section('footer_panel')
    @if (!empty($dashboardWorkspaceEnabled))
        <div class="footer-workspace-drawer" id="dashboard-workspace-drawer">
            <div class="footer-workspace-drawer-body">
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
                <button type="button" id="dashboard-workspace-save">Save</button>
                <button type="button" id="dashboard-workspace-save-as">Save As...</button>
                <button type="button" id="dashboard-workspace-reset" class="dashboard-reset-btn">Reset</button>
                <p class="meta dashboard-workspace-status" id="dashboard-workspace-status" aria-live="polite"></p>
            </div>
        </div>
    @endif
@endsection

@section('scripts')
    <script src="{{ asset('js/widget-runtime.js') }}?v={{ filemtime(public_path('js/widget-runtime.js')) }}"></script>
    <script src="{{ asset('js/home-dashboard.js') }}?v={{ filemtime(public_path('js/home-dashboard.js')) }}"></script>
@endsection
