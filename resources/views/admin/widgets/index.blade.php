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

    <p class="meta">Choose which widgets are allowed on each configurable page.</p>

    <form method="post" action="{{ route('admin.widgets.update') }}" class="stack-form" id="admin-widget-availability-form">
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

            const checkboxSelector = 'input[type="checkbox"][name^="enabled_widgets["]';

            function currentState() {
                return Array.from(form.querySelectorAll(checkboxSelector))
                    .map(function (input) {
                        return input.name + ':' + input.value + ':' + (input.checked ? '1' : '0');
                    })
                    .join('|');
            }

            const initialState = currentState();

            function syncSaveState() {
                saveButton.disabled = currentState() === initialState;
            }

            form.querySelectorAll(checkboxSelector).forEach(function (input) {
                input.addEventListener('change', syncSaveState);
            });

            form.addEventListener('submit', function () {
                saveButton.disabled = true;
            });

            syncSaveState();
        }());
    </script>
@endsection
