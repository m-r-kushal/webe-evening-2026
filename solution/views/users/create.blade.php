@extends('layouts.app')

@section('title', 'Create User')

@section('content')
    <h1>Create User</h1>
    <a href="index.php">&larr; Back to users</a>

    @if($errors !== [])
        <div class="alert alert-danger mt-3">Please fix the errors below.</div>
    @endif

    <form method="post" action="create.php" novalidate>
        <!-- Name -->
        <div class="mb-3">
            <label for="name" class="form-label">Name</label>
            <input
                    type="text"
                    class="form-control {{ isset($errors['name']) ? 'is-invalid' : '' }}"
                    id="name"
                    name="name"
                    value="{{ $old['name'] }}"
                    required
            >
            @if(isset($errors['name']))
                <div class="invalid-feedback">{{ $errors['name'] }}</div>
            @endif
        </div>

        <!-- Age -->
        <div class="mb-3">
            <label for="age" class="form-label">Age</label>
            <input
                    type="number"
                    class="form-control {{ isset($errors['age']) ? 'is-invalid' : '' }}"
                    id="age"
                    name="age"
                    min="1"
                    max="150"
                    value="{{ $old['age'] }}"
                    required
            >
            @if(isset($errors['age']))
                <div class="invalid-feedback">{{ $errors['age'] }}</div>
            @endif
        </div>

        <!-- Email -->
        <div class="mb-3">
            <label for="email" class="form-label">Email</label>
            <input
                    type="email"
                    class="form-control {{ isset($errors['email']) ? 'is-invalid' : '' }}"
                    id="email"
                    name="email"
                    value="{{ $old['email'] }}"
                    required
            >
            @if(isset($errors['email']))
                <div class="invalid-feedback">{{ $errors['email'] }}</div>
            @endif
        </div>

        <!-- Address -->
        <div class="mb-3">
            <label for="address" class="form-label">Address</label>
            <textarea
                    class="form-control {{ isset($errors['address']) ? 'is-invalid' : '' }}"
                    id="address"
                    name="address"
                    rows="2"
                    required
            >{{ $old['address'] }}</textarea>
            @if(isset($errors['address']))
                <div class="invalid-feedback">{{ $errors['address'] }}</div>
            @endif
        </div>

        <!-- Status -->
        <div class="mb-3">
            <label for="status" class="form-label">Status</label>
            <select class="form-select" id="status" name="status">
                @foreach($statuses as $case)
                    <option
                            value="{{ $case->value }}"
                            {{ $old['status'] === $case->value ? 'selected' : '' }}
                    >{{ ucfirst($case->value) }}</option>
                @endforeach
            </select>
        </div>

        <button type="submit" class="btn btn-primary">Save user</button>
        <a href="index.php" class="btn btn-danger">Cancel</a>
    </form>
@endsection
