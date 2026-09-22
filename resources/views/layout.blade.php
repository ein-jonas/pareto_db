<!doctype html>
<html lang="de">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="color-scheme" content="light">
    <title>@yield('title', 'Datahort')</title>
    <link rel="stylesheet" href="{{ asset('datahort.css') }}">
</head>
<body>
@auth
    <header class="site-header">
        <a class="brand" href="{{ route('home') }}">Datahort</a>
        <div class="account">
            <span>{{ auth()->user()->username }}</span>
            <form method="post" action="{{ route('logout') }}">
                @csrf
                <button class="button button-quiet" type="submit">Abmelden</button>
            </form>
        </div>
    </header>
@endauth

<main class="page">
    @if (session('status'))
        <div class="notice" role="status">{{ session('status') }}</div>
    @endif

    @if ($errors->any())
        <div class="error" role="alert">
            <strong>Das hat noch nicht geklappt:</strong>
            <ul>
                @foreach ($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    @yield('content')
</main>
</body>
</html>
