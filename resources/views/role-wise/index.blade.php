@extends('layouts.app')

@section('header', 'Role-wise User Management')
@section('subheader', 'Manage users and their current work assignments by role.')

@section('content')
@php
    $firstRoleKey = array_key_first($roleData) ?? '';
@endphp
<div class="mx-auto max-w-7xl space-y-5" x-data="{ activeRole: '{{ $firstRoleKey }}', staffSearch: '' }">
    <!-- Top Pill-Tab Strip & Staff Search -->
    <div class="flex flex-col sm:flex-row sm:flex-wrap sm:items-center sm:justify-between gap-3 rounded-xl border border-slate-300 bg-white p-3 shadow-sm">
        <div class="flex flex-nowrap overflow-x-auto sm:flex-wrap items-center gap-1.5 pb-1 sm:pb-0" role="tablist">
            @foreach($roleData as $roleName => $data)
                <button type="button"
                        role="tab"
                        @click="activeRole = '{{ $roleName }}'"
                        :aria-selected="activeRole === '{{ $roleName }}'"
                        class="inline-flex items-center gap-2 rounded-lg px-3 py-1.5 text-sm font-medium transition"
                        style="border-radius: 8px;"
                        :class="activeRole === '{{ $roleName }}'
                            ? 'bg-[#1e40af] text-white shadow-sm'
                            : 'text-slate-600 hover:bg-slate-100 hover:text-slate-900'">
                    <i class="fas fa-user-tag text-xs opacity-80"></i>
                    <span>{{ $roleName }}</span>
                    <span class="rounded-full px-2 py-0.5 text-[11px] font-semibold"
                          :class="activeRole === '{{ $roleName }}' ? 'bg-white/20 text-white' : 'bg-slate-200/80 text-slate-700'">
                        {{ $data['users']->count() }}
                    </span>
                </button>
            @endforeach
        </div>

        <div class="flex items-center gap-2 w-full sm:w-auto sm:ml-auto">
            <div class="relative w-full sm:w-auto">
                <i class="fas fa-search pointer-events-none absolute left-3 top-1/2 -translate-y-1/2 text-xs text-slate-400"></i>
                <input type="text" x-model="staffSearch"
                       class="form-control form-control-sm w-full sm:w-[210px]"
                       style="padding-left: 2rem;"
                       placeholder="Search staff...">
            </div>
        </div>
    </div>

    <!-- Role Panels -->
    @foreach($roleData as $roleName => $data)
        @php
            $totalUsers = $data['users']->count();
            $usersWithWork = $data['users']->where('current_work', '!=', [])->count();
            $totalAssignments = $data['users']->sum(fn($u) => count($u['current_work']));
            $activeRate = $totalUsers > 0 ? round(($usersWithWork / $totalUsers) * 100, 1) : 0;
        @endphp
        <div x-show="activeRole === '{{ $roleName }}'" x-cloak class="space-y-5">
            <!-- Row 1: 4 KPI Cards directly on canvas -->
            <div class="grid grid-cols-1 gap-4 sm:grid-cols-2 lg:grid-cols-4">
                <div class="flex items-center gap-3.5 rounded-xl border border-slate-300 bg-white p-4 shadow-sm">
                    <div class="flex h-11 w-11 shrink-0 items-center justify-center rounded-lg bg-primary-soft text-primary">
                        <i class="fas fa-users"></i>
                    </div>
                    <div>
                        <div class="text-xs font-semibold uppercase tracking-wider text-slate-500">Total Users</div>
                        <div class="mt-0.5 text-2xl font-bold text-slate-900">{{ $totalUsers }}</div>
                    </div>
                </div>

                <div class="flex items-center gap-3.5 rounded-xl border border-slate-300 bg-white p-4 shadow-sm">
                    <div class="flex h-11 w-11 shrink-0 items-center justify-center rounded-lg bg-success-soft text-success">
                        <i class="fas fa-user-check"></i>
                    </div>
                    <div>
                        <div class="text-xs font-semibold uppercase tracking-wider text-slate-500">Users with Work</div>
                        <div class="mt-0.5 text-2xl font-bold text-emerald-700">{{ $usersWithWork }}</div>
                    </div>
                </div>

                <div class="flex items-center gap-3.5 rounded-xl border border-slate-300 bg-white p-4 shadow-sm">
                    <div class="flex h-11 w-11 shrink-0 items-center justify-center rounded-lg bg-info-soft text-info">
                        <i class="fas fa-briefcase"></i>
                    </div>
                    <div>
                        <div class="text-xs font-semibold uppercase tracking-wider text-slate-500">Total Assignments</div>
                        <div class="mt-0.5 text-2xl font-bold text-cyan-700">{{ $totalAssignments }}</div>
                    </div>
                </div>

                <div class="flex items-center gap-3.5 rounded-xl border border-slate-300 bg-white p-4 shadow-sm">
                    <div class="flex h-11 w-11 shrink-0 items-center justify-center rounded-lg bg-warning-soft text-warning">
                        <i class="fas fa-chart-line"></i>
                    </div>
                    <div>
                        <div class="text-xs font-semibold uppercase tracking-wider text-slate-500">Active Rate</div>
                        <div class="mt-0.5 text-2xl font-bold text-amber-700">{{ $activeRate }}%</div>
                    </div>
                </div>
            </div>

            <!-- Row 2: 3-Column Staff Cards directly on canvas -->
            @if($totalUsers > 0)
                <div class="grid grid-cols-1 gap-4 md:grid-cols-2 xl:grid-cols-3">
                    @foreach($data['users'] as $user)
                        @php
                            $workCount = count($user['current_work']);
                            $searchHaystack = strtolower($user['name'] . ' ' . $user['email']);
                        @endphp
                        <div x-show="!staffSearch || @js($searchHaystack).includes(staffSearch.toLowerCase())"
                             class="flex flex-col rounded-xl border border-slate-300 bg-white shadow-sm overflow-hidden">
                            <!-- Staff Card Header -->
                            <div class="flex items-center justify-between gap-3 border-b border-slate-200 bg-[#f8fafc] px-4 py-3">
                                <div class="flex min-w-0 items-center gap-3">
                                    <div class="flex h-9 w-9 shrink-0 items-center justify-center rounded-full bg-primary-soft text-sm font-bold text-primary">
                                        {{ strtoupper(substr($user['name'], 0, 1)) }}
                                    </div>
                                    <div class="min-w-0">
                                        <div class="truncate text-sm font-semibold text-slate-900">{{ $user['name'] }}</div>
                                        <div class="truncate text-xs text-slate-500">{{ $user['email'] }}</div>
                                    </div>
                                </div>
                                <span class="badge shrink-0 {{ $workCount > 0 ? 'bg-success' : 'bg-secondary' }}">
                                    {{ $workCount }} Active
                                </span>
                            </div>

                            <!-- Staff Card Body -->
                            <div class="flex-1 p-4">
                                @if($workCount > 0)
                                    <div class="mb-2 text-xs font-semibold uppercase tracking-wider text-slate-500">
                                        Current Work Assignments
                                    </div>
                                    <div class="max-h-64 space-y-2.5 overflow-y-auto overflow-x-hidden pr-0.5">
                                        @foreach($user['current_work'] as $work)
                                            <div class="rounded-lg border border-slate-200 bg-slate-50/70 p-3 transition hover:border-blue-300 hover:bg-white">
                                                <div class="flex items-start justify-between gap-2">
                                                    <div class="min-w-0">
                                                        <div class="truncate text-sm font-semibold text-slate-900">{{ $work['name_of_applicant'] }}</div>
                                                        @if($work['custom_id'] || $work['project_name'])
                                                            <div class="truncate text-[11px] text-slate-500">
                                                                {{ $work['custom_id'] ? $work['custom_id'] . ($work['project_name'] ? ' · ' : '') : '' }}{{ $work['project_name'] }}
                                                            </div>
                                                        @endif
                                                    </div>
                                                    <div class="shrink-0 text-right">
                                                        <span class="badge {{ $work['status'] == 'Surveying' ? 'bg-warning' : ($work['status'] == 'Reporting' ? 'bg-info' : ($work['status'] == 'Checking' ? 'bg-primary' : 'bg-success')) }}">
                                                            {{ $work['status'] }}
                                                        </span>
                                                        @if($work['assignment_date'])
                                                            <div class="mt-1 text-[11px] text-slate-400">
                                                                {{ \Carbon\Carbon::parse($work['assignment_date'])->format('d M Y') }}
                                                            </div>
                                                        @endif
                                                    </div>
                                                </div>

                                                <div class="mt-2.5 flex flex-wrap items-center gap-1.5 border-t border-slate-200/70 pt-2">
                                                    <span class="badge bg-secondary">{{ ucfirst($work['work_type']) }}</span>
                                                    <span class="badge {{ $work['payment_status'] == 'Paid' ? 'bg-success' : 'bg-warning' }}">
                                                        {{ $work['payment_status'] }}
                                                    </span>
                                                    <span class="badge {{ $work['delivery_status'] == 'Delivery Done' ? 'bg-success' : 'bg-warning' }}">
                                                        {{ $work['delivery_status'] }}
                                                    </span>
                                                    @if($work['loan_amount_requested'])
                                                        <span class="ml-auto text-xs font-semibold text-emerald-700">
                                                            ₹{{ number_format((float)$work['loan_amount_requested']) }}
                                                        </span>
                                                    @endif
                                                </div>
                                            </div>
                                        @endforeach
                                    </div>
                                @else
                                    <div class="flex h-full min-h-[140px] flex-col items-center justify-center py-4 text-center text-slate-400">
                                        <i class="fas fa-inbox mb-2 text-2xl opacity-50"></i>
                                        <p class="mb-0 text-xs font-medium text-slate-500">No current work assignments</p>
                                    </div>
                                @endif
                            </div>
                        </div>
                    @endforeach
                </div>
            @else
                <div class="rounded-xl border border-slate-300 bg-white p-10 text-center shadow-sm">
                    <i class="fas fa-users mb-3 text-3xl text-slate-300"></i>
                    <h5 class="font-semibold text-slate-700">No users found for this role</h5>
                    <p class="mb-0 text-sm text-slate-500">Users will appear here once they are assigned to this role.</p>
                </div>
            @endif
        </div>
    @endforeach
</div>
@endsection
