@extends('layouts.app')

@section('header', 'Project Names')
@section('subheader', 'Autocomplete suggestions for works, linked with banks & branches.')

@section('header_actions')
    <a href="{{ route('project-names.create') }}" class="btn btn-primary btn-sm">
        <i class="fas fa-plus"></i> Add New Project Name
    </a>
@endsection

@section('content')
@php
    $projectFilterCount = collect([request('search'), request('type'), request('bank_name'), request('bank_branch')])->filter()->count();
@endphp
<div class="mx-auto max-w-7xl space-y-4" x-data="{ filterDrawerOpen: false }" @keydown.escape.window="filterDrawerOpen = false">
    <!-- Mobile quick action -->
    <div class="sm:hidden">
        <a href="{{ route('project-names.create') }}" class="btn btn-primary btn-sm w-full">
            <i class="fas fa-plus"></i> Add New Project Name
        </a>
    </div>

    <!-- Flash Messages -->
    @if(session('success'))
        <div class="alert alert-success alert-dismissible fade show shadow-sm" role="alert">
            <i class="fas fa-check-circle mr-2"></i><strong>Success:</strong> {{ session('success') }}
            <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
        </div>
    @endif

    @if($errors->any())
        <div class="alert alert-danger alert-dismissible fade show shadow-sm" role="alert">
            <i class="fas fa-exclamation-circle mr-2"></i>
            @foreach($errors->all() as $error)
                <span>{{ $error }}</span>
            @endforeach
            <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
        </div>
    @endif

    <!-- Unified Data Table Card -->
    <div class="card shadow-sm overflow-hidden">
        <div class="card-header d-flex flex-wrap justify-content-between align-items-center gap-3">
            <div class="d-flex align-items-center gap-2">
                <h5 class="mb-0 font-weight-bold text-slate-900">Project Names Directory</h5>
                <span class="badge bg-primary">{{ $projectNames->total() }} Total</span>
            </div>

            <div class="d-flex flex-wrap align-items-center gap-2 w-full sm:w-auto">
                <form method="GET" action="{{ route('project-names.index') }}" class="d-flex align-items-center gap-1.5 m-0 flex-1 sm:flex-initial">
                    @if(request('type'))<input type="hidden" name="type" value="{{ request('type') }}">@endif
                    @if(request('bank_name'))<input type="hidden" name="bank_name" value="{{ request('bank_name') }}">@endif
                    <input type="text" name="search" class="form-control form-control-sm flex-1 sm:w-56"
                           placeholder="Search project or bank..." value="{{ request('search') }}">
                    <button type="submit" class="btn btn-outline-secondary btn-sm" title="Search">
                        <i class="fas fa-search"></i>
                    </button>
                </form>

                <button type="button" @click="filterDrawerOpen = true" class="btn btn-outline-secondary btn-sm">
                    <i class="fas fa-sliders-h text-[color:var(--saas-primary)]"></i> Filters
                    @if($projectFilterCount > 0)
                        <span class="badge bg-primary ms-1">{{ $projectFilterCount }}</span>
                    @endif
                </button>
            </div>
        </div>
        <div class="table-responsive">
            <table class="table table-hover table-striped mb-0">
                <thead class="thead-light">
                    <tr>
                        <th class="text-center" style="width: 50px;">#</th>
                        <th>Project Name</th>
                        <th style="min-width: 170px;">Bank / Branch</th>
                        <th class="text-center" style="width: 130px;">Project Type</th>
                        <th class="text-right" style="width: 130px;">Project Rate</th>
                        <th class="text-center" style="width: 140px;">Linked Works</th>
                        <th class="text-center" style="width: 140px;">Updated At</th>
                        <th class="text-center" style="width: 160px;">Actions</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($projectNames as $index => $projectName)
                        <tr>
                            <td class="text-center align-middle font-weight-bold text-muted">
                                {{ $projectNames->firstItem() + $index }}
                            </td>
                            <td class="align-middle font-weight-bold text-dark" style="font-size: 1rem;">
                                {{ $projectName->name }}
                            </td>
                            <td class="align-middle">
                                @if($projectName->bank_name)
                                    <div class="font-weight-bold text-dark" style="font-size: 0.92rem;">
                                        <i class="fas fa-university text-primary mr-1" style="font-size: 0.85rem;"></i>{{ $projectName->bank_name }}
                                    </div>
                                @endif
                                <div class="{{ $projectName->bank_name ? 'small text-muted mt-1' : 'text-muted' }}">
                                    @if($projectName->bankBranch)
                                        <i class="fas fa-code-branch text-info mr-1" style="font-size: 0.75rem;"></i>{{ $projectName->bankBranch->name }}
                                    @else
                                        {{ $projectName->bank_name ? 'No branch' : '—' }}
                                    @endif
                                </div>
                            </td>
                            <td class="text-center align-middle">
                                @if($projectName->project_type === 'Approved')
                                    <span class="badge badge-success px-2 py-1 font-weight-bold" style="font-size: 0.82rem;">
                                        <i class="fas fa-check-circle mr-1"></i>Approved
                                    </span>
                                @elseif($projectName->project_type === 'Screen')
                                    <span class="badge badge-warning px-2 py-1 font-weight-bold text-dark" style="font-size: 0.82rem;">
                                        <i class="fas fa-desktop mr-1"></i>Screen
                                    </span>
                                @else
                                    <span class="badge badge-secondary px-2 py-1 font-weight-bold" style="font-size: 0.82rem;">
                                        {{ $projectName->project_type ?? 'Normal' }}
                                    </span>
                                @endif
                            </td>
                            <td class="text-right align-middle font-weight-bold text-dark">
                                @if(!is_null($projectName->project_rate))
                                    ₹ {{ number_format($projectName->project_rate, 2) }}
                                @else
                                    <span class="text-muted font-weight-normal">—</span>
                                @endif
                            </td>
                            <td class="text-center align-middle">
                                @if($projectName->works_count > 0)
                                    <a href="{{ route('works.index', ['project_name' => $projectName->name]) }}" 
                                       class="badge badge-info px-2 py-1 font-weight-bold text-white text-decoration-none shadow-sm project-work-link" 
                                       style="font-size: 0.85rem; cursor: pointer; transition: all 0.2s;" 
                                       title="View {{ number_format($projectName->works_count) }} {{ Str::plural('work', $projectName->works_count) }} for {{ $projectName->name }}">
                                        <i class="fas fa-file-alt mr-1"></i>{{ number_format($projectName->works_count) }}
                                        <i class="fas fa-external-link-alt ml-1" style="font-size: 0.68rem; opacity: 0.85;"></i>
                                    </a>
                                @else
                                    <a href="{{ route('works.index', ['project_name' => $projectName->name]) }}" 
                                       class="text-muted font-weight-normal text-decoration-none" 
                                       title="0 works linked. Click to view works page">
                                        —
                                    </a>
                                @endif
                            </td>
                            <td class="text-center align-middle" title="{{ $projectName->updated_at ? \Carbon\Carbon::parse($projectName->updated_at)->diffForHumans() : '' }}">
                                @if($projectName->updated_at)
                                    <span class="text-dark font-weight-bold" style="font-size: 0.88rem;">
                                        {{ \Carbon\Carbon::parse($projectName->updated_at)->format('d/m/Y') }}
                                    </span>
                                    <br>
                                    <small class="text-muted">{{ \Carbon\Carbon::parse($projectName->updated_at)->format('h:i A') }}</small>
                                @else
                                    <span class="text-muted font-weight-normal">—</span>
                                @endif
                            </td>
                            <td class="text-center align-middle">
                                <div class="d-flex justify-content-center align-items-center">
                                    <a href="{{ route('project-names.edit', $projectName->id) }}" 
                                       class="btn btn-sm btn-info text-white mr-2 shadow-sm font-weight-bold px-3 py-1"
                                       style="border-radius: 6px; background-color: #0284c7; border-color: #0284c7;">
                                       <i class="fas fa-edit mr-1"></i> Edit
                                    </a>
                                    <form action="{{ route('project-names.destroy', $projectName->id) }}" method="POST" class="d-inline" onsubmit="return confirm('Are you sure you want to delete \'{{ addslashes($projectName->name) }}\'?')">
                                        @csrf
                                        @method('DELETE')
                                        <button type="submit" 
                                                class="btn btn-sm btn-danger shadow-sm font-weight-bold px-3 py-1"
                                                style="border-radius: 6px; background-color: #dc2626; border-color: #dc2626;">
                                            <i class="fas fa-trash-alt mr-1"></i> Delete
                                        </button>
                                    </form>
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="8" class="text-center py-5 text-muted">
                                <i class="fas fa-folder-open fa-3x mb-3 text-secondary d-block"></i>
                                @if(request('search') || request('type') || request('bank_name'))
                                    <p class="mb-2 font-weight-bold">No project names match your filter.</p>
                                    <a href="{{ route('project-names.index') }}" class="btn btn-sm btn-outline-primary">Clear Filter</a>
                                @else
                                    <p class="mb-2 font-weight-bold">No project names found.</p>
                                    <a href="{{ route('project-names.create') }}" class="btn btn-sm btn-primary">Add your first project name</a>
                                @endif
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        @if($projectNames->hasPages())
            <div class="card-footer bg-white border-top py-3 d-flex justify-content-between align-items-center flex-wrap">
                <div class="text-muted small mb-2 mb-md-0">
                    Showing {{ $projectNames->firstItem() }} to {{ $projectNames->lastItem() }} of {{ $projectNames->total() }} entries
                </div>
                <div>
                    {{ $projectNames->links('pagination::bootstrap-4') }}
                </div>
            </div>
        @endif
    </div>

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
           class="fixed inset-y-0 right-0 z-50 flex w-full max-w-sm flex-col border-l border-slate-300 bg-white shadow-2xl">
        <div class="flex items-center justify-between border-b border-slate-200 bg-[#f8fafc] px-5 py-4">
            <div class="flex items-center gap-2">
                <i class="fas fa-sliders-h text-[color:var(--saas-primary)]"></i>
                <h5 class="mb-0 font-weight-bold text-slate-900">Filter Project Names</h5>
            </div>
            <button type="button" @click="filterDrawerOpen = false"
                    class="flex h-8 w-8 items-center justify-center rounded-lg text-slate-400 hover:bg-slate-200/70 hover:text-slate-700">
                <i class="fas fa-times"></i>
            </button>
        </div>

        <form method="GET" action="{{ route('project-names.index') }}" class="flex flex-1 flex-col overflow-hidden m-0">
            <div class="flex-1 overflow-y-auto p-5 space-y-4">
                <div>
                    <label class="form-label">Search</label>
                    <input type="text" name="search" class="form-control form-control-sm"
                           placeholder="Search project or bank..." value="{{ request('search') }}">
                </div>
                <div>
                    <label class="form-label">Project Type</label>
                    <select name="type" class="form-control form-control-sm">
                        <option value="">All Project Types</option>
                        @foreach($types as $type)
                            <option value="{{ $type }}" {{ request('type') === $type ? 'selected' : '' }}>{{ $type }}</option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label class="form-label">Bank Name</label>
                    <select name="bank_name" class="form-control form-control-sm">
                        <option value="">All Banks</option>
                        @if(isset($bankNames))
                            @foreach($bankNames as $bn)
                                <option value="{{ $bn->name }}" {{ request('bank_name') === $bn->name ? 'selected' : '' }}>{{ $bn->name }}</option>
                            @endforeach
                        @endif
                    </select>
                </div>
            </div>
            <div class="flex items-center justify-between gap-2 border-t border-slate-200 bg-[#f8fafc] px-5 py-3">
                <a href="{{ route('project-names.index') }}" class="btn btn-outline-secondary btn-sm">
                    <i class="fas fa-undo"></i> Reset
                </a>
                <button type="submit" class="btn btn-primary btn-sm px-4">
                    <i class="fas fa-check"></i> Apply Filters
                </button>
            </div>
        </form>
    </aside>
</div>
@endsection
