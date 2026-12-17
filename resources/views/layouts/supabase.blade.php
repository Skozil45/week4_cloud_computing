<!doctype html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="supabase-url" content="{{ config('services.supabase.url') }}">
    <meta name="supabase-key" content="{{ config('services.supabase.key') }}">
    <title>Kirimin | @yield('title')</title>
    <link rel="stylesheet" href="{{ asset('postcards.css') }}?v={{ filemtime(public_path('postcards.css')) }}">
    @stack('scripts')
    <script src="{{ asset('account.js') }}?v={{ filemtime(public_path('account.js')) }}" defer></script>
</head>
<body data-page="@yield('page')">
    <main class="form-card @yield('card-class')">
        <header class="card-header">
            <h1><a class="wordmark" href="{{ route('home') }}">Kirimin</a></h1>
            <p>@yield('title')</p>
        </header>
        @yield('content')
    </main>
</body>
</html>
