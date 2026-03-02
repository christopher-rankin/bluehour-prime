@extends('layouts.app')

@section('title', $user ? 'Edit User' : 'Create User')

@section('content')
<section class="form-shell">
    <h1>{{ $user ? 'Edit User' : 'Create User' }}</h1>

    <form method="post" action="{{ $user ? route('admin.users.update', $user) : route('admin.users.store') }}" class="stack-form">
        @csrf
        @if ($user)
            @method('PUT')
        @endif

        <label>Display Name
            <input type="text" name="display_name" value="{{ old('display_name', $user->display_name ?? '') }}" required>
        </label>

        <label>Email
            <input type="email" name="email" value="{{ old('email', $user->email ?? '') }}" required>
        </label>

        <label>Role
            @php $roleValue = old('role', $user->role ?? 'user'); @endphp
            <select name="role">
                <option value="user" @selected($roleValue === 'user')>user</option>
                <option value="admin" @selected($roleValue === 'admin')>admin</option>
            </select>
        </label>

        <label>Password {{ $user ? '(leave blank to keep current password)' : '' }}
            <input type="password" name="password" {{ $user ? '' : 'required' }}>
        </label>

        @if ($user)
            <label>
                <input type="hidden" name="is_active" value="0">
                <input type="checkbox" name="is_active" value="1" @checked(old('is_active', $user->is_active))>
                Active
            </label>
        @endif

        <button type="submit">Save User</button>
    </form>
</section>
@endsection
