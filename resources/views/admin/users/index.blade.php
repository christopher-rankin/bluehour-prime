@extends('layouts.app')

@section('title', 'User Accounts')

@section('content')
<section>
    <div class="section-head">
        <h1>User Accounts</h1>
        <a class="btn-link" href="{{ route('admin.users.create') }}">Add User</a>
    </div>

    <table>
        <thead>
            <tr>
                <th>Name</th>
                <th>Email</th>
                <th>Role</th>
                <th>Active</th>
                <th>Actions</th>
            </tr>
        </thead>
        <tbody>
            @foreach ($users as $user)
                <tr>
                    <td>{{ $user->display_name }}</td>
                    <td>{{ $user->email }}</td>
                    <td>{{ $user->role }}</td>
                    <td>{{ $user->is_active ? 'Yes' : 'No' }}</td>
                    <td>
                        <a href="{{ route('admin.users.edit', $user) }}">Edit</a>
                        @if (auth()->id() !== $user->id)
                            <form method="post" action="{{ route('admin.users.deactivate', $user) }}" class="inline-form">
                                @csrf
                                <button type="submit">Deactivate</button>
                            </form>
                            <form method="post" action="{{ route('admin.users.destroy', $user) }}" class="inline-form" onsubmit="return confirm('Delete this account permanently? This cannot be undone.');">
                                @csrf
                                @method('DELETE')
                                <button type="submit">Delete</button>
                            </form>
                        @endif
                    </td>
                </tr>
            @endforeach
        </tbody>
    </table>
</section>
@endsection
