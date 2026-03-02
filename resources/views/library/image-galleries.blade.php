@extends('layouts.app')

@section('title', 'Assign Galleries')

@section('content')
<section class="form-shell">
    <h1>Assign Galleries</h1>
    <p><strong>{{ $image->original_filename }}</strong></p>

    <form method="post" action="{{ route('library.images.galleries.update', $image) }}" class="stack-form">
        @csrf
        <fieldset>
            <legend>Galleries</legend>
            <div class="checkbox-grid">
                @foreach ($galleries as $gallery)
                    <label>
                        <input type="checkbox" name="gallery_ids[]" value="{{ $gallery->id }}" @checked(in_array($gallery->id, $selectedGalleryIds, true))>
                        {{ $gallery->title }}
                    </label>
                @endforeach
            </div>
        </fieldset>

        <button type="submit">Save Assignments</button>
    </form>
</section>
@endsection
