@extends('layouts.app')

@section('title', $gallery ? 'Edit Gallery' : 'New Gallery')

@section('content')
<section class="form-shell">
    <h1>{{ $gallery ? 'Edit Gallery' : 'Create Gallery' }}</h1>

    <form method="post" action="{{ $gallery ? route('galleries.update', $gallery) : route('galleries.store') }}" class="stack-form">
        @csrf
        @if ($gallery)
            @method('PUT')
        @endif

        <label>Title
            <input type="text" name="title" value="{{ old('title', $gallery->title ?? '') }}" required>
        </label>

        <label>Slug
            <input type="text" name="slug" value="{{ old('slug', $gallery->slug ?? '') }}">
        </label>

        <label>Description
            <textarea name="description" rows="4">{{ old('description', $gallery->description ?? '') }}</textarea>
        </label>

        <label>Visibility
            <select name="visibility">
                @php $selectedVisibility = old('visibility', $gallery->visibility ?? 'public'); @endphp
                <option value="public" @selected($selectedVisibility === 'public')>Public</option>
                <option value="restricted" @selected($selectedVisibility === 'restricted')>Restricted</option>
            </select>
        </label>

        <fieldset>
            <legend>Allowed Users (for restricted galleries)</legend>
            <div class="checkbox-grid">
                @php
                    $oldPermitted = old('permitted_user_ids');
                    $selected = is_array($oldPermitted) ? array_map('intval', $oldPermitted) : $selectedUserIds;
                @endphp
                @foreach ($users as $user)
                    @if (! $gallery || $gallery->owner_user_id !== $user->id)
                        <label>
                            <input type="checkbox" name="permitted_user_ids[]" value="{{ $user->id }}" @checked(in_array($user->id, $selected, true))>
                            {{ $user->display_name }} ({{ $user->email }})
                        </label>
                    @endif
                @endforeach
            </div>
        </fieldset>

        <button type="submit">Save Gallery</button>
    </form>
</section>
@endsection
