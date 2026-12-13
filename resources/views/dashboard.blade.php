@extends('layouts.app')

@section('header', 'Welcome back, ' . auth()->user()->name)
@section('subheader', 'Select a workspace or jump directly into a workflow queue.')

@section('header_actions')
    @if(auth()->user()->roles->contains('name', 'Super Admin') || auth()->user()->roles->contains('name', 'KKDA Admin'))
        <a href="{{ route('works.dashboard') }}" class="btn btn-outline-secondary btn-sm">
            <i class="fas fa-chart-pie text-[color:var(--saas-primary)]"></i> Work Analytics
        </a>
    @endif
    @if(auth()->user()->roles->contains('name', 'Super Admin') || auth()->user()->roles->contains('name', 'KKDA Admin') || auth()->user()->roles->contains('name', 'In-Charge'))
        <a href="{{ route('works.create') }}" class="btn btn-primary btn-sm">
            <i class="fas fa-plus"></i> Create Work
        </a>
    @endif
@endsection

@section('content')
@php
    $roles = auth()->user()->roles;
    $isAdmin = $roles->contains('name', 'Super Admin') || $roles->contains('name', 'KKDA Admin');
    $isInCharge = $isAdmin || $roles->contains('name', 'In-Charge');
    $cardCls = 'group flex h-full items-center gap-4 rounded-xl border border-slate-300 bg-white p-4 shadow-sm transition-all duration-150 hover:-translate-y-0.5 hover:border-blue-400 hover:shadow-md no-underline';
    $iconWrapCls = 'flex h-11 w-11 shrink-0 items-center justify-center rounded-lg text-lg';
@endphp

