@extends('layouts.app')

@php
    $user = auth()->user();
    $isSuperOrKkda = $user->roles->contains('name', 'Super Admin') || $user->roles->contains('name', 'KKDA Admin');
    $isBankBranch = $user->roles->contains('name', 'Bank Branch');
    $holdButtonLabel = $isSuperOrKkda ? 'Hold Works' : 'My Hold Works';
    $holdBadgeCount = isset($holdCount) ? $holdCount : (
        $isSuperOrKkda 
            ? \App\Models\Work::where('is_hold', 1)->count()
            : \App\Models\Work::where('is_hold', 1)->where(function($q) use ($user) {
                if ($user->roles->contains('name', 'Bank Branch')) {
                    $q->where('bank_branch', $user->id);
                } else {
                    $q->where('created_by', $user->id)
                      ->orWhere('assignee_surveyor', $user->id)
                      ->orWhere('assignee_reporter', $user->id)
                      ->orWhere('assignee_checker', $user->id)
                      ->orWhere('assignee_delivery', $user->id);
                }
            })->count()
    );
@endphp

@section('header', $pageTitle ?? 'Work Management')
@section('subheader', 'Track, filter, and manage all loan valuation works.')

@section('header_actions')
    <a href="{{ route('works.hold') }}" class="btn btn-sm {{ request()->routeIs('works.hold') ? 'btn-danger' : 'btn-outline-danger' }}" title="{{ $isSuperOrKkda ? 'View all works on hold in the system' : 'View all works on hold where you are assigned' }}">
        <i class="fas fa-pause-circle"></i> {{ $holdButtonLabel }}
        <span class="badge bg-danger ms-1">{{ $holdBadgeCount }}</span>
    </a>
    @if($isSuperOrKkda || $user->roles->contains('name', 'In-Charge'))
        <a href="{{ route('works.create') }}" class="btn btn-primary btn-sm">
            <i class="fas fa-plus"></i> Create New Work
        </a>
    @endif
@endsection

@section('content')
@php
    $currentRouteName = request()->route()?->getName() ?? 'works.index';
    $filterRoute = 'works.index';
    if ($currentRouteName === 'works.reporter') $filterRoute = 'works.reporter';
    elseif ($currentRouteName === 'works.surveyor') $filterRoute = 'works.surveyor';
    elseif ($currentRouteName === 'works.checking') $filterRoute = 'works.checking';
    elseif ($currentRouteName === 'works.delivery') $filterRoute = 'works.delivery';
    elseif ($currentRouteName === 'works.bankBranch') $filterRoute = 'works.bankBranch';
    elseif ($currentRouteName === 'works.myWorks') $filterRoute = 'works.myWorks';
    elseif ($currentRouteName === 'works.hold') $filterRoute = 'works.hold';

    $filterKeys = [
        'search', 'status', 'bank_branch', 'bank_name', 'project_name',
        'work_type', 'payment_status', 'delivery_status', 'is_printed', 'result',
        'is_hold', 'valuer', 'source', 'created_date_from', 'created_date_to',
        'report_submit_date_from', 'report_submit_date_to'
    ];
    $activeFilterCount = collect($filterKeys)->filter(fn($k) => request()->filled($k))->count();
@endphp

