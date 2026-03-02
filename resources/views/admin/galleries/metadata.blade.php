@extends('layouts.app')

@section('title', 'Metadata Config')

@section('content')
<section>
    <h1>Metadata Display for {{ $gallery->title }}</h1>

    <form method="post" action="{{ route('admin.galleries.metadata.update', $gallery) }}" class="stack-form">
        @csrf

        <table>
            <thead>
                <tr>
                    <th>Enabled</th>
                    <th>Field Key</th>
                    <th>Label</th>
                    <th>Sort</th>
                </tr>
            </thead>
            <tbody>
                @foreach ($fieldChoices as $key => $defaultLabel)
                    @php $row = $existingByKey[$key] ?? null; @endphp
                    <tr>
                        <td>
                            <input type="checkbox" name="enabled[{{ $key }}]" @checked(($row?->is_enabled) ?? false)>
                        </td>
                        <td>
                            {{ $key }}
                            <input type="hidden" name="field_keys[]" value="{{ $key }}">
                        </td>
                        <td>
                            <input type="text" name="labels[{{ $key }}]" value="{{ $row?->display_label ?? $defaultLabel }}">
                        </td>
                        <td>
                            <input type="number" name="sorts[{{ $key }}]" value="{{ $row?->sort_order ?? 0 }}">
                        </td>
                    </tr>
                @endforeach
            </tbody>
        </table>

        <fieldset>
            <legend>Add custom metadata field</legend>
            <label>Field key
                <input type="text" name="new_field_key">
            </label>
            <label>Display label
                <input type="text" name="new_field_label">
            </label>
        </fieldset>

        <button type="submit">Save Metadata Settings</button>
    </form>
</section>
@endsection
