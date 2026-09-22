@extends('layout')

@section('title', 'Sign in to Datahort')

@section('content')
    <h1>Sign in to Datahort</h1>

    <form method="post" action="{{ route('login.store') }}">
        @csrf

        <label>
            Username
            <input name="username" value="{{ old('username') }}" required maxlength="100">
        </label>
        @error('username')<p>{{ $message }}</p>@enderror

        <label>
            Password
            <input type="password" name="password" required>
        </label>

        <button type="submit">Sign in</button>
    </form>
@endsection
