@props(['title' => null])
<!doctype html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}" class="h-full bg-gray-50">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>{{ $title ? "{$title} · " . config('app.name') : config('app.name') }}</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="flex h-full flex-col items-center justify-center bg-gray-50 px-4 text-gray-900 antialiased">
    <div class="mb-8 text-lg font-semibold text-gray-900">{{ config('app.name') }}</div>

    <div class="w-full max-w-sm">
        {{ $slot }}
    </div>

    <x-toast />
</body>
</html>
