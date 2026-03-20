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
    ])
@endsection

@section('header_actions')
    <form method="get" action="{{ route('library.recycle-bin') }}" class="inline-form">
        <button type="submit">Recycle Bin</button>
    </form>
    <form method="get" action="{{ route('upload.create') }}" class="inline-form">
        <button type="submit">Upload Image</button>
    </form>
    <form method="post" action="{{ route('library.recycle-bin.empty') }}" class="inline-form" onsubmit="return confirm('Permanently delete all images in the Recycle Bin?');">
        @csrf
        <button type="submit">Empty Recycle Bin</button>
    </form>
    @if (auth()->user()->isAdmin())
        <form method="get" action="{{ route('library.system-images') }}" class="inline-form">
            <button type="submit">System Images</button>
        </form>
    @endif
@endsection

@section('scripts')
    <script src="{{ asset('js/home-dashboard.js') }}?v={{ filemtime(public_path('js/home-dashboard.js')) }}"></script>
@endsection
