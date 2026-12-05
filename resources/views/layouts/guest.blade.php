<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">
        <meta name="csrf-token" content="{{ csrf_token() }}">

        <title>@yield('title', 'Sign in') — {{ config('app.name', 'Stockify') }}</title>

        @fonts
        @vite(['resources/css/app.css', 'resources/js/app.js'])
    </head>
    <body class="bg-canvas text-ink antialiased">
        <div class="flex min-h-screen flex-col justify-center px-4 py-10 sm:px-6">
            <main class="mx-auto w-full max-w-[400px]">
                @yield('content')
            </main>
        </div>
    </body>
</html>
