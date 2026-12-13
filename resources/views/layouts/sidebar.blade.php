@php
    $user = auth()->user();
    $isMaster = $user->roles->contains('name', 'Super Admin') || $user->roles->contains('name', 'KKDA Admin');
    $canAccount = $isMaster || $user->roles->contains('name', 'Accountant');
    $is = fn(string $route) => request()->routeIs($route);
    $linkCls = 'group flex items-center gap-3 rounded-lg px-2.5 py-2 text-sm no-underline transition whitespace-nowrap';
    $onCls   = 'bg-blue-800 font-semibold text-white ring-1 ring-blue-700 shadow-sm';
    $offCls  = 'text-blue-100 hover:bg-blue-800/60 hover:text-white';
@endphp

@props(['brand' => 'KKDA'])

@php
    $navGroup = function(string $heading, array $items) use ($is, $linkCls, $onCls, $offCls) {
        return function() use ($heading, $items, $is, $linkCls, $onCls, $offCls) {
            $headingHtml = '<p x-show="sidebarExpanded || navOpen" x-cloak class="mt-3 px-2 pb-1 text-[11px] font-semibold uppercase tracking-wider text-blue-200/75 whitespace-nowrap">' . $heading . '</p>'
                . '<div x-show="!sidebarExpanded && !navOpen" class="my-2 border-t border-blue-800/70"></div>';
            $itemsHtml = collect($items)->map(function ($item) use ($is, $linkCls, $onCls, $offCls) {
                $active = $is($item['match']);
                $cls = $active ? $onCls : $offCls;
                $iconColor = $item['color'] ?? 'text-blue-200';
                return '<a href="' . route($item['route']) . '" title="' . e($item['label']) . '" class="' . $linkCls . ' ' . $cls . '" :class="(!sidebarExpanded && !navOpen) ? \'justify-center px-0\' : \'\'">'
                    . '<i class="fas ' . $item['icon'] . ' w-5 shrink-0 text-center text-base ' . $iconColor . '"></i>'
                    . '<span x-show="sidebarExpanded || navOpen" x-cloak class="truncate">' . e($item['label']) . '</span>'
                    . '</a>';
            })->implode('');
            return $headingHtml . $itemsHtml;
        };
    };
@endphp

