@extends('layouts.app')

@section('title', 'Admin')

@section('content')
<section>
    <h1>Admin</h1>
    <div class="gallery-grid">
        <article class="card">
            <h3><a href="{{ route('admin.users') }}">User Accounts</a></h3>
            <p>Add, edit, and deactivate users.</p>
        </article>
        <article class="card">
            <h3><a href="{{ route('admin.galleries') }}">Gallery Metadata Display</a></h3>
            <p>Choose metadata fields shown per gallery.</p>
        </article>
        <article class="card">
            <h3><a href="{{ route('admin.themes') }}">Theme Editor</a></h3>
            <p>Edit database-backed themes, tokens, textures, and assigned background assets.</p>
        </article>
        <article class="card">
            <h3><a href="{{ route('admin.widgets') }}">Dashboard Widgets</a></h3>
            <p>Control which widgets can appear on each configurable page.</p>
        </article>
    </div>
</section>
@endsection