<div class="mx-auto max-w-7xl space-y-6">
    <!-- Mobile quick actions (shown below sm where topbar actions hide) -->
    <div class="flex flex-wrap gap-2 sm:hidden">
        @if($isAdmin)
            <a href="{{ route('works.dashboard') }}" class="btn btn-outline-secondary btn-sm flex-1">
                <i class="fas fa-chart-pie"></i> Work Analytics
            </a>
        @endif
        @if($isInCharge)
            <a href="{{ route('works.create') }}" class="btn btn-primary btn-sm flex-1">
                <i class="fas fa-plus"></i> Create Work
            </a>
        @endif
    </div>

    <!-- Section 1: Core Operations -->
    <section>
        <h2 class="app-section-label mb-3 uppercase text-slate-500">Core Operations</h2>
        <div class="grid grid-cols-1 gap-4 md:grid-cols-2 lg:grid-cols-3">
            @if($isAdmin)
            <a href="{{ route('works.index') }}" class="{{ $cardCls }}">
                <div class="{{ $iconWrapCls }} bg-primary-soft text-primary">
                    <i class="fas fa-layer-group"></i>
                </div>
                <div class="min-w-0 flex-1">
                    <div class="font-semibold text-slate-900">All Works</div>
                    <p class="mt-0.5 truncate text-xs text-slate-500 mb-0">Complete list of all works in the system.</p>
                </div>
                <i class="fas fa-chevron-right text-xs text-slate-300 transition group-hover:translate-x-0.5 group-hover:text-blue-600"></i>
            </a>
            @endif

            @if($isInCharge)
            <a href="{{ route('works.myWorks') }}" class="{{ $cardCls }}">
                <div class="{{ $iconWrapCls }} bg-info-soft text-info">
                    <i class="fas fa-folder-open"></i>
                </div>
                <div class="min-w-0 flex-1">
                    <div class="font-semibold text-slate-900">My Works</div>
                    <p class="mt-0.5 truncate text-xs text-slate-500 mb-0">View and manage tasks assigned to you.</p>
                </div>
                <i class="fas fa-chevron-right text-xs text-slate-300 transition group-hover:translate-x-0.5 group-hover:text-blue-600"></i>
            </a>
            @endif

            <a href="{{ route('works.hold') }}" class="{{ $cardCls }} border-l-4 border-l-rose-500">
                <div class="{{ $iconWrapCls }} bg-danger-soft text-danger">
                    <i class="fas fa-pause-circle"></i>
                </div>
                <div class="min-w-0 flex-1">
                    <div class="font-semibold text-slate-900">{{ $isAdmin ? 'All Hold Works' : 'My Hold Works' }}</div>
                    <p class="mt-0.5 truncate text-xs text-slate-500 mb-0">{{ $isAdmin ? 'View all works currently on hold.' : 'View all hold works assigned to you.' }}</p>
                </div>
                <i class="fas fa-chevron-right text-xs text-slate-300 transition group-hover:translate-x-0.5 group-hover:text-rose-600"></i>
            </a>
        </div>
    </section>

    <!-- Section 2: Workflow Stage Queues -->
    @if($isAdmin || $roles->contains('name', 'Reporter') || $roles->contains('name', 'Surveyor') || $roles->contains('name', 'Checker') || $roles->contains('name', 'Delivery Person'))
    <section>
        <h2 class="app-section-label mb-3 uppercase text-slate-500">Workflow Stage Queues</h2>
        <div class="grid grid-cols-1 gap-4 sm:grid-cols-2 xl:grid-cols-4">
            @if($isAdmin || $roles->contains('name', 'Reporter'))
            <a href="{{ route('works.reporter') }}" class="{{ $cardCls }}">
                <div class="{{ $iconWrapCls }} bg-indigo-soft text-indigo">
                    <i class="fas fa-pen-nib"></i>
                </div>
                <div class="min-w-0 flex-1">
                    <div class="font-semibold text-slate-900">Reporter Works</div>
                    <p class="mt-0.5 truncate text-xs text-slate-500 mb-0">Assigned for reporting.</p>
                </div>
                <i class="fas fa-chevron-right text-xs text-slate-300 transition group-hover:translate-x-0.5 group-hover:text-blue-600"></i>
            </a>
            @endif

            @if($isAdmin || $roles->contains('name', 'Surveyor'))
            <a href="{{ route('works.surveyor') }}" class="{{ $cardCls }}">
                <div class="{{ $iconWrapCls }} bg-teal-soft text-teal">
                    <i class="fas fa-map-marked-alt"></i>
                </div>
                <div class="min-w-0 flex-1">
                    <div class="font-semibold text-slate-900">Surveyor Works</div>
                    <p class="mt-0.5 truncate text-xs text-slate-500 mb-0">On-site property surveys.</p>
                </div>
                <i class="fas fa-chevron-right text-xs text-slate-300 transition group-hover:translate-x-0.5 group-hover:text-blue-600"></i>
            </a>
            @endif

            @if($isAdmin || $roles->contains('name', 'Checker'))
            <a href="{{ route('works.checking') }}" class="{{ $cardCls }} border-l-4 border-l-amber-500">
                <div class="{{ $iconWrapCls }} bg-warning-soft text-warning">
                    <i class="fas fa-check-double"></i>
                </div>
                <div class="min-w-0 flex-1">
                    <div class="font-semibold text-slate-900">Works for Checking</div>
                    <p class="mt-0.5 truncate text-xs text-slate-500 mb-0">Review &amp; verify tasks.</p>
                </div>
                <i class="fas fa-chevron-right text-xs text-slate-300 transition group-hover:translate-x-0.5 group-hover:text-amber-600"></i>
            </a>
            @endif

            @if($isAdmin || $roles->contains('name', 'Delivery Person'))
            <a href="{{ route('works.delivery') }}" class="{{ $cardCls }}">
                <div class="{{ $iconWrapCls }} bg-purple-soft text-purple">
                    <i class="fas fa-truck"></i>
                </div>
                <div class="min-w-0 flex-1">
                    <div class="font-semibold text-slate-900">Works for Delivery</div>
                    <p class="mt-0.5 truncate text-xs text-slate-500 mb-0">Manage final deliveries.</p>
                </div>
                <i class="fas fa-chevron-right text-xs text-slate-300 transition group-hover:translate-x-0.5 group-hover:text-blue-600"></i>
            </a>
            @endif
        </div>
    </section>
    @endif

    <!-- Section 3: Partners & Billing -->
    @if($isAdmin || $roles->contains('name', 'Bank Branch') || $roles->contains('name', 'Accountant'))
    <section>
        <h2 class="app-section-label mb-3 uppercase text-slate-500">Partners &amp; Billing</h2>
        <div class="grid grid-cols-1 gap-4 md:grid-cols-2">
            @if($isAdmin || $roles->contains('name', 'Bank Branch'))
            <a href="{{ route('works.bankBranch') }}" class="{{ $cardCls }}">
                <div class="{{ $iconWrapCls }} bg-orange-soft text-orange">
                    <i class="fas fa-university"></i>
                </div>
                <div class="min-w-0 flex-1">
                    <div class="font-semibold text-slate-900">Bank Branch</div>
                    <p class="mt-0.5 truncate text-xs text-slate-500 mb-0">Works associated with your bank branch.</p>
                </div>
                <i class="fas fa-chevron-right text-xs text-slate-300 transition group-hover:translate-x-0.5 group-hover:text-blue-600"></i>
            </a>
            @endif

            @if($isAdmin || $roles->contains('name', 'Accountant'))
            <a href="{{ route('account.index') }}" class="{{ $cardCls }}">
                <div class="{{ $iconWrapCls }} bg-success-soft text-success">
                    <i class="fas fa-file-invoice-dollar"></i>
                </div>
                <div class="min-w-0 flex-1">
                    <div class="font-semibold text-slate-900">Account &amp; Billing</div>
                    <p class="mt-0.5 truncate text-xs text-slate-500 mb-0">Manage billing, payments, and accounts.</p>
                </div>
                <i class="fas fa-chevron-right text-xs text-slate-300 transition group-hover:translate-x-0.5 group-hover:text-emerald-600"></i>
            </a>
            @endif
        </div>
    </section>
    @endif
</div>
@endsection
