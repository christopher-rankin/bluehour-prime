@extends('layouts.app')

@section('title', $archivePageTitle)

@section('header_stats')
    @include('partials.archive-stats-inline', ['archiveStats' => $archiveStats])
@endsection

@section('content')
<section>
    @foreach ($archiveSections as $section)
        <div class="archive-section">
            @if ($loop->first)
                <h1>{{ $section['title'] }}</h1>
            @else
                <h2>{{ $section['title'] }}</h2>
            @endif

            @if ($section['galleries']->isEmpty())
                <p>{{ $section['empty_message'] }}</p>
            @else
                <div class="archive-tree">
                    @foreach ($section['galleries'] as $gallery)
                        @include('galleries._tree-node', ['gallery' => $gallery, 'depth' => 0])
                    @endforeach
                </div>
            @endif
        </div>
    @endforeach
</section>
@endsection

@section('header_actions')
    <form method="get" action="{{ route('galleries.create') }}" class="inline-form">
        <button type="submit">New Archive</button>
    </form>
@endsection
