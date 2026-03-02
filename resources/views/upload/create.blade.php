@extends('layouts.app')

@section('title', 'Upload Images')

@section('content')
<section class="form-shell">
    <h1>Upload Images</h1>

    <form method="post" action="{{ route('upload.store') }}" enctype="multipart/form-data" class="stack-form">
        @csrf
        <label>Image files
            <input type="file" name="images[]" multiple required>
        </label>

        <fieldset>
            <legend>Add uploaded files to galleries</legend>
            <div class="checkbox-grid">
                @foreach ($galleries as $gallery)
                    <label>
                        <input type="checkbox" name="gallery_ids[]" value="{{ $gallery->id }}">
                        {{ $gallery->title }}
                    </label>
                @endforeach
            </div>
        </fieldset>

        <button type="submit">Upload</button>
    </form>
</section>
@endsection
