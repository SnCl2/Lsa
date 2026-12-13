<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">
        <meta name="csrf-token" content="{{ csrf_token() }}">

        <title>{{ config('app.name') === 'Laravel' || !config('app.name') ? 'KKDA Loan Management' : config('app.name') }}</title>

        <!-- Fonts -->
        <link rel="preconnect" href="https://fonts.bunny.net">
        <link href="https://fonts.bunny.net/css?family=figtree:400,500,600&display=swap" rel="stylesheet" />

        <!-- Font Awesome (brand tile) -->
        <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">

        <!-- SaaS design system (built by Vite) -->
        @vite(['resources/css/app.css', 'resources/js/app.js'])
    </head>
    <body class="min-h-screen flex flex-col items-center justify-center bg-[color:var(--saas-bg)] p-4 font-sans antialiased">
        <!-- Brand -->
        <div class="mb-6 flex flex-col items-center gap-3">
            <div class="flex h-12 w-12 items-center justify-center rounded-xl bg-[color:var(--saas-primary)] text-white shadow-lg">
                <i class="fas fa-landmark text-xl"></i>
            </div>
            <div class="text-center leading-tight">
                <div class="text-lg font-bold text-slate-900">KKDA</div>
                <div class="text-xs text-slate-400">Loan Management</div>
            </div>
        </div>

        <div class="w-full max-w-md rounded-2xl border border-slate-200 bg-white p-6 shadow-lg sm:p-8">
            {{ $slot }}
        </div>

        <p class="mt-6 text-center text-xs text-slate-400">&copy; {{ now()->year }} {{ config('app.name') === 'Laravel' || !config('app.name') ? 'KKDA Loan Management' : config('app.name') }}</p>
    </body>
</html>
