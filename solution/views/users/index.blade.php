@extends('layouts.app')

@section('title', 'User Management')

@section('content')
    <h1>User Management</h1>
    <a class="btn btn-primary" href="create.php">Create User</a>

    @if($createdId)
        <div class="alert alert-success mt-3">
            User was created with id #{{ $createdId }}.
        </div>
    @endif

    @if($deletedId)
        <div class="alert alert-warning mt-3">
            User #{{ $deletedId }} was deleted.
        </div>
    @endif

    <div class="table-responsive">
        <table class="table table-striped table-hover">
            <thead>
            <tr>
                <th scope="col">id</th>
                <th scope="col">Name</th>
                <th>Age</th>
                <th scope="col">Email</th>
                <th scope="col">Status</th>
                <th scope="col">Actions</th>
            </tr>
            </thead>
            <tbody>
            @foreach($users as $user)
                <tr>
                    <td scope="row">{{ $user->id }}</td>
                    <td>{{ $user->getDisplayName() }}</td>
                    <td>{{ $user->age }}</td>
                    <td>{{ $user->email }}</td>
                    <td>{{ $user->status->value }}</td>
                    <td>
                        {{-- Confirm on the id, not the name: an escaped apostrophe
                             would break the inline JS string. --}}
                        <form method="post" action="delete.php"
                              onsubmit="return confirm('Delete user #{{ $user->id }}?');">
                            <input type="hidden" name="id" value="{{ $user->id }}">
                            <button type="submit" class="btn btn-sm btn-danger">Delete</button>
                        </form>
                    </td>
                </tr>
            @endforeach
            </tbody>
        </table>
    </div>
@endsection
