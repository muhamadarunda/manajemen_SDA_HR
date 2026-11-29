<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title', 'Login') — {{ config('app.name') }}</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body>
    <div class="auth-shell">
        <div class="auth-card">
            <div class="auth-header">
                <h1>{{ config('app.name') }}</h1>
                <p>Enterprise Manufacturing Human Resource Information System</p>
            </div>
            <div class="auth-body">
                @yield('content')
            </div>
        </div>
    </div>
</body>
</html>
