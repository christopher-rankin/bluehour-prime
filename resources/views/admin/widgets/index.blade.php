@extends('layouts.app')

@section('title', 'Dashboard Widgets')

@section('content')
<section>
    <div class="section-head">
        <h1>Dashboard Widgets</h1>
    </div>

    <p class="meta">Choose which widgets are allowed on each configurable page.</p>

    <form method="post" action="{{ route('admin.widgets.update') }}" class="stack-form">
        @csrf
        @method('PUT')

        <table>
            <thead>
                <tr>
                    <th>Widget</th>
                    @foreach ($pages as $pageKey => $page)
                        <th>{{ $page['label'] }}</th>
                    @endforeach
                </tr>
            </thead>
            <tbody>
                @foreach ($widgets as $widgetType => $widget)
                    <tr>
                        <td>
                            <strong>{{ $widget['title'] }}</strong>
                            <div class="meta">{{ $widgetType }}</div>
                        </td>
                        @foreach ($pages as $pageKey => $page)
                            <td>
                                <label>
                                    <input
                                        type="checkbox"
                                        name="enabled_widgets[{{ $pageKey }}][]"
                                        value="{{ $widgetType }}"
                                        @checked(in_array($widgetType, $assignments[$pageKey] ?? [], true))
                                    >
                                    Enabled
                                </label>
                            </td>
                        @endforeach
                    </tr>
                @endforeach
            </tbody>
        </table>

        <button type="submit">Save Widget Availability</button>
    </form>
</section>
@endsection
