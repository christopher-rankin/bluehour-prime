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

@section('scripts')
    <script src="{{ asset('js/widget-runtime.js') }}?v={{ filemtime(public_path('js/widget-runtime.js')) }}"></script>
    <script src="{{ asset('js/home-dashboard.js') }}?v={{ filemtime(public_path('js/home-dashboard.js')) }}"></script>
@endsection