<div class="mx-auto max-w-7xl space-y-4" x-data="{ filterDrawerOpen: false }" @keydown.escape.window="filterDrawerOpen = false">
    <!-- Mobile quick actions -->
    <div class="flex flex-wrap gap-2 sm:hidden">
        <a href="{{ route('works.hold') }}" class="btn btn-sm flex-1 {{ request()->routeIs('works.hold') ? 'btn-danger' : 'btn-outline-danger' }}">
            <i class="fas fa-pause-circle"></i> {{ $holdButtonLabel }}
            <span class="badge bg-danger ms-1">{{ $holdBadgeCount }}</span>
        </a>
        @if($isSuperOrKkda || $user->roles->contains('name', 'In-Charge'))
            <a href="{{ route('works.create') }}" class="btn btn-primary btn-sm flex-1">
                <i class="fas fa-plus"></i> Create Work
            </a>
        @endif
    </div>
    
    @if(request('bank_name'))
    <div class="alert alert-info alert-dismissible fade show shadow-sm border-0 d-flex justify-content-between align-items-center mb-4" role="alert" style="border-radius: 8px;">
        <div class="d-flex align-items-center">
            <i class="fas fa-university fa-lg mr-2 text-primary"></i>
            <div>
                Filtered by Bank: <strong class="text-dark">{{ request('bank_name') }}</strong>
                <span class="badge badge-primary ml-2 font-weight-bold">{{ $works->total() }} {{ Str::plural('work', $works->total()) }} found</span>
            </div>
        </div>
        <div>
            @php
                $currentRouteName = request()->route()?->getName() ?? 'works.index';
            @endphp
            <a href="{{ route($currentRouteName, request()->except('bank_name', 'page')) }}" class="btn btn-sm btn-outline-dark bg-white font-weight-bold shadow-sm">
                <i class="fas fa-times mr-1 text-danger"></i> Clear Bank Filter
            </a>
        </div>
    </div>
    @endif

    @if(request('project_name'))
    <div class="alert alert-info alert-dismissible fade show shadow-sm border-0 d-flex justify-content-between align-items-center mb-4" role="alert" style="border-radius: 8px;">
        <div class="d-flex align-items-center">
            <i class="fas fa-building fa-lg mr-2 text-primary"></i>
            <div>
                Filtered by Project: <strong class="text-dark">{{ request('project_name') }}</strong>
                <span class="badge badge-primary ml-2 font-weight-bold">{{ $works->total() }} {{ Str::plural('work', $works->total()) }} found</span>
            </div>
        </div>
        <div>
            @php
                $currentRouteName = request()->route()?->getName() ?? 'works.index';
            @endphp
            <a href="{{ route($currentRouteName, request()->except('project_name', 'page')) }}" class="btn btn-sm btn-outline-dark bg-white font-weight-bold shadow-sm">
                <i class="fas fa-times mr-1 text-danger"></i> Clear Project Filter
            </a>
        </div>
    </div>
    @endif

    @if(request('source'))
    <div class="alert alert-info alert-dismissible fade show shadow-sm border-0 d-flex justify-content-between align-items-center mb-4" role="alert" style="border-radius: 8px;">
        <div class="d-flex align-items-center">
            <i class="fas fa-share-alt fa-lg mr-2 text-primary"></i>
            <div>
                Filtered by Source: <strong class="text-dark">{{ request('source') }}</strong>
                <span class="badge badge-primary ml-2 font-weight-bold">{{ $works->total() }} {{ Str::plural('work', $works->total()) }} found</span>
            </div>
        </div>
        <div>
            @php
                $currentRouteName = request()->route()?->getName() ?? 'works.index';
            @endphp
            <a href="{{ route($currentRouteName, request()->except('source', 'page')) }}" class="btn btn-sm btn-outline-dark bg-white font-weight-bold shadow-sm">
                <i class="fas fa-times mr-1 text-danger"></i> Clear Source Filter
            </a>
        </div>
    </div>
    @endif
    
    <!-- Unified Workspace Card -->
    <div class="card shadow-sm overflow-hidden">
        <!-- Card Toolbar -->
        <div class="card-header d-flex flex-wrap justify-content-between align-items-center gap-3">
            <div class="d-flex align-items-center gap-2">
                <h5 class="mb-0 font-weight-bold text-slate-900">
                    <i class="fas fa-list text-[color:var(--saas-primary)] mr-1"></i> Work Entries
                </h5>
                <span class="badge bg-primary">{{ $works->total() }} Total</span>
            </div>

            @if(!$isBankBranch)
            <div class="d-flex flex-wrap align-items-center gap-2 w-full sm:w-auto">
                <form method="GET" action="{{ route($filterRoute) }}" class="d-flex align-items-center gap-1.5 m-0 flex-1 sm:flex-initial">
                    @foreach(request()->except(['search', 'page']) as $qKey => $qVal)
                        @if(is_scalar($qVal) && $qVal !== '')
                            <input type="hidden" name="{{ $qKey }}" value="{{ $qVal }}">
                        @endif
                    @endforeach
                    <input type="text" name="search" class="form-control form-control-sm flex-1 sm:w-56"
                           placeholder="Search applicant, ID, project..." value="{{ request('search') }}">
                    <button type="submit" class="btn btn-outline-secondary btn-sm" title="Search">
                        <i class="fas fa-search"></i>
                    </button>
                </form>

                <button type="button" @click="filterDrawerOpen = true" class="btn btn-outline-secondary btn-sm">
                    <i class="fas fa-sliders-h text-[color:var(--saas-primary)]"></i> Filters
                    @if($activeFilterCount > 0)
                        <span class="badge bg-primary ms-1">{{ $activeFilterCount }}</span>
                    @endif
                </button>

                @if($isSuperOrKkda)
                    <button type="button" class="btn btn-success btn-sm" id="export-csv-btn">
                        <i class="fas fa-file-csv"></i> Export CSV
                    </button>
                @endif
            </div>
            @endif
        </div>

        @if(!$isBankBranch)
        <!-- Status & Result Filter Strip -->
        <div class="border-b border-slate-200 bg-white px-4 py-3">
            <div class="flex flex-nowrap overflow-x-auto sm:flex-wrap items-center gap-2 pb-1 sm:pb-0">
                @php
                    $statusCounts = isset($statusCounts) ? $statusCounts : [];
                    $resultCounts = isset($resultCounts) ? $resultCounts : [];
                    $holdCount = $holdBadgeCount;
                    $currentStatus = request('status');
                    $currentResult = request('result');
                    $currentIsHold = request('is_hold');
                    $filterParams = array_filter([
                        'bank_name' => request('bank_name'),
                        'project_name' => request('project_name'),
                    ]);
                    $statusRoute = $filterRoute;
                @endphp
                <a href="{{ route($statusRoute, $filterParams) }}" 
                   class="btn btn-sm {{ !$currentStatus && !$currentResult && $currentIsHold === null && !request()->routeIs('works.hold') ? 'btn-primary' : 'btn-outline-secondary' }}">
                    All Works <span class="badge bg-secondary ms-1">{{ $works->total() }}</span>
                </a>
                <a href="{{ route($statusRoute, array_merge($filterParams, ['status' => 'New File'])) }}" 
                   class="btn btn-sm {{ $currentStatus == 'New File' ? 'btn-primary' : 'btn-outline-primary' }}">
                    New File <span class="badge bg-primary ms-1">{{ $statusCounts['New File'] ?? 0 }}</span>
                </a>
                <a href="{{ route($statusRoute, array_merge($filterParams, ['status' => 'Surveying'])) }}" 
                   class="btn btn-sm {{ $currentStatus == 'Surveying' ? 'btn-info' : 'btn-outline-info' }}">
                    Surveying <span class="badge bg-info ms-1">{{ $statusCounts['Surveying'] ?? 0 }}</span>
                </a>
                <a href="{{ route($statusRoute, array_merge($filterParams, ['status' => 'Reporting'])) }}" 
                   class="btn btn-sm {{ $currentStatus == 'Reporting' ? 'btn-warning' : 'btn-outline-warning' }}">
                    Reporting <span class="badge bg-warning ms-1">{{ $statusCounts['Reporting'] ?? 0 }}</span>
                </a>
                <a href="{{ route($statusRoute, array_merge($filterParams, ['status' => 'Checking'])) }}" 
                   class="btn btn-sm {{ $currentStatus == 'Checking' ? 'btn-secondary' : 'btn-outline-secondary' }}">
                    Checking <span class="badge bg-secondary ms-1">{{ $statusCounts['Checking'] ?? 0 }}</span>
                </a>
                <a href="{{ route($statusRoute, array_merge($filterParams, ['is_printed' => '0'])) }}" 
                   class="btn btn-sm {{ request('is_printed') === '0' && !$currentStatus && !$currentResult ? 'btn-warning' : 'btn-outline-warning' }}">
                    Pending Printing <span class="badge bg-warning ms-1">{{ $pendingPrintCount ?? 0 }}</span>
                </a>
                <a href="{{ route($statusRoute, array_merge($filterParams, ['status' => 'Printing'])) }}" 
                   class="btn btn-sm {{ $currentStatus == 'Printing' ? 'btn-warning' : 'btn-outline-warning' }}">
                    Printing <span class="badge bg-warning ms-1">{{ $statusCounts['Printing'] ?? 0 }}</span>
                </a>
                <a href="{{ route($statusRoute, array_merge($filterParams, ['status' => 'Completed'])) }}" 
                   class="btn btn-sm {{ $currentStatus == 'Completed' ? 'btn-success' : 'btn-outline-success' }}">
                    Completed <span class="badge bg-success ms-1">{{ $statusCounts['Completed'] ?? 0 }}</span>
                </a>
                <a href="{{ route('works.hold', $filterParams) }}" 
                   class="btn btn-sm {{ request()->routeIs('works.hold') || $currentIsHold === '1' ? 'btn-danger' : 'btn-outline-danger' }}">
                    {{ $isSuperOrKkda ? 'All Hold' : 'My Hold' }} <span class="badge bg-danger ms-1">{{ $holdBadgeCount }}</span>
                </a>
                <a href="{{ route($statusRoute, array_merge($filterParams, ['status' => 'Canceled'])) }}" 
                   class="btn btn-sm {{ $currentStatus == 'Canceled' ? 'btn-dark' : 'btn-outline-dark' }}">
                    Canceled <span class="badge bg-secondary ms-1">{{ $statusCounts['Canceled'] ?? 0 }}</span>
                </a>

                <span class="mx-1 h-5 border-l border-slate-300"></span>

                <a href="{{ route($statusRoute, array_merge($filterParams, ['result' => 'Positive'])) }}" 
                   class="btn btn-sm {{ $currentResult == 'Positive' ? 'btn-success' : 'btn-outline-success' }}">
                    Positive <span class="badge bg-success ms-1">{{ ($resultCounts['Positive'] ?? 0) + ($resultCounts['+ve'] ?? 0) }}</span>
                </a>
                <a href="{{ route($statusRoute, array_merge($filterParams, ['result' => 'Negative'])) }}" 
                   class="btn btn-sm {{ $currentResult == 'Negative' ? 'btn-danger' : 'btn-outline-danger' }}">
                    Negative <span class="badge bg-danger ms-1">{{ ($resultCounts['Negative'] ?? 0) + ($resultCounts['-ve'] ?? 0) }}</span>
                </a>
                <a href="{{ route($statusRoute, array_merge($filterParams, ['result' => 'Return'])) }}" 
                   class="btn btn-sm {{ $currentResult == 'Return' ? 'btn-warning' : 'btn-outline-warning' }}">
                    Return <span class="badge bg-warning ms-1">{{ $resultCounts['Return'] ?? 0 }}</span>
                </a>
            </div>
        </div>
        @endif

        <div class="card-body p-0">
            <div class="table-responsive works-table-wrap">
                <table class="table table-hover align-middle mb-0" style="font-size: 0.8125rem;">
                    <thead>
                    <tr>
                        <th style="min-width: 115px;">Work / Dates</th>
                        <th style="min-width: 165px;">Applicant</th>
                        <th style="min-width: 160px;">Bank &amp; Financials</th>
                        @if(auth()->user()->roles->contains('name', 'Super Admin') || auth()->user()->roles->contains('name', 'KKDA Admin'))
                        <th style="min-width: 150px;">Type &amp; Team</th>
                        @else
                        <th style="min-width: 120px;">Work Type</th>
                        @endif
                        <th style="min-width: 195px;">Workflow &amp; Status</th>
                        <th style="min-width: 105px;">Checks</th>
                        @if(!auth()->user()->roles->contains('name', 'Bank Branch'))
                        <th class="text-end" style="min-width: 100px;">Actions</th>
                        @endif
                    </tr>
                </thead>
                <tbody>
                    @foreach($works as $work)
                    @php
                        $statusColors = [
                            'New File' => 'table-primary',
                            'Surveying' => 'table-info',
                            'Reporting' => 'table-warning',
                            'Checking' => 'table-secondary',
                            'Printing' => 'table-warning',
                            'Completed' => 'table-success',
                            'Hold' => 'table-danger',
                            'Canceled' => 'table-dark',
                        ];
                        $rowClass = $statusColors[$work->status] ?? '';
                        $assignedDateFormatted = 'N/A';
                        if ($work->assignment_date) {
                            if (is_string($work->assignment_date)) {
                                try {
                                    $assignedDateFormatted = \Carbon\Carbon::parse($work->assignment_date)->format('d/m/Y');
                                } catch (\Exception $e) {
                                    $assignedDateFormatted = $work->assignment_date;
                                }
                            } else {
                                $assignedDateFormatted = $work->assignment_date->format('d/m/Y');
                            }
                        }
                    @endphp
                    <tr class="{{ $rowClass }}">
                        <!-- 1. Work / Dates -->
                        <td>
                            <div class="font-weight-bold text-dark">
                                <strong>ID:</strong> {{ $work->id }}
                                @if($work->custom_id)
                                    <span class="badge badge-light border text-secondary ml-1">{{ $work->custom_id }}</span>
                                @endif
                            </div>
                            <div class="text-muted mt-1" style="font-size: 0.74rem; line-height: 1.35;">
                                <div><i class="far fa-clock mr-1"></i>{{ $work->created_at->format('d/m/y H:i') }}</div>
                                @if(auth()->user()->roles->contains('name', 'Super Admin') || auth()->user()->roles->contains('name', 'KKDA Admin'))
                                    <div><i class="far fa-calendar-check mr-1"></i>{{ $assignedDateFormatted }}</div>
                                @endif
                            </div>
                        </td>

                        <!-- 2. Applicant -->
                        <td>
                            <div class="font-weight-bold text-dark">{{ $work->name_of_applicant }}</div>
                            @if($work->number_of_applicants)
                                <div class="text-muted" style="font-size: 0.75rem;">
                                    <i class="fas fa-phone-alt mr-1 opacity-75"></i>{{ $work->number_of_applicants }}
                                </div>
                            @endif
                            <div class="d-flex flex-wrap gap-1 mt-1">
                                @if($work->project_name)
                                    <span class="badge badge-light border text-secondary" title="Project: {{ $work->project_name }}" style="font-size: 0.68rem;">
                                        <i class="fas fa-building text-info mr-1"></i>{{ \Illuminate\Support\Str::limit($work->project_name, 18) }}
                                    </span>
                                @endif
                                @if($work->source)
                                    <a href="{{ route('works.index', ['source' => $work->source]) }}" class="badge badge-light border text-secondary" title="Source: {{ $work->source }}" style="font-size: 0.68rem;">
                                        <i class="fas fa-share-alt text-primary mr-1"></i>{{ \Illuminate\Support\Str::limit($work->source, 14) }}
                                    </a>
                                @endif
                            </div>
                            @if($work->remarks)
                                <small class="text-muted d-block mt-1 text-truncate" style="max-width: 190px;" title="{{ $work->remarks }}">
                                    {{ $work->remarks }}
                                </small>
                            @endif
                        </td>

                        <!-- 3. Bank & Financials -->
                        <td>
                            @if($work->bank_name)
                                <div class="font-weight-bold text-dark" style="font-size: 0.78rem;">
                                    <i class="fas fa-university text-primary mr-1"></i>{{ $work->bank_name }}
                                </div>
                            @endif
                            <div class="text-muted" style="font-size: 0.74rem;">
                                {{ $work->bankBranch?->name ?? ($work->bank_name ? 'No branch' : 'N/A') }}
                            </div>
                            <div class="mt-1 pt-1 border-top" style="font-size: 0.72rem; line-height: 1.35;">
                                <div><span class="text-muted">Loan:</span> <strong class="text-dark">{{ $work->loan_amount_requested ?: '—' }}</strong></div>
                                <div class="text-muted">
                                    FMV: {{ $work->actual_value !== null ? number_format($work->actual_value, 0) : '—' }} ·
                                    RV: {{ $work->realised_value !== null ? number_format($work->realised_value, 0) : '—' }} ·
                                    DV: {{ $work->fair_market_value !== null ? number_format($work->fair_market_value, 0) : '—' }}
                                </div>
                            </div>
                        </td>

                        <!-- 4. Type & Team -->
                        <td>
                            <div class="font-weight-bold text-dark" style="font-size: 0.78rem;">{{ $work->work_type }}</div>
                            <div class="text-muted mb-1" style="font-size: 0.73rem;">{{ $work->inspection->property_type ?? 'N/A' }}</div>
                            @if(auth()->user()->roles->contains('name', 'Super Admin') || auth()->user()->roles->contains('name', 'KKDA Admin'))
                                <div class="text-muted pt-1 border-top" style="font-size: 0.7rem; line-height: 1.35;">
                                    <div><strong>IC:</strong> {{ $work->creator?->name ?? '—' }}</div>
                                    <div><strong>S:</strong> {{ $work->surveyor?->name ?? '—' }} · <strong>R:</strong> {{ $work->reporter?->name ?? '—' }}</div>
                                    <div><strong>C:</strong> {{ $work->checker?->name ?? '—' }} · <strong>D:</strong> {{ $work->deliveryPerson?->name ?? '—' }}</div>
                                </div>
                            @endif
                        </td>

                        <!-- 5. Workflow & Status -->
                        <td>
                            @if(!auth()->user()->roles->contains('name', 'Bank Branch'))
                                <div class="d-flex align-items-center gap-1">
                                    <select class="form-control form-control-sm status-select" data-work-id="{{ $work->id }}" style="min-width: 112px;">
                                        <option value="New File" {{ $work->status == 'New File' ? 'selected' : '' }}>New File</option>
                                        <option value="Surveying" {{ $work->status == 'Surveying' ? 'selected' : '' }}>Surveying</option>
                                        <option value="Reporting" {{ $work->status == 'Reporting' ? 'selected' : '' }}>Reporting</option>
                                        <option value="Checking" {{ $work->status == 'Checking' ? 'selected' : '' }}>Checking</option>
                                        <option value="Printing" {{ $work->status == 'Printing' ? 'selected' : '' }}>Printing</option>
                                        <option value="Completed" {{ $work->status == 'Completed' ? 'selected' : '' }}>Completed</option>
                                    </select>
                                    @if(in_array($work->status, ['New File', 'Surveying']))
                                        <button type="button" class="btn btn-success btn-sm done-btn" data-work-id="{{ $work->id }}" title="Advance to next status">Done</button>
                                    @elseif($work->status === 'Reporting')
                                        @if($work->assignee_reporter && !$work->reporting_started_at)
                                            <button type="button" class="btn btn-warning btn-sm start-reporting-btn" data-work-id="{{ $work->id }}" title="Start reporting timer">Start</button>
                                        @elseif($work->reporting_started_at && !$work->reporting_ended_at)
                                            <button type="button" class="btn btn-success btn-sm end-reporting-btn" data-work-id="{{ $work->id }}" title="Mark reporting done">Done</button>
                                        @endif
                                    @elseif($work->status === 'Checking')
                                        @if($work->assignee_checker && !$work->checking_started_at)
                                            <button type="button" class="btn btn-secondary btn-sm start-checking-btn" data-work-id="{{ $work->id }}" title="Start checking timer">Start</button>
                                        @elseif($work->checking_started_at && !$work->checking_ended_at)
                                            <button type="button" class="btn btn-success btn-sm end-checking-btn" data-work-id="{{ $work->id }}" title="Mark checking done">Done</button>
                                        @endif
                                    @elseif($work->status === 'Printing')
                                        <button type="button" class="btn btn-success btn-sm end-printing-btn" data-work-id="{{ $work->id }}" title="Mark printing done">Done</button>
                                    @endif
                                </div>
                            @else
                                <span class="badge badge-info">{{ $work->status }}</span>
                            @endif

                            <div class="d-flex flex-wrap align-items-center gap-1 mt-1">
                                @if($work->is_hold)
                                    <span class="badge badge-danger" style="font-size: 0.65rem;"><i class="fas fa-pause"></i> HOLD</span>
                                @endif
                                @if($work->valuer)
                                    <span class="badge badge-light border text-secondary" style="font-size: 0.65rem;">Valuer: {{ strtoupper($work->valuer) }}</span>
                                @endif
                                @if($work->result)
                                    <span class="badge {{ $work->result === 'Positive' ? 'badge-success' : ($work->result === 'Negative' ? 'badge-danger' : 'badge-secondary') }}" style="font-size: 0.65rem;">{{ $work->result }}</span>
                                @endif
                            </div>

                            @if(!auth()->user()->roles->contains('name', 'Bank Branch'))
                                <div class="mt-1 d-flex flex-wrap align-items-center gap-1">
                                    <div class="btn-group" role="group">
                                        <button type="button" class="btn btn-xs {{ $work->result === 'Positive' ? 'btn-success' : 'btn-outline-success' }} toggle-result-btn" data-work-id="{{ $work->id }}" data-current-result="{{ $work->result }}" data-target-result="Positive" title="Toggle Positive">+ve</button>
                                        <button type="button" class="btn btn-xs {{ $work->result === 'Negative' ? 'btn-danger' : 'btn-outline-danger' }} toggle-result-btn" data-work-id="{{ $work->id }}" data-current-result="{{ $work->result }}" data-target-result="Negative" title="Toggle Negative">-ve</button>
                                        <button type="button" class="btn btn-xs {{ $work->is_hold ? 'btn-danger' : 'btn-outline-secondary' }} toggle-hold-btn" data-work-id="{{ $work->id }}" data-is-hold="{{ $work->is_hold ? '1' : '0' }}" title="{{ $work->is_hold ? 'Release from Hold' : 'Place on Hold' }}">
                                            <i class="fas {{ $work->is_hold ? 'fa-play' : 'fa-pause' }}"></i>
                                        </button>
                                    </div>
                                    <div class="dropdown d-inline-block">
                                        <button class="btn btn-xs btn-outline-secondary dropdown-toggle" type="button" id="uploadDropdown{{ $work->id }}" data-bs-toggle="dropdown" data-bs-popper-config='{"strategy":"fixed"}' aria-expanded="false" title="Upload / Download Final Report">
                                            <i class="fas fa-file-upload"></i> Files
                                        </button>
                                        <div class="dropdown-menu p-3 shadow-lg" aria-labelledby="uploadDropdown{{ $work->id }}" style="min-width: 280px;">
                                            @if($work->final_report_word || $work->final_report_pdf)
                                                <div class="d-flex gap-2 mb-2 pb-2 border-bottom">
                                                    @if($work->final_report_word)
                                                        <a href="https://valuerkkda.com/public{{ Storage::url($work->final_report_word) }}" class="btn btn-outline-primary btn-sm flex-fill" target="_blank">Word</a>
                                                    @endif
                                                    @if($work->final_report_pdf)
                                                        <a href="https://valuerkkda.com/public{{ Storage::url($work->final_report_pdf) }}" class="btn btn-outline-danger btn-sm flex-fill" target="_blank">PDF</a>
                                                    @endif
                                                </div>
                                            @endif
                                            <form action="{{ route('works.uploadDocuments', $work->id) }}" method="POST" enctype="multipart/form-data">
                                                @csrf
                                                <div class="mb-2">
                                                    <label for="final_report_word_{{ $work->id }}" class="form-label">Word</label>
                                                    <input class="form-control form-control-sm" type="file" name="final_report_word" id="final_report_word_{{ $work->id }}" accept=".doc,.docx">
                                                </div>
                                                <div class="mb-2">
                                                    <label for="final_report_pdf_{{ $work->id }}" class="form-label">PDF</label>
                                                    <input class="form-control form-control-sm" type="file" name="final_report_pdf" id="final_report_pdf_{{ $work->id }}" accept=".pdf">
                                                </div>
                                                <button type="submit" class="btn btn-primary btn-sm w-100">Upload</button>
                                            </form>
                                        </div>
                                    </div>
                                </div>
                            @endif
                        </td>

                        <!-- 6. Checks (Printed + VDN) -->
                        <td>
                            <div class="form-check form-switch mb-1">
                                <input class="form-check-input printed-toggle" type="checkbox"
                                       data-work-id="{{ $work->id }}"
                                       {{ $work->is_printed ? 'checked' : '' }}
                                       @if(auth()->user()->roles->contains('name', 'Bank Branch')) disabled @endif>
                                <label class="form-check-label" style="font-size: 0.74rem;">
                                    Print: {{ $work->is_printed ? 'Yes' : 'No' }}
                                </label>
                            </div>
                            <div class="form-check form-switch">
                                <input class="form-check-input vdn-toggle" type="checkbox"
                                       data-work-id="{{ $work->id }}"
                                       {{ $work->is_vdn ? 'checked' : '' }}
                                       @if(auth()->user()->roles->contains('name', 'Bank Branch')) disabled @endif>
                                <label class="form-check-label" style="font-size: 0.74rem;">
                                    VDN: {{ $work->is_vdn ? 'Yes' : 'No' }}
                                </label>
                            </div>
                            @if($work->report_submit_date)
                                @php
                                    try {
                                        $rsd = is_string($work->report_submit_date) ? \Carbon\Carbon::parse($work->report_submit_date)->format('d/m/y') : $work->report_submit_date->format('d/m/y');
                                    } catch (\Exception $e) {
                                        $rsd = '—';
                                    }
                                @endphp
                                <small class="text-muted d-block" style="font-size: 0.68rem;">Sub: {{ $rsd }}</small>
                            @endif
                        </td>

                        <!-- 7. Actions -->
                        @if(!auth()->user()->roles->contains('name', 'Bank Branch'))
                        <td class="text-end">
                            <div class="d-inline-flex align-items-center gap-1">
                                <a href="{{ route('works.show', $work->id) }}" class="btn btn-sm btn-outline-primary" title="View Details">
                                    <i class="fas fa-eye"></i>
                                </a>
                                @if(auth()->user()->roles->contains('name', 'Super Admin') || auth()->user()->roles->contains('name', 'KKDA Admin') || auth()->user()->roles->contains('name', 'In-Charge'))
                                    <a href="{{ route('works.edit', $work->id) }}" class="btn btn-sm btn-outline-secondary" title="Edit Work">
                                        <i class="fas fa-pen"></i>
                                    </a>
                                @endif
                                <div class="dropdown d-inline-block">
                                    <button class="btn btn-sm btn-outline-secondary" type="button" data-bs-toggle="dropdown" data-bs-popper-config='{"strategy":"fixed"}' aria-expanded="false" title="More Actions">
                                        <i class="fas fa-ellipsis-v"></i>
                                    </button>
                                    <ul class="dropdown-menu dropdown-menu-end shadow-sm" style="font-size: 0.8rem;">
                                        @if(!auth()->user()->roles->contains('name', 'Delivery Person'))
                                            <li><a class="dropdown-item" href="{{ route('relatives.create', $work->id) }}"><i class="fas fa-user-plus mr-2 text-primary"></i>Add Relative</a></li>
                                        @endif
                                        @if(!auth()->user()->roles->contains('name', 'Delivery Person') && !auth()->user()->roles->contains('name', 'Surveyor'))
                                            <li><a class="dropdown-item" href="{{ route('report.select', ['workId' => $work->id]) }}"><i class="fas fa-file-alt mr-2 text-primary"></i>Create Report</a></li>
                                        @endif
                                        @if($work->report?->id)
                                            <li><a class="dropdown-item" href="{{ route('report.select_edit', $work->report->id) }}"><i class="fas fa-edit mr-2 text-warning"></i>Edit Report</a></li>
                                        @endif
                                        @if(!auth()->user()->roles->contains('name', 'Delivery Person') && !auth()->user()->roles->contains('name', 'Reporter') && !$work->inspection?->id)
                                            <li><a class="dropdown-item" href="{{ route('inspections.create', $work->id) }}"><i class="fas fa-map-marked-alt mr-2 text-secondary"></i>Add Survey</a></li>
                                        @endif
                                        @if($work->inspection?->id)
                                            <li><a class="dropdown-item" href="{{ route('inspections.show', $work->inspection->id) }}"><i class="fas fa-check-circle mr-2 text-success"></i>View Survey Report</a></li>
                                        @endif
                                        @if(auth()->user()->roles->contains('name', 'Super Admin') || auth()->user()->roles->contains('name', 'KKDA Admin') || auth()->user()->roles->contains('name', 'In-Charge') || auth()->user()->roles->contains('name', 'Reporter') || auth()->user()->roles->contains('name', 'Surveyor'))
                                            <li><a class="dropdown-item" href="{{ route('documents.create', $work->id) }}"><i class="fas fa-upload mr-2 text-info"></i>Upload Document</a></li>
                                        @endif
                                        @if(auth()->user()->roles->contains('name', 'Super Admin') || auth()->user()->roles->contains('name', 'KKDA Admin') || auth()->user()->roles->contains('name', 'In-Charge'))
                                            <li><hr class="dropdown-divider"></li>
                                            <li>
                                                <form action="{{ route('works.destroy', $work->id) }}" method="POST" onsubmit="return confirm('Are you sure?');">
                                                    @csrf
                                                    @method('DELETE')
                                                    <button type="submit" class="dropdown-item text-danger"><i class="fas fa-trash-alt mr-2"></i>Delete Work</button>
                                                </form>
                                            </li>
                                        @endif
                                    </ul>
                                </div>
                            </div>
                        </td>
                        @endif
                    </tr>
                    @endforeach
                </tbody>
            </table>
            </div>
        </div>
        
        <!-- Pagination Footer -->
        <div class="card-footer bg-light">
            <div class="d-flex justify-content-between align-items-center">
                <div class="text-muted">
                    Showing {{ $works->firstItem() ?? 0 }} to {{ $works->lastItem() ?? 0 }} of {{ $works->total() }} entries
                </div>
                <div>
                    {{ $works->links() }}
                </div>
            </div>
        </div>
    </div>

    @if(!$isBankBranch)
    <!-- Right-Side Filter Drawer Backdrop -->
    <div x-show="filterDrawerOpen" x-cloak
         x-transition:enter="transition ease-out duration-200"
         x-transition:enter-start="opacity-0"
         x-transition:enter-end="opacity-100"
         x-transition:leave="transition ease-in duration-150"
         x-transition:leave-start="opacity-100"
         x-transition:leave-end="opacity-0"
         @click="filterDrawerOpen = false"
         class="fixed inset-0 z-40 bg-slate-900/40 backdrop-blur-[1px]"></div>

    <!-- Right-Side Filter Drawer (Sidebar) -->
    <aside x-show="filterDrawerOpen" x-cloak
           x-transition:enter="transition ease-out duration-200 transform"
           x-transition:enter-start="translate-x-full"
           x-transition:enter-end="translate-x-0"
           x-transition:leave="transition ease-in duration-150 transform"
           x-transition:leave-start="translate-x-0"
           x-transition:leave-end="translate-x-full"
           class="fixed inset-y-0 right-0 z-50 flex w-full max-w-md flex-col border-l border-slate-300 bg-white shadow-2xl">
        <!-- Drawer Header -->
        <div class="flex items-center justify-between border-b border-slate-200 bg-[#f8fafc] px-5 py-4">
            <div class="flex items-center gap-2">
                <i class="fas fa-sliders-h text-[color:var(--saas-primary)]"></i>
                <h5 class="mb-0 font-weight-bold text-slate-900">Filter Works</h5>
                @if($activeFilterCount > 0)
                    <span class="badge bg-primary">{{ $activeFilterCount }} Active</span>
                @endif
            </div>
            <button type="button" @click="filterDrawerOpen = false"
                    class="flex h-8 w-8 items-center justify-center rounded-lg text-slate-400 hover:bg-slate-200/70 hover:text-slate-700">
                <i class="fas fa-times"></i>
            </button>
        </div>

        <!-- Drawer Body (Scrollable Form) -->
        <form id="worksDrawerFilterForm" method="GET" action="{{ route($filterRoute) }}" class="filter-form flex flex-1 flex-col overflow-hidden m-0">
            <div class="flex-1 overflow-y-auto p-5">
                <div class="row g-3">
                    <div class="col-12">
                        <label class="form-label">Search</label>
                        <input type="text" name="search" class="form-control form-control-sm"
                               placeholder="Applicant, Project, Status, Custom ID..." value="{{ request('search') }}">
                    </div>

                    <div class="col-6">
                        <label class="form-label">Status</label>
                        <select class="form-control form-control-sm" name="status">
                            <option value="">All Statuses</option>
                            <option value="New File" {{ request('status') == 'New File' ? 'selected' : '' }}>New File</option>
                            <option value="Surveying" {{ request('status') == 'Surveying' ? 'selected' : '' }}>Surveying</option>
                            <option value="Reporting" {{ request('status') == 'Reporting' ? 'selected' : '' }}>Reporting</option>
                            <option value="Checking" {{ request('status') == 'Checking' ? 'selected' : '' }}>Checking</option>
                            <option value="Printing" {{ request('status') == 'Printing' ? 'selected' : '' }}>Printing</option>
                            <option value="Completed" {{ request('status') == 'Completed' ? 'selected' : '' }}>Completed</option>
                        </select>
                    </div>

                    <div class="col-6">
                        <label class="form-label">Work Type</label>
                        <select class="form-control form-control-sm" name="work_type">
                            <option value="">All Work Types</option>
                            <option value="Valuation" {{ request('work_type') == 'Valuation' ? 'selected' : '' }}>Valuation</option>
                            <option value="Fair Rent Valuation" {{ request('work_type') == 'Fair Rent Valuation' ? 'selected' : '' }}>Fair Rent Valuation</option>
                            <option value="Estimate" {{ request('work_type') == 'Estimate' ? 'selected' : '' }}>Estimate</option>
                            <option value="Completion Certificate" {{ request('work_type') == 'Completion Certificate' ? 'selected' : '' }}>Completion Certificate</option>
                            <option value="Vetting" {{ request('work_type') == 'Vetting' ? 'selected' : '' }}>Vetting</option>
                        </select>
                    </div>

                    <div class="col-6">
                        <label class="form-label">Bank Name</label>
                        <select class="form-control form-control-sm" id="bank_name" name="bank_name">
                            <option value="">All Bank Names</option>
                            @php $bNamesList = $bankNames ?? \App\Models\BankName::orderBy('name')->pluck('name'); @endphp
                            @foreach($bNamesList as $bName)
                                <option value="{{ $bName }}" {{ request('bank_name') === $bName ? 'selected' : '' }}>{{ $bName }}</option>
                            @endforeach
                        </select>
                    </div>

                    <div class="col-6">
                        <label class="form-label">Bank Branch</label>
                        <select class="form-control form-control-sm" id="bank_branch" name="bank_branch">
                            <option value="">All Bank Branches</option>
                            @foreach($usersByRole['Bank Branch'] as $id => $name)
                                <option value="{{ $id }}" {{ (string)request('bank_branch') === (string)$id ? 'selected' : '' }}>{{ $name }}</option>
                            @endforeach
                        </select>
                    </div>

                    <div class="col-6">
                        <label class="form-label">Project Name</label>
                        <select class="form-control form-control-sm" id="project_name" name="project_name">
                            <option value="">All Projects</option>
                            @php $pNamesList = $projectNames ?? \App\Models\ProjectName::orderBy('name')->pluck('name'); @endphp
                            @foreach($pNamesList as $pName)
                                <option value="{{ $pName }}" {{ request('project_name') === $pName ? 'selected' : '' }}>{{ $pName }}</option>
                            @endforeach
                        </select>
                    </div>

                    <div class="col-6">
                        <label class="form-label">Source</label>
                        <input type="text" class="form-control form-control-sm" name="source" id="source" list="source_filter_list" placeholder="Search Source" value="{{ request('source') }}" autocomplete="off">
                        <datalist id="source_filter_list">
                            @php $sourcesFilterList = $sources ?? \App\Models\Source::orderBy('name')->pluck('name'); @endphp
                            @foreach($sourcesFilterList as $sName)
                                <option value="{{ $sName }}">{{ $sName }}</option>
                            @endforeach
                        </datalist>
                    </div>

                    <div class="col-6">
                        <label class="form-label">Payment Status</label>
                        <select class="form-control form-control-sm" name="payment_status">
                            <option value="">All Payment</option>
                            <option value="Payment Due" {{ request('payment_status') == 'Payment Due' ? 'selected' : '' }}>Payment Due</option>
                            <option value="Paid" {{ request('payment_status') == 'Paid' ? 'selected' : '' }}>Paid</option>
                        </select>
                    </div>

                    <div class="col-6">
                        <label class="form-label">Delivery Status</label>
                        <select class="form-control form-control-sm" name="delivery_status">
                            <option value="">All Delivery</option>
                            <option value="Delivery Due" {{ request('delivery_status') == 'Delivery Due' ? 'selected' : '' }}>Delivery Due</option>
                            <option value="Delivery Done" {{ request('delivery_status') == 'Delivery Done' ? 'selected' : '' }}>Delivery Done</option>
                        </select>
                    </div>

                    <div class="col-6">
                        <label class="form-label">Print Status</label>
                        <select class="form-control form-control-sm" name="is_printed">
                            <option value="">All Print</option>
                            <option value="1" {{ request('is_printed') == '1' ? 'selected' : '' }}>Printed</option>
                            <option value="0" {{ request('is_printed') == '0' ? 'selected' : '' }}>Not Printed</option>
                        </select>
                    </div>

                    <div class="col-6">
                        <label class="form-label">Result</label>
                        <select class="form-control form-control-sm" name="result">
                            <option value="">All Results</option>
                            <option value="Positive" {{ request('result') == 'Positive' ? 'selected' : '' }}>Positive</option>
                            <option value="Negative" {{ request('result') == 'Negative' ? 'selected' : '' }}>Negative</option>
                            <option value="Canceled" {{ request('result') == 'Canceled' ? 'selected' : '' }}>Canceled</option>
                            <option value="Return" {{ request('result') == 'Return' ? 'selected' : '' }}>Return</option>
                        </select>
                    </div>

                    <div class="col-6">
                        <label class="form-label">Hold Status</label>
                        <select class="form-control form-control-sm" name="is_hold">
                            <option value="">All (Hold &amp; Active)</option>
                            <option value="1" {{ request('is_hold') === '1' ? 'selected' : '' }}>On Hold</option>
                            <option value="0" {{ request('is_hold') === '0' ? 'selected' : '' }}>Not on Hold</option>
                        </select>
                    </div>

                    <div class="col-6">
                        <label class="form-label">Valuer</label>
                        <select class="form-control form-control-sm" name="valuer">
                            <option value="">All Valuers</option>
                            <option value="a" {{ request('valuer') == 'a' ? 'selected' : '' }}>A</option>
                            <option value="b" {{ request('valuer') == 'b' ? 'selected' : '' }}>B</option>
                            <option value="c" {{ request('valuer') == 'c' ? 'selected' : '' }}>C</option>
                            <option value="d" {{ request('valuer') == 'd' ? 'selected' : '' }}>D</option>
                        </select>
                    </div>

                    <div class="col-6">
                        <label class="form-label">Created (From)</label>
                        <input type="date" class="form-control form-control-sm" name="created_date_from" value="{{ request('created_date_from') }}">
                    </div>

                    <div class="col-6">
                        <label class="form-label">Created (To)</label>
                        <input type="date" class="form-control form-control-sm" name="created_date_to" value="{{ request('created_date_to') }}">
                    </div>

                    <div class="col-6">
                        <label class="form-label">Report Submit (From)</label>
                        <input type="date" class="form-control form-control-sm" name="report_submit_date_from" value="{{ request('report_submit_date_from') }}">
                    </div>

                    <div class="col-6">
                        <label class="form-label">Report Submit (To)</label>
                        <input type="date" class="form-control form-control-sm" name="report_submit_date_to" value="{{ request('report_submit_date_to') }}">
                    </div>
                </div>
            </div>

            <!-- Drawer Footer -->
            <div class="flex items-center justify-between gap-2 border-t border-slate-200 bg-[#f8fafc] px-5 py-3">
                <a href="{{ route($filterRoute) }}" class="btn btn-outline-secondary btn-sm">
                    <i class="fas fa-undo"></i> Reset All
                </a>
                <button type="submit" class="btn btn-primary btn-sm px-4">
                    <i class="fas fa-check"></i> Apply Filters
                </button>
            </div>
        </form>
    </aside>
    @endif
