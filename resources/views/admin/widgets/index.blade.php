@extends('layouts.app')

@section('title', 'Dashboard Widgets')

@section('header_actions')
    <button
        type="submit"
        form="admin-widget-availability-form"
        id="admin-widget-availability-save"
        disabled
    >Save</button>
@endsection

@section('content')
<section>
    <div class="section-head">
        <h1>Dashboard Widgets</h1>
    </div>

    <p class="meta">Customize widget display settings and choose which widgets are allowed on each configurable page.</p>

    <form method="post" action="{{ route('admin.widgets.update') }}" class="stack-form" id="admin-widget-availability-form">
        @csrf
        @method('PUT')

        <div class="panel">
            <div class="section-head">
                <h2>Widget Settings</h2>
            </div>
            <p class="meta">Set a custom display title for any widget. If left blank, the default title is used.</p>

            <table>
                <thead>
                    <tr>
                        <th>Widget</th>
                        <th>Custom Display Title</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach ($widgets as $widget)
                        <tr>
                            <td>
                                <strong>{{ $widget['default_title'] }}</strong>
                                <div class="meta">Current display name: {{ $widget['title'] }}</div>
                            </td>
                            <td>
                                <label class="sr-only" for="custom-title-{{ $widget['type'] }}">Custom title for {{ $widget['default_title'] }}</label>
                                <input
                                    id="custom-title-{{ $widget['type'] }}"
                                    type="text"
                                    name="custom_titles[{{ $widget['type'] }}]"
                                    maxlength="120"
                                    value="{{ $widget['custom_title'] ?? '' }}"
                                    placeholder="{{ $widget['default_title'] }}"
                                >
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>

        <div class="panel">
            <div class="section-head">
                <h2>Page Availability</h2>
            </div>
            <p class="meta">Choose which widgets can be added to each configurable page.</p>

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
                    @foreach ($widgets as $widget)
                        <tr>
                            <td>
                                <strong>{{ $widget['title'] }}</strong>
                                @if (!empty($widget['custom_title']))
                                    <div class="meta">Default: {{ $widget['default_title'] }}</div>
                                @endif
                            </td>
                            @foreach ($pages as $pageKey => $page)
                                <td>
                                    <label>
                                        <input
                                            type="checkbox"
                                            name="enabled_widgets[{{ $pageKey }}][]"
                                            value="{{ $widget['type'] }}"
                                            @checked(in_array($widget['type'], $assignments[$pageKey] ?? [], true))
                                        >
                                        Enabled
                                    </label>
                                </td>
                            @endforeach
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>

    </form>
</section>
@endsection

@section('scripts')
    <script>
        (function () {
            const form = document.getElementById('admin-widget-availability-form');
            const saveButton = document.getElementById('admin-widget-availability-save');

            if (!form || !saveButton) {
                return;
            }

            const trackedFieldSelector = [
                'input[type="checkbox"][name^="enabled_widgets["]',
                'input[type="text"][name^="custom_titles["]',
            ].join(', ');

            function currentState() {
                return Array.from(form.querySelectorAll(trackedFieldSelector))
                    .map(function (input) {
                        if (input.type === 'checkbox') {
                            return input.name + ':' + input.value + ':' + (input.checked ? '1' : '0');
                        }

                        return input.name + ':' + (input.value || '');
                    })
                    .join('|');
            }

            const initialState = currentState();

            function syncSaveState() {
                saveButton.disabled = currentState() === initialState;
            }

            form.querySelectorAll(trackedFieldSelector).forEach(function (input) {
                input.addEventListener(input.type === 'checkbox' ? 'change' : 'input', syncSaveState);
            });

            form.addEventListener('submit', function () {
                saveButton.disabled = true;
            });

            syncSaveState();
        }());
    </script>
@endsection
