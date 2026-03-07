@extends('layouts.app')

@section('title', 'Gallery Metadata')

@section('content')
<section>
    <h1>Gallery Metadata Configuration</h1>

    @if ($galleries->isEmpty())
        <p>No galleries found.</p>
    @else
        <table>
            <thead>
                <tr>
                    <th>Title</th>
                    <th>Visibility</th>
                    <th>Owner</th>
                    <th>Actions</th>
                </tr>
            </thead>
            <tbody>
                @foreach ($galleries as $gallery)
                    <tr>
                        <td>{{ $gallery->title }}</td>
                        <td>{{ $gallery->visibilityLabel() }}</td>
                        <td>{{ $gallery->owner?->display_name ?? '-' }}</td>
                        <td><a href="{{ route('admin.galleries.metadata.edit', $gallery) }}">Configure Metadata</a></td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    @endif
</section>
@endsection
