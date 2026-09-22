@extends('layout')

@section('title', 'Datahort')

@section('content')
    <h1>Datahort is ready</h1>
    <p>Signed in as {{ auth()->user()->username }}.</p>

    <form method="post" action="{{ route('logout') }}">
        @csrf
        <button type="submit">Sign out</button>
    </form>
@endsection
