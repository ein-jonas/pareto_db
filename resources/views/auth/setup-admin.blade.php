@extends('layout')

@section('title', 'Set up Datahort')

@section('content')
    <h1>Set up Datahort</h1>
    <p>Create the only administrator account for this instance.</p>

    <form method="post" action="{{ route('setup.store') }}">
        @csrf

        <label>
            Setup token
            <input type="password" name="setup_token" required>
        </label>
        @error('setup_token')<p>{{ $message }}</p>@enderror

        <label>
            Username
            <input name="username" value="{{ old('username') }}" required maxlength="100">
        </label>
        @error('username')<p>{{ $message }}</p>@enderror

        <label>
            Password
            <input type="password" name="password" required minlength="12">
        </label>
        @error('password')<p>{{ $message }}</p>@enderror

        <label>
            Confirm password
            <input type="password" name="password_confirmation" required minlength="12">
        </label>

        <button type="submit">Create administrator</button>
    </form>
@endsection
