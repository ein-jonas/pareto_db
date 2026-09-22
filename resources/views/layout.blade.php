<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>@yield('title', 'Datahort')</title>
</head>
<body>
<main>
    @if (session('status'))
        <p>{{ session('status') }}</p>
    @endif

    @yield('content')
</main>
</body>
</html>
