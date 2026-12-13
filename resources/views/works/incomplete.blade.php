@extends('layouts.app')

@section('header', 'Incomplete Works')
@section('subheader', 'Monitor and track ongoing tasks across different age categories.')

@section('header_actions')
    @if(auth()->user()->roles->contains('name', 'Super Admin') || 
        auth()->user()->roles->contains('name', 'KKDA Admin'))
        <a href="{{ route('works.user-incomplete') }}" class="btn btn-outline-secondary btn-sm">
            <i class="fas fa-user-clock text-[color:var(--saas-primary)]"></i> By User Report
        </a>
        <button type="button" class="btn btn-success btn-sm" id="export-csv-btn">
            <i class="fas fa-file-csv"></i> Export CSV
        </button>
    @endif
@endsection

@section('content')
@php
    $activeIncompleteFilters = collect([
        request('bank_branch'),
        request('month') && request('month') !== now()->format('Y-m') ? request('month') : null,
        request('search'),
    ])->filter()->count();
@endphp
<div class="mx-auto max-w-7xl space-y-5" x-data="{ filterDrawerOpen: false }" @keydown.escape.window="filterDrawerOpen = false">
    <!-- Mobile quick actions -->
    @if(auth()->user()->roles->contains('name', 'Super Admin') || auth()->user()->roles->contains('name', 'KKDA Admin'))
    <div class="flex flex-wrap gap-2 sm:hidden">
        <a href="{{ route('works.user-incomplete') }}" class="btn btn-outline-secondary btn-sm flex-1">
            <i class="fas fa-user-clock"></i> By User Report
        </a>
        <button type="button" class="btn btn-success btn-sm flex-1" onclick="document.getElementById('export-csv-btn')?.click()">
            <i class="fas fa-file-csv"></i> Export CSV
        </button>
    </div>
    @endif

    <!-- KPI Cards (Tabs) -->
    <div class="row g-3">
        <!-- Recent -->
        <div class="col-md-4 mb-3 mb-md-0">
            <a href="{{ route('works.incomplete', ['month' => $month, 'tab' => 'recent', 'search' => request('search'), 'bank_branch' => request('bank_branch')]) }}" class="text-decoration-none block-link">
                <div class="kpi-card {{ $tab === 'recent' ? 'active-recent' : '' }}">
                    <div class="d-flex align-items-center justify-content-between">
                        <div>
                            <p class="kpi-subtitle text-info mb-1">< 5 DAYS</p>
                            <h4 class="kpi-title text-dark mb-0">Recent Tasks</h4>
                        </div>
                        <div class="kpi-number text-info">
                            {{ $recentCount }}
                        </div>
                    </div>
                    <div class="kpi-bar bg-info mt-3" style="width: {{ $recentCount > 0 ? '100%' : '10%' }}; opacity: 0.2;"></div>
                </div>
            </a>
        </div>
        
        <!-- Old -->
        <div class="col-md-4 mb-3 mb-md-0">
            <a href="{{ route('works.incomplete', ['month' => $month, 'tab' => 'old', 'search' => request('search'), 'bank_branch' => request('bank_branch')]) }}" class="text-decoration-none block-link">
                <div class="kpi-card {{ $tab === 'old' ? 'active-old' : '' }}">
                    <div class="d-flex align-items-center justify-content-between">
                        <div>
                            <p class="kpi-subtitle text-warning mb-1">5 - 9 DAYS</p>
                            <h4 class="kpi-title text-dark mb-0">Aging Tasks</h4>
                        </div>
                        <div class="kpi-number text-warning">
                            {{ $oldCount }}
                        </div>
                    </div>
                    <div class="kpi-bar bg-warning mt-3" style="width: {{ $oldCount > 0 ? '100%' : '10%' }}; opacity: 0.4;"></div>
                </div>
            </a>
        </div>

        <!-- Very Old -->
        <div class="col-md-4">
            <a href="{{ route('works.incomplete', ['month' => $month, 'tab' => 'very_old', 'search' => request('search'), 'bank_branch' => request('bank_branch')]) }}" class="text-decoration-none block-link">
                <div class="kpi-card {{ $tab === 'very_old' ? 'active-very-old' : '' }}">
                    <div class="d-flex align-items-center justify-content-between">
                        <div>
                            <p class="kpi-subtitle text-danger mb-1">10+ DAYS</p>
                            <h4 class="kpi-title text-dark mb-0">Critical Tasks</h4>
                        </div>
                        <div class="kpi-number text-danger">
                            {{ $veryOldCount }}
                        </div>
                    </div>
                    <div class="kpi-bar bg-danger mt-3" style="width: {{ $veryOldCount > 0 ? '100%' : '10%' }}; opacity: 0.2;"></div>
                </div>
            </a>
        </div>
    </div>

    <!-- Main Data Table -->
    <div class="card data-card shadow-sm overflow-hidden">
        <div class="card-header d-flex flex-wrap justify-content-between align-items-center gap-3">
            <div class="d-flex align-items-center gap-2">
                <h5 class="mb-0 font-weight-bolder text-slate-900">Task List</h5>
                @if($tab === 'recent') <span class="badge bg-info">Recent</span>
                @elseif($tab === 'old') <span class="badge bg-warning">Aging (5–9d)</span>
                @elseif($tab === 'very_old') <span class="badge bg-danger">Critical (10+d)</span>
                @endif
            </div>

            <div class="d-flex flex-wrap align-items-center gap-2 w-full sm:w-auto">
                <form method="GET" action="{{ route('works.incomplete') }}" class="d-flex align-items-center gap-1.5 m-0 flex-1 sm:flex-initial">
                    <input type="hidden" name="month" value="{{ $month }}">
                    <input type="hidden" name="tab" value="{{ $tab }}">
                    @if(request('bank_branch'))
                        <input type="hidden" name="bank_branch" value="{{ request('bank_branch') }}">
                    @endif
                    <input type="text" name="search" class="form-control form-control-sm flex-1 sm:w-56"
                           placeholder="Search applicant, ID..." value="{{ request('search') }}">
                    <button type="submit" class="btn btn-outline-secondary btn-sm" title="Search">
                        <i class="fas fa-search"></i>
                    </button>
                </form>

                <button type="button" @click="filterDrawerOpen = true" class="btn btn-outline-secondary btn-sm">
                    <i class="fas fa-sliders-h text-[color:var(--saas-primary)]"></i> Filters
                    @if($activeIncompleteFilters > 0)
                        <span class="badge bg-primary ms-1">{{ $activeIncompleteFilters }}</span>
                    @endif
                </button>
            </div>
        </div>
        
        <div class="card-body p-0">
            <div class="table-responsive">
                <table class="table premium-table align-middle mb-0">
                    <thead>
                        <tr>
                            <th class="pl-4">Age</th>
                            <th>Details</th>
                            <th>Applicant</th>
                            <th>Bank Branch</th>
                            <th>Valuation Values</th>
                            <th>Status</th>
                            <th>Team</th>
                            <th class="pr-4 text-end">Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($works as $work)
                            @php
                                $daysOld = max(0, intval($work->created_at->startOfDay()->diffInDays(now()->startOfDay())));
                                $badgeClass = 'bg-info-soft text-info';
                                if($daysOld >= 10) $badgeClass = 'bg-danger-soft text-danger';
                                elseif($daysOld >= 5) $badgeClass = 'bg-warning-soft text-warning';
                            @endphp
                            <tr class="table-row-animate">
                                <td class="pl-4">
                                    <span class="premium-badge {{ $badgeClass }}">
                                        {{ $daysOld }} {{ $daysOld == 1 ? 'Day' : 'Days' }}
                                    </span>
                                </td>
                                <td>
                                    <div class="font-weight-bolder text-dark">{{ $work->custom_id ?? 'N/A' }}</div>
                                    <div class="text-muted small">
                                        <i class="far fa-calendar-alt mr-1"></i> {{ $work->created_at->format('d M, Y') }}
                                    </div>
                                </td>
                                <td>
                                    <div class="font-weight-bold text-dark">{{ $work->name_of_applicant }}</div>
                                    @if($work->project_name)
                                        <div class="text-muted small text-truncate" style="max-width: 200px;">{{ $work->project_name }}</div>
                                    @endif
                                </td>
                                <td>
                                    @if($work->bankBranch)
                                        <div class="font-weight-bold text-dark">{{ $work->bankBranch->name }}</div>
                                    @else
                                        <span class="text-muted small">N/A</span>
                                    @endif
                                </td>
                                <td>
                                    <div class="text-xs text-slate-600" style="line-height: 1.45;">
                                        <span><strong>FMV:</strong> {{ $work->actual_value !== null ? number_format($work->actual_value, 0) : '—' }}</span> ·
                                        <span><strong>RV:</strong> {{ $work->realised_value !== null ? number_format($work->realised_value, 0) : '—' }}</span> ·
                                        <span><strong>DV:</strong> {{ $work->fair_market_value !== null ? number_format($work->fair_market_value, 0) : '—' }}</span>
                                    </div>
                                </td>
                                <td>
                                    <div class="d-flex flex-column align-items-start">
                                        <span class="badge badge-light border border-secondary text-secondary mb-1 px-2 py-1">{{ $work->status }}</span>
                                        @if($work->result)
                                            <span class="badge badge-dark px-2 py-1">{{ $work->result }}</span>
                                        @endif
                                    </div>
                                </td>
                                <td>
                                    <div class="team-avatars">
                                        @if($work->surveyor)<div class="avatar" title="Surveyor: {{ $work->surveyor->name }}">{{ substr($work->surveyor->name, 0, 1) }}</div>@endif
                                        @if($work->reporter)<div class="avatar bg-primary" title="Reporter: {{ $work->reporter->name }}">{{ substr($work->reporter->name, 0, 1) }}</div>@endif
                                        @if($work->checker)<div class="avatar bg-success" title="Checker: {{ $work->checker->name }}">{{ substr($work->checker->name, 0, 1) }}</div>@endif
                                        @if(!$work->surveyor && !$work->reporter && !$work->checker)
                                            <span class="text-muted small">Unassigned</span>
                                        @endif
                                    </div>
                                </td>
                                <td class="pr-4 text-end">
                                    <div class="d-inline-flex align-items-center gap-1">
                                        <a href="{{ route('works.show', $work->id) }}" class="btn btn-sm btn-outline-primary" title="View"><i class="fas fa-eye"></i></a>
                                        <a href="{{ route('works.edit', $work->id) }}" class="btn btn-sm btn-outline-secondary" title="Edit"><i class="fas fa-pen"></i></a>
                                    </div>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="8" class="text-center py-5">
                                    <div class="empty-state">
                                        <div class="empty-icon bg-light rounded-circle mx-auto mb-3 d-flex align-items-center justify-content-center" style="width: 80px; height: 80px;">
                                            <i class="fas fa-check-circle fa-2x text-success" style="opacity: 0.5;"></i>
                                        </div>
                                        <h5 class="font-weight-bold text-dark">All Caught Up!</h5>
                                        <p class="text-muted">There are no tasks pending in this category.</p>
                                    </div>
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
        
        @if($works->hasPages())
        <div class="card-footer bg-white border-top border-light py-3 px-4 d-flex flex-column flex-md-row justify-content-between align-items-center">
            <small class="text-muted font-weight-bold mb-3 mb-md-0">
                Showing {{ $works->firstItem() ?? 0 }} to {{ $works->lastItem() ?? 0 }} of {{ $works->total() }} entries
            </small>
            <div class="custom-pagination">
                {{ $works->links() }}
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
                <h5 class="mb-0 font-weight-bold text-slate-900">Filter Incomplete Works</h5>
            </div>
            <button type="button" @click="filterDrawerOpen = false"
                    class="flex h-8 w-8 items-center justify-center rounded-lg text-slate-400 hover:bg-slate-200/70 hover:text-slate-700">
                <i class="fas fa-times"></i>
            </button>
        </div>

        <form method="GET" action="{{ route('works.incomplete') }}" class="flex flex-1 flex-col overflow-hidden m-0">
            <input type="hidden" name="tab" value="{{ $tab }}">
            <div class="flex-1 overflow-y-auto p-5 space-y-4">
                <div>
                    <label class="form-label">Search</label>
                    <input type="text" name="search" class="form-control form-control-sm"
                           placeholder="Search applicant, ID..." value="{{ request('search') }}">
                </div>
                <div>
                    <label class="form-label">Bank Branch</label>
                    <select name="bank_branch" class="form-control form-control-sm">
                        <option value="">All Branches</option>
                        @foreach($usersByRole['Bank Branch'] as $id => $name)
                            <option value="{{ $id }}" {{ (string)request('bank_branch') === (string)$id ? 'selected' : '' }}>{{ $name }}</option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label class="form-label">Month</label>
                    <input type="month" name="month" class="form-control form-control-sm" value="{{ $month }}">
                </div>
            </div>
            <div class="flex items-center justify-between gap-2 border-t border-slate-200 bg-[#f8fafc] px-5 py-3">
                <a href="{{ route('works.incomplete', ['tab' => $tab]) }}" class="btn btn-outline-secondary btn-sm">
                    <i class="fas fa-undo"></i> Reset
                </a>
                <button type="submit" class="btn btn-primary btn-sm px-4">
                    <i class="fas fa-check"></i> Apply Filters
                </button>
            </div>
        </form>
    </aside>