</div>

<script>
document.addEventListener('DOMContentLoaded', function() {
    // Handle status dropdown changes
    document.querySelectorAll('.status-select').forEach(function(select) {
        select.addEventListener('change', function() {
            const workId = this.getAttribute('data-work-id');
            const newStatus = this.value;
            
            fetch(`/works/${workId}/update-status`, {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || '{{ csrf_token() }}'
                },
                body: JSON.stringify({
                    status: newStatus
                })
            })
            .then(response => response.json())
            .then(data => {
                if (data.success) {
                    // Optionally show a success message
                    console.log('Status updated successfully');
                    // Reload the page to reflect changes
                    location.reload();
                } else {
                    alert('Error: ' + data.message);
                    // Reload to revert change
                    location.reload();
                }
            })
            .catch(error => {
                console.error('Error:', error);
                alert('An error occurred while updating status');
                location.reload();
            });
        });
    });

    // Handle Done button - advance to next status
    document.querySelectorAll('.done-btn').forEach(function(btn) {
        btn.addEventListener('click', function() {
            const workId = this.getAttribute('data-work-id');
            const btn = this;
            btn.disabled = true;
            btn.textContent = '...';

            fetch(`/works/${workId}/advance-status`, {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || '{{ csrf_token() }}'
                },
                body: JSON.stringify({})
            })
            .then(response => response.json())
            .then(data => {
                if (data.success) {
                    location.reload();
                } else {
                    alert('Error: ' + data.message);
                    btn.disabled = false;
                    btn.textContent = 'Done';
                }
            })
            .catch(error => {
                console.error('Error:', error);
                alert('An error occurred while advancing status');
                btn.disabled = false;
                btn.textContent = 'Done';
            });
        });
    });

    // Helper for time-tracking button fetch
    function postTimeAction(url, btn, originalText) {
        btn.disabled = true;
        btn.textContent = '...';
        fetch(url, {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json',
                'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || '{{ csrf_token() }}'
            },
            body: JSON.stringify({})
        })
        .then(response => response.json())
        .then(data => {
            if (data.success) {
                location.reload();
            } else {
                alert('Error: ' + data.message);
                btn.disabled = false;
                btn.textContent = originalText;
            }
        })
        .catch(error => {
            console.error('Error:', error);
            alert('An error occurred');
            btn.disabled = false;
            btn.textContent = originalText;
        });
    }

    document.querySelectorAll('.start-reporting-btn').forEach(function(btn) {
        btn.addEventListener('click', function() {
            postTimeAction(`/works/${this.getAttribute('data-work-id')}/start-reporting`, this, 'Start Reporting');
        });
    });
    document.querySelectorAll('.end-reporting-btn').forEach(function(btn) {
        btn.addEventListener('click', function() {
            postTimeAction(`/works/${this.getAttribute('data-work-id')}/end-reporting`, this, 'Reporting Done');
        });
    });
    document.querySelectorAll('.start-checking-btn').forEach(function(btn) {
        btn.addEventListener('click', function() {
            postTimeAction(`/works/${this.getAttribute('data-work-id')}/start-checking`, this, 'Start Checking');
        });
    });
    document.querySelectorAll('.end-checking-btn').forEach(function(btn) {
        btn.addEventListener('click', function() {
            postTimeAction(`/works/${this.getAttribute('data-work-id')}/end-checking`, this, 'End Checking');
        });
    });
    document.querySelectorAll('.end-printing-btn').forEach(function(btn) {
        btn.addEventListener('click', function() {
            postTimeAction(`/works/${this.getAttribute('data-work-id')}/end-printing`, this, 'Printing Done');
        });
    });

    // Handle printed checkbox toggle
    document.querySelectorAll('.printed-toggle').forEach(function(checkbox) {
        checkbox.addEventListener('change', function() {
            const workId = this.getAttribute('data-work-id');
            const isPrinted = this.checked;
            
            fetch(`/works/${workId}/toggle-printed`, {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || '{{ csrf_token() }}'
                },
                body: JSON.stringify({
                    is_printed: isPrinted
                })
            })
            .then(response => response.json())
            .then(data => {
                if (data.success) {
                    // Reload to show report_submit_date when printed
                    location.reload();
                } else {
                    alert('Error: ' + data.message);
                    // Revert checkbox
                    this.checked = !isPrinted;
                }
            })
            .catch(error => {
                console.error('Error:', error);
                alert('An error occurred while updating print status');
                // Revert checkbox
                this.checked = !isPrinted;
            });
        });
    });

    // Handle VDN checkbox toggle
    document.querySelectorAll('.vdn-toggle').forEach(function(checkbox) {
        checkbox.addEventListener('change', function() {
            const workId = this.getAttribute('data-work-id');
            const isVdn = this.checked;
            
            fetch(`/works/${workId}/toggle-vdn`, {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || '{{ csrf_token() }}'
                },
                body: JSON.stringify({
                    is_vdn: isVdn
                })
            })
            .then(response => response.json())
            .then(data => {
                if (data.success) {
                    // Update the label text
                    const label = this.nextElementSibling;
                    if (label) {
                        label.textContent = isVdn ? 'VD' : '';
                    }
                } else {
                    alert('Error: ' + data.message);
                    // Revert checkbox
                    this.checked = !isVdn;
                }
            })
            .catch(error => {
                console.error('Error:', error);
                alert('An error occurred while updating VDN status');
                // Revert checkbox
                this.checked = !isVdn;
            });
        });
    });

    // Handle Toggle Result
    document.querySelectorAll('.toggle-result-btn').forEach(function(btn) {
        btn.addEventListener('click', function() {
            const workId = this.getAttribute('data-work-id');
            const currentResult = this.getAttribute('data-current-result');
            const targetResult = this.getAttribute('data-target-result');
            
            let newResult = targetResult;
            let remarks = null;
    
            if (currentResult === targetResult) {
                newResult = 'null';
            } else {
                if (targetResult === 'Negative') {
                    remarks = prompt(`Please enter remarks for marking this work as ${targetResult}:`);
                    if (remarks === null) {
                        return;
                    }
                    if (remarks.trim() === '') {
                        alert('Remarks are required for Negative result.');
                        return;
                    }
                } else {
                    remarks = prompt(`Please enter remarks for marking this work as ${targetResult} (optional):`);
                    if (remarks === null) {
                        return;
                    }
                }
            }
    
            fetch(`/works/${workId}/toggle-result`, {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || '{{ csrf_token() }}'
                },
                body: JSON.stringify({
                    result: newResult,
                    remarks: remarks
                })
            })
            .then(response => response.json())
            .then(data => {
                if (data.success) {
                    location.reload();
                } else {
                    alert('Error: ' + data.message);
                }
            })
            .catch(error => {
                console.error('Error:', error);
                alert('An error occurred while updating the result');
            });
        });
    });

    // Handle Toggle Hold
    document.querySelectorAll('.toggle-hold-btn').forEach(function(btn) {
        btn.addEventListener('click', function() {
            const workId = this.getAttribute('data-work-id');
            const isCurrentlyHold = this.getAttribute('data-is-hold') === '1';
            const willBeHold = !isCurrentlyHold;
            
            let remarks = null;
            if (willBeHold) {
                remarks = prompt('Please enter remarks for placing this work on Hold (optional):');
                if (remarks === null) {
                    return; // User cancelled
                }
            } else {
                if (!confirm('Are you sure you want to release this work from Hold?')) {
                    return;
                }
            }
    
            fetch(`/works/${workId}/toggle-hold`, {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || '{{ csrf_token() }}'
                },
                body: JSON.stringify({
                    is_hold: willBeHold ? 1 : 0,
                    remarks: remarks
                })
            })
            .then(response => response.json())
            .then(data => {
                if (data.success) {
                    location.reload();
                } else {
                    alert('Error: ' + data.message);
                }
            })
            .catch(error => {
                console.error('Error:', error);
                alert('An error occurred while updating Hold status');
            });
        });
    });

    // Handle CSV export button
    const exportBtn = document.getElementById('export-csv-btn');
    if (exportBtn) {
        exportBtn.addEventListener('click', function() {
            const form = document.querySelector('.filter-form');
            if (!form) return;
            
            // Collect all form data
            const formData = new FormData(form);
            const params = new URLSearchParams();
            
            // Add all form fields to params
            for (const [key, value] of formData.entries()) {
                if (value) {
                    params.append(key, value);
                }
            }
            
            // Build export URL with all query parameters
            const exportUrl = '{{ route("works.export") }}' + '?' + params.toString();
            
            // Open export URL in new window/tab to trigger download
            window.location.href = exportUrl;
        });
    }
});
</script>
@endsection