<aside
    @mouseenter="sidebarHovered = true"
    @mouseleave="sidebarHovered = false"
    class="app-sidebar fixed inset-y-0 left-0 z-40 flex w-64 flex-col border-r border-blue-950 bg-[#1e3a8a] transition-all duration-200 ease-in-out lg:translate-x-0"
    :class="[
        navOpen ? 'translate-x-0' : '-translate-x-full lg:translate-x-0',
        sidebarExpanded ? 'is-expanded' : ''
    ]">

    <!-- Brand & Toggle -->
    <div class="flex h-16 items-center gap-2.5 border-b border-blue-800/80 px-3.5"
         :class="(!sidebarExpanded && !navOpen) ? 'justify-center' : ''">
        <div class="flex h-9 w-9 shrink-0 items-center justify-center rounded-lg bg-white/15 text-white ring-1 ring-white/20 shadow-sm">
            <i class="fas fa-landmark"></i>
        </div>
        <div x-show="sidebarExpanded || navOpen" x-cloak class="min-w-0 leading-tight">
            <div class="truncate font-semibold text-white">{{ $brand }}</div>
            <div class="truncate text-[11px] text-blue-200/80">Loan Management</div>
        </div>
        <!-- Desktop Pin / Collapse Toggle -->
        <button type="button"
                x-show="sidebarExpanded"
                x-cloak
                @click="sidebarPinned = !sidebarPinned; localStorage.setItem('sidebarPinned', sidebarPinned); document.documentElement.classList.toggle('sidebar-pinned', sidebarPinned)"
                class="ml-auto hidden h-7 w-7 shrink-0 items-center justify-center rounded-md border border-blue-700 text-blue-100 transition hover:bg-blue-800 hover:text-white lg:flex"
                :title="sidebarPinned ? 'Collapse sidebar (icon-only)' : 'Pin sidebar open'">
            <i class="fas text-xs" :class="sidebarPinned ? 'fa-angles-left' : 'fa-thumbtack'"></i>
        </button>
        <!-- Mobile Close -->
        <button @click="navOpen = false"
                class="ml-auto flex h-8 w-8 items-center justify-center rounded-lg text-blue-200 hover:bg-blue-800 lg:hidden">
            <i class="fas fa-times"></i>
        </button>
    </div>

    <!-- Nav -->
    <nav class="flex-1 overflow-y-auto overflow-x-hidden px-3 py-3">
        <p x-show="sidebarExpanded || navOpen" x-cloak class="px-2 pb-1 text-[11px] font-semibold uppercase tracking-wider text-blue-200/75">Overview</p>
        <a href="{{ route('dashboard') }}"
           title="Dashboard"
           class="{{ $linkCls }} {{ $is('dashboard') ? $onCls : $offCls }}"
           :class="(!sidebarExpanded && !navOpen) ? 'justify-center px-0' : ''">
            <i class="fas fa-th-large w-5 shrink-0 text-center text-base text-sky-300"></i>
            <span x-show="sidebarExpanded || navOpen" x-cloak class="truncate">Dashboard</span>
        </a>

        @if($isMaster)
            {!! $navGroup('Works', [
                ['route' => 'works.index',           'label' => 'Works',              'icon' => 'fa-folder-open',         'match' => 'works.index',          'color' => 'text-indigo-200'],
                ['route' => 'works.incomplete',      'label' => 'Incomplete Works',   'icon' => 'fa-triangle-exclamation','match' => 'works.incomplete',     'color' => 'text-amber-300'],
                ['route' => 'works.user-incomplete', 'label' => 'User Incomplete',    'icon' => 'fa-user-clock',          'match' => 'works.user-incomplete*','color' => 'text-orange-300'],
                ['route' => 'works.daily-report',    'label' => 'Daily Report',       'icon' => 'fa-clipboard-list',      'match' => 'works.daily-report',   'color' => 'text-emerald-300'],
                ['route' => 'role-wise.index',       'label' => 'Role-wise Mgmt',     'icon' => 'fa-users-gear',          'match' => 'role-wise.*',          'color' => 'text-purple-300'],
            ])() !!}

            {!! $navGroup('Master Data', [
                ['route' => 'loan-types.index',    'label' => 'Loan Types',    'icon' => 'fa-file-invoice-dollar', 'match' => 'loan-types.*',    'color' => 'text-teal-300'],
                ['route' => 'project-names.index', 'label' => 'Project Names', 'icon' => 'fa-building',            'match' => 'project-names.*', 'color' => 'text-sky-300'],
                ['route' => 'bank-names.index',    'label' => 'Bank Names',    'icon' => 'fa-university',          'match' => 'bank-names.*',    'color' => 'text-cyan-300'],
                ['route' => 'sources.index',       'label' => 'Sources',       'icon' => 'fa-share-nodes',         'match' => 'sources.*',       'color' => 'text-pink-300'],
            ])() !!}

            {!! $navGroup('Administration', [
                ['route' => 'roles.index',   'label' => 'Manage Roles',    'icon' => 'fa-user-shield',   'match' => 'roles.*',   'color' => 'text-rose-300'],
                ['route' => 'users.index',   'label' => 'Manage Users',    'icon' => 'fa-users-cog',     'match' => 'users.*',   'color' => 'text-violet-300'],
                ['route' => 'valuers.index', 'label' => 'Valuer Settings', 'icon' => 'fa-building-user', 'match' => 'valuers.*', 'color' => 'text-amber-300'],
            ])() !!}
        @endif

        @if($canAccount)
            <p x-show="sidebarExpanded || navOpen" x-cloak class="mt-3 px-2 pb-1 text-[11px] font-semibold uppercase tracking-wider text-blue-200/75">Billing</p>
            <div x-show="!sidebarExpanded && !navOpen" class="my-2 border-t border-blue-800/70"></div>
            <a href="{{ route('account.index') }}"
               title="Account"
               class="{{ $linkCls }} {{ $is('account.index') ? $onCls : $offCls }}"
               :class="(!sidebarExpanded && !navOpen) ? 'justify-center px-0' : ''">
                <i class="fas fa-cash-register w-5 shrink-0 text-center text-base text-emerald-300"></i>
                <span x-show="sidebarExpanded || navOpen" x-cloak class="truncate">Account</span>
            </a>
        @endif
    </nav>

    <!-- User footer -->
    <div class="border-t border-blue-800/80 p-2.5">
        <div x-data="{ menuOpen: false }" class="relative">
            <button @click="menuOpen = !menuOpen"
                    class="flex w-full items-center gap-3 rounded-lg px-2 py-2 hover:bg-blue-800/60"
                    :class="(!sidebarExpanded && !navOpen) ? 'justify-center px-0' : ''">
                <div class="flex h-9 w-9 shrink-0 items-center justify-center rounded-full bg-white/15 text-sm font-semibold text-white ring-1 ring-white/25">
                    {{ strtoupper(substr($user->name, 0, 1)) }}
                </div>
                <div x-show="sidebarExpanded || navOpen" x-cloak class="min-w-0 text-left">
                    <div class="truncate text-sm font-medium text-white">{{ $user->name }}</div>
                    <div class="truncate text-xs text-blue-200/80">{{ $user->email }}</div>
                </div>
            </button>
            <div x-show="menuOpen" @click.outside="menuOpen = false" x-transition
                 class="absolute bottom-full left-2 mb-1 w-48 rounded-lg border border-blue-800 bg-blue-950 p-1 shadow-lg">
                <a href="{{ route('profile.edit') }}"
                   class="flex items-center gap-2 rounded-md px-2.5 py-2 text-sm text-blue-100 hover:bg-blue-800/70">
                    <i class="fas fa-user w-4 text-center text-sky-300"></i> Profile
                </a>
                <form method="POST" action="{{ route('logout') }}">
                    @csrf
                    <button type="submit"
                            class="flex w-full items-center gap-2 rounded-md px-2.5 py-2 text-sm text-blue-100 hover:bg-blue-800/70">
                        <i class="fas fa-right-from-bracket w-4 text-center text-rose-300"></i> Log Out
                    </button>
                </form>
            </div>
        </div>
    </div>
</aside>
