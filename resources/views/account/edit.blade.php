@extends('layouts.app')

@section('title', 'Account Settings')

@section('content')
@php
    $selectedAvatarSource = old('avatar_source', $user->avatar_source ?: 'none');
    $selectedGravatarUrl = old('gravatar_url', $user->gravatar_url ?: ($gravatarCandidates[0]['url'] ?? ''));
@endphp
<section class="form-shell">
    <h1>Account Settings</h1>

    <form id="account-settings-form" method="post" action="{{ route('account.update') }}" enctype="multipart/form-data" class="stack-form">
        @csrf
        @method('PUT')

        <label>Display Name
            <input type="text" name="display_name" value="{{ old('display_name', $user->display_name) }}" required>
        </label>

        <label>Theme Preference
            <select name="theme_preference">
                @foreach ($themeOptions as $themeKey => $theme)
                    <option value="{{ $themeKey }}" @selected(old('theme_preference', $user->preferredTheme()) === $themeKey)>
                        {{ $theme['label'] ?? \Illuminate\Support\Str::headline($themeKey) }}
                    </option>
                @endforeach
            </select>
        </label>

        <section class="panel">
            <h2>Avatar</h2>
            <div class="avatar-row">
                <img class="avatar avatar-lg" src="{{ $user->avatarUrl(180) }}" alt="{{ $user->display_name }} avatar">
                <p class="meta">Current account image</p>
            </div>

            <label class="option-row">
                <input type="radio" name="avatar_source" value="none" @checked($selectedAvatarSource === 'none')>
                Use automatic default avatar
            </label>

            <label class="option-row">
                <input type="radio" name="avatar_source" value="upload" @checked($selectedAvatarSource === 'upload')>
                Upload a custom avatar
            </label>
            <input type="file" name="avatar_upload" accept="image/*">

            <label class="option-row">
                <input type="radio" name="avatar_source" value="gravatar" @checked($selectedAvatarSource === 'gravatar')>
                Select from Gravatar images
            </label>
            <label>Gravatar Email
                <input type="email" name="gravatar_email" value="{{ old('gravatar_email', $gravatarEmail) }}">
            </label>

            @if (count($gravatarCandidates) === 0)
                <p class="meta">No profile photos were returned from Gravatar for that email.</p>
            @else
                <div class="gravatar-grid">
                    @foreach ($gravatarCandidates as $candidate)
                        <label class="gravatar-option">
                            <input type="radio" name="gravatar_url" value="{{ $candidate['url'] }}" @checked($selectedGravatarUrl === $candidate['url'])>
                            <img class="avatar" src="{{ $candidate['url'] }}" alt="{{ $candidate['label'] }}">
                            <span>{{ $candidate['label'] }}</span>
                        </label>
                    @endforeach
                </div>
            @endif
        </section>
    </form>
</section>
@endsection

@section('footer_actions')
    <button type="submit" form="account-settings-form">Save Settings</button>
@endsection