</div>

<style>
/* View-specific KPI Cards (not covered by global app.css) */
.kpi-card {
    background: #ffffff;
    border-radius: 16px;
    padding: 24px;
    box-shadow: 0 4px 6px -1px rgba(0, 0, 0, 0.08), 0 2px 4px -1px rgba(0, 0, 0, 0.04);
    transition: all 0.3s cubic-bezier(0.4, 0, 0.2, 1);
    position: relative;
    overflow: hidden;
    border: 1px solid #d1d5db;
}
.kpi-card:hover {
    transform: translateY(-4px);
    box-shadow: 0 10px 15px -3px rgba(0, 0, 0, 0.1), 0 4px 6px -2px rgba(0, 0, 0, 0.05);
}
.kpi-subtitle {
    font-size: 0.75rem;
    font-weight: 700;
    letter-spacing: 0.5px;
}
.kpi-title {
    font-size: 1.25rem;
    font-weight: 800;
}
.kpi-number {
    font-size: 2.5rem;
    font-weight: 900;
    line-height: 1;
}
.kpi-bar {
    height: 4px;
    border-radius: 2px;
    transition: width 1s ease-out;
}

.active-recent { border-bottom: 4px solid #0dcaf0; }
.active-old { border-bottom: 4px solid #ffc107; }
.active-very-old { border-bottom: 4px solid #dc3545; }

/* Custom Search Box */
.search-box {
    display: flex;
    align-items: center;
    background: #f1f5f9;
    border-radius: 20px;
    border: 1px solid #e2e8f0;
    width: 250px;
    transition: all 0.2s ease;
}
.search-box:focus-within {
    border-color: #cbd5e1;
    box-shadow: 0 0 0 3px rgba(14, 165, 233, 0.1);
    background: #ffffff;
}

/* Data Table */
.data-card {
    border-radius: 16px;
    border: 1px solid #d1d5db !important;
}
.premium-table { margin-bottom: 0; }
.premium-table th {
    text-transform: uppercase;
    font-size: 0.75rem;
    font-weight: 800;
    letter-spacing: 0.05em;
    color: #334155;
    background-color: #f1f5f9;
    border-top: none;
    border-bottom: 2px solid #cbd5e1;
    padding: 16px 12px;
}
.premium-table td {
    padding: 16px 12px;
    vertical-align: middle;
    border-bottom: 1px solid #e2e8f0;
    color: #1e293b;
    font-weight: 500;
}
.table-row-animate { transition: background-color 0.2s ease; }
.table-row-animate:hover { background-color: #f8fafc; }

/* Soft Badges */
.premium-badge {
    padding: 6px 12px;
    border-radius: 20px;
    font-weight: 700;
    font-size: 0.75rem;
}
.bg-info-soft { background-color: #e0f2fe; color: #0369a1; }
.bg-warning-soft { background-color: #fef3c7; color: #b45309; }
.bg-danger-soft { background-color: #fee2e2; color: #b91c1c; }

/* Team Avatars */
.team-avatars { display: flex; align-items: center; }
.avatar {
    width: 32px;
    height: 32px;
    border-radius: 50%;
    background: #64748b;
    color: white;
    display: flex;
    align-items: center;
    justify-content: center;
    font-size: 0.8rem;
    font-weight: bold;
    border: 2px solid white;
    margin-left: -8px;
    box-shadow: 0 2px 4px rgba(0,0,0,0.1);
    transition: transform 0.2s ease;
}
.avatar:first-child { margin-left: 0; }
.avatar:hover { transform: translateY(-2px); z-index: 10; }

/* Actions */
.action-btn {
    display: inline-flex;
    align-items: center;
    justify-content: center;
    width: 36px;
    height: 36px;
    border-radius: 8px;
    background: #f8fafc;
    transition: all 0.2s;
}
.action-btn:hover {
    background: #e2e8f0;
    transform: scale(1.05);
}
.block-link { display: block; }
.kpi-card {
    background: #ffffff;
    border-radius: 16px;
    padding: 24px;
    box-shadow: var(--card-shadow);
    transition: all 0.3s cubic-bezier(0.4, 0, 0.2, 1);
    position: relative;
    overflow: hidden;
    border: 1px solid #d1d5db;
}
.kpi-card:hover {
    transform: translateY(-4px);
    box-shadow: var(--card-shadow-hover);
}
.kpi-subtitle {
    font-size: 0.75rem;
    font-weight: 700;
    letter-spacing: 0.5px;
}
.kpi-title {
    font-size: 1.25rem;
    font-weight: 800;
}
.kpi-number {
    font-size: 2.5rem;
    font-weight: 900;
    line-height: 1;
}
.kpi-bar {
    height: 4px;
    border-radius: 2px;
    transition: width 1s ease-out;
}

.active-recent { border-bottom: 4px solid #0dcaf0; }
.active-old { border-bottom: 4px solid #ffc107; }
.active-very-old { border-bottom: 4px solid #dc3545; }

/* Custom Search Box */
.search-box {
    display: flex;
    align-items: center;
    background: var(--bg-light);
    border-radius: 20px;
    border: 1px solid #e2e8f0;
    width: 250px;
    transition: all 0.2s ease;
}
.search-box:focus-within {
    border-color: #cbd5e1;
    box-shadow: 0 0 0 3px rgba(14, 165, 233, 0.1);
    background: #ffffff;
}

/* Data Table */
.data-card { 
    border-radius: 16px; 
    border: 1px solid #d1d5db !important;
}
.premium-table { margin-bottom: 0; }
.premium-table th {
    text-transform: uppercase;
    font-size: 0.75rem;
    font-weight: 800;
    letter-spacing: 0.05em;
    color: #334155;
    background-color: #f1f5f9;
    border-top: none;
    border-bottom: 2px solid #cbd5e1;
    padding: 16px 12px;
}
.premium-table td {
    padding: 16px 12px;
    vertical-align: middle;
    border-bottom: 1px solid #e2e8f0;
    color: #1e293b;
    font-weight: 500;
}
.table-row-animate { transition: background-color 0.2s ease; }
.table-row-animate:hover { background-color: #f8fafc; }

/* Soft Badges */
.premium-badge {
    padding: 6px 12px;
    border-radius: 20px;
    font-weight: 700;
    font-size: 0.75rem;
}
.bg-info-soft { background-color: var(--info-soft); }
.text-info { color: var(--info-text) !important; }
.bg-warning-soft { background-color: var(--warning-soft); }
.text-warning { color: var(--warning-text) !important; }
.bg-danger-soft { background-color: var(--danger-soft); }
.text-danger { color: var(--danger-text) !important; }

/* Team Avatars */
.team-avatars { display: flex; align-items: center; }
.avatar {
    width: 32px;
    height: 32px;
    border-radius: 50%;
    background: #64748b;
    color: white;
    display: flex;
    align-items: center;
    justify-content: center;
    font-size: 0.8rem;
    font-weight: bold;
    border: 2px solid white;
    margin-left: -8px;
    box-shadow: 0 2px 4px rgba(0,0,0,0.1);
    transition: transform 0.2s ease;
}
.avatar:first-child { margin-left: 0; }
.avatar:hover { transform: translateY(-2px); z-index: 10; }

/* Actions */
.action-btn {
    display: inline-flex;
    align-items: center;
    justify-content: center;
    width: 36px;
    height: 36px;
    border-radius: 8px;
    background: #f8fafc;
    transition: all 0.2s;
}
.action-btn:hover {
    background: #e2e8f0;
    transform: scale(1.05);
}
</style>

<script>
document.addEventListener('DOMContentLoaded', function() {
    const exportBtn = document.getElementById('export-csv-btn');
    if (exportBtn) {
        exportBtn.addEventListener('click', function() {
            const params = new URLSearchParams(window.location.search);
            
            const monthInput = document.querySelector('input[name="month"]');
            if (monthInput) {
                if (monthInput.value) params.set('month', monthInput.value);
                else params.delete('month');
            }
            
            const branchSelect = document.querySelector('select[name="bank_branch"]');
            if (branchSelect) {
                if (branchSelect.value) params.set('bank_branch', branchSelect.value);
                else params.delete('bank_branch');
            }
            
            const searchInput = document.querySelector('input[name="search"]');
            if (searchInput) {
                if (searchInput.value) params.set('search', searchInput.value);
                else params.delete('search');
            }

            if (!params.has('tab') && '{{ $tab }}') {
                params.set('tab', '{{ $tab }}');
            }
            if (!params.has('month') && '{{ $month }}') {
                params.set('month', '{{ $month }}');
            }

            const exportUrl = '{{ route("works.incomplete.export") }}' + '?' + params.toString();
            window.location.href = exportUrl;
        });
    }
});
</script>
@endsection
