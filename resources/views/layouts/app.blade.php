<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">
        <meta name="csrf-token" content="{{ csrf_token() }}">

        <title>{{ config('app.name') === 'Laravel' || !config('app.name') ? 'KKDA Loan Management' : config('app.name') }}</title>

        <style>
            [x-cloak] { display: none !important; }
        </style>
        <script>
            if (localStorage.getItem('sidebarPinned') === 'true') {
                document.documentElement.classList.add('sidebar-pinned');
            }
        </script>

        <!-- Fonts -->
        <link rel="preconnect" href="https://fonts.bunny.net">
        <link href="https://fonts.bunny.net/css?family=figtree:400,500,600&display=swap" rel="stylesheet" />

        <!-- Font Awesome (load-bearing: icons across data views) -->
        <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">

        <!-- Select2 CSS -->
        <link href="https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/css/select2.min.css" rel="stylesheet" />
        <link href="https://cdn.jsdelivr.net/npm/@ttskch/select2-bootstrap4-theme@1.5.2/dist/select2-bootstrap4.min.css" rel="stylesheet" />

        <!-- jQuery + Select2 (load-bearing in works/create, works/edit, works/user_incomplete) -->
        <script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
        <script src="https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/js/select2.min.js"></script>

        <!-- Bootstrap 5.3 CSS — content views (data tables, forms, cards, grids)
             are built on Bootstrap's grid + utility layer. This stylesheet is
             REQUIRED for that layout to work; it matches the Bootstrap JS bundle
             loaded below. Placed BEFORE the SaaS design system so the SaaS
             component overrides in app.css still win on ties. -->
        <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet" />

        <!-- SaaS design system + Bootstrap-class bridge (built by Vite) -->
        @vite(['resources/css/app.css', 'resources/js/app.js'])
        @stack('styles')
    </head>
    <body class="font-sans antialiased" x-data="{ navOpen: false, sidebarPinned: localStorage.getItem('sidebarPinned') === 'true', sidebarHovered: false, get sidebarExpanded() { return this.sidebarPinned || this.sidebarHovered; } }">

        <!-- Impersonation Warning Banner -->
        @if(session()->has('impersonating_from'))
            @php
                $originalAdmin = \App\Models\User::find(session('impersonating_from'));
                $currentUser = auth()->user();
            @endphp
            @if($originalAdmin && $currentUser)
                <div class="sticky top-0 z-50 bg-amber-500 border-b-2 border-amber-600 shadow-lg">
                    <div class="mx-auto flex max-w-7xl flex-wrap items-center justify-between gap-2 px-4 py-3 sm:px-6 lg:px-8">
                        <div class="flex items-center gap-3 text-amber-950 font-semibold">
                            <i class="fas fa-user-shield text-lg"></i>
                            <span>
                                You are logged in as <strong>{{ $currentUser->name }}</strong> ({{ $currentUser->email }}) —
                                impersonating from <strong>{{ $originalAdmin->name }}</strong>
                            </span>
                        </div>
                        <form action="{{ route('impersonate.stop') }}" method="POST">
                            @csrf
                            <button type="submit" class="rounded-md bg-red-600 px-3 py-1.5 text-sm font-semibold text-white shadow-sm transition hover:bg-red-700">
                                <i class="fas fa-sign-out-alt mr-1"></i> Stop Impersonating
                            </button>
                        </form>
                    </div>
                </div>
            @endif
        @endif

        <!-- Left sidebar -->
        @include('layouts.sidebar')

        <!-- Main column, offset for the fixed sidebar on lg+ -->
        <div class="main-content-shell flex min-h-screen flex-col transition-all duration-200 ease-in-out"
             :class="{ 'is-expanded': sidebarExpanded }">
            <!-- Top bar -->
            <header class="sticky top-0 z-30 flex h-16 items-center gap-3 border-b border-slate-300 bg-slate-50/90 px-4 backdrop-blur sm:px-6 lg:px-8">
                <button @click="navOpen = true"
                        class="flex h-9 w-9 items-center justify-center rounded-lg text-slate-500 hover:bg-slate-100 lg:hidden">
                    <i class="fas fa-bars"></i>
                </button>

                @hasSection('header')
                    <div class="min-w-0">
                        <h1 class="app-topbar-title truncate tracking-tight text-slate-900 mb-0">@yield('header')</h1>
                        @hasSection('subheader')
                            <p class="hidden truncate text-xs text-slate-500 md:block mb-0">@yield('subheader')</p>
                        @endif
                    </div>
                @elseif(isset($header))
                    <h1 class="app-topbar-title truncate tracking-tight text-slate-900 mb-0">{{ $header }}</h1>
                @endisset

                <div class="ml-auto flex items-center gap-3">
                    @hasSection('header_actions')
                        <div class="hidden sm:flex items-center gap-2">
                            @yield('header_actions')
                        </div>
                    @endif
                    <div class="hidden items-center gap-2 lg:flex">
                        <span class="text-xs text-slate-400">{{ now()->format('d M Y') }}</span>
                    </div>
                    <div class="flex items-center gap-2 rounded-full bg-slate-100 p-1 sm:py-1 sm:pl-1 sm:pr-3">
                        <div class="flex h-8 w-8 items-center justify-center rounded-full bg-[color:var(--soft-primary)] text-xs font-semibold text-[color:var(--text-primary)]">
                            {{ strtoupper(substr(auth()->user()->name, 0, 1)) }}
                        </div>
                        <div class="hidden sm:block leading-tight">
                            <div class="text-xs font-medium text-slate-800">{{ auth()->user()->name }}</div>
                            <div class="text-[11px] text-slate-400">{{ auth()->user()->roles->pluck('name')->implode(', ') }}</div>
                        </div>
                    </div>
                </div>
            </header>

            <!-- Page Content -->
            <main class="flex-1 p-4 sm:p-6 lg:p-8">
                @yield('content')
            </main>

            <!-- Footer -->
            <footer class="border-t border-slate-200 bg-white px-4 py-4 text-center text-xs text-slate-400 sm:px-6 lg:px-8">
                &copy; {{ now()->year }} {{ config('app.name') === 'Laravel' || !config('app.name') ? 'KKDA Loan Management' : config('app.name') }}
            </footer>
        </div>

        <!-- Mobile backdrop -->
        <div x-show="navOpen" x-cloak
             @click="navOpen = false"
             class="fixed inset-0 z-30 bg-slate-900/40 lg:hidden"></div>

        <!-- Bootstrap JS + Popper (load-bearing: modals/dropdowns in 4 views) -->
        <script src="https://cdn.jsdelivr.net/npm/@popperjs/core@2.9.2/dist/umd/popper.min.js"></script>
        <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
        <script src="https://cdn.jsdelivr.net/npm/html-docx-js@0.3.1/dist/html-docx.min.js"></script>

        @stack('scripts')
    </body>
</html>
