<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">
        <meta name="csrf-token" content="{{ csrf_token() }}">
        <title>{{ isset($title) ? $title.' · ' : '' }}{{ config('app.name', 'Anysio') }}</title>
        <link rel="icon" type="image/png" href="{{ asset('image/anysio_logo.png') }}">
        <link rel="preconnect" href="https://fonts.bunny.net">
        <link href="https://fonts.bunny.net/css?family=figtree:400,500,600&display=swap" rel="stylesheet" />
        @vite(['resources/css/app.css', 'resources/js/app.js'])
    </head>
    <body class="font-sans text-gray-900 antialiased">
        <x-auth-session-status :status="session('status') && session('status') !== 'verification-link-sent' ? __(session('status')) : null" />
        <div class="min-h-screen flex flex-col sm:justify-center items-center pt-6 sm:pt-0 bg-gray-100">
            <a href="{{ route('welcome') }}" class="flex flex-col items-center gap-2">
                <x-application-logo class="w-20 h-20 fill-current text-gray-500" />
                @unless (request()->routeIs('login'))
                    <span class="text-xs font-semibold uppercase tracking-widest text-gray-500">Anysio account</span>
                @endunless
            </a>

            <div class="w-full sm:max-w-md mt-6 px-6 py-6 bg-white shadow-md overflow-hidden sm:rounded-lg">
                {{ $slot }}
            </div>
        </div>
    </body>
</html>
