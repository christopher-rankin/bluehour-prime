@extends('layouts.app')

@section('title', $archivePageTitle)

@section('header_stats')
    @isset($archiveStats)
        @include('partials.archive-stats-inline', ['archiveStats' => $archiveStats])
    @endisset
@endsection

@section('dashboard_header_actions')
    @auth
        <button type="button" id="dashboard-edit-toggle" data-label-view="Edit Layout" data-label-edit="Apply">Edit Layout</button>
        <button type="button" id="dashboard-cancel-toggle" hidden>Cancel</button>
    @endauth
@endsection

@section('content')
@auth
    @include('partials.dashboard-canvas', [
        'layoutSaveUrl' => route('galleries.layout.update'),
        'widgetRefreshBaseUrl' => url('/archives/widgets'),
        'widgetInstanceBaseUrl' => url('/archives/widget-instances'),
        'widgetSettingsBaseUrl' => url('/archives/widgets'),
    ])
@else
    <section>
        @include('galleries.widgets.archive-browser', ['archiveSections' => $archiveSections])
    </section>
@endauth
@endsection

@section('header_actions')
    @auth
        <form method="get" action="{{ route('galleries.create') }}" class="inline-form">
            <button type="submit">New Archive</button>
        </form>
    @endauth
@endsection

@section('scripts')
    @auth
        <script src="{{ asset('js/home-dashboard.js') }}?v={{ filemtime(public_path('js/home-dashboard.js')) }}"></script>
    @endauth
@endsection
