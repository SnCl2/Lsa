@extends('layouts.app')

@section('header', 'Loan Types')
@section('subheader', 'Manage loan types available in create and edit works forms.')

@section('header_actions')
    <a href="{{ route('loan-types.create') }}" class="btn btn-primary btn-sm">
        <i class="fas fa-plus"></i> Add New Loan Type
    </a>
@endsection

@section('content')
<div class="mx-auto max-w-7xl space-y-4">
    <!-- Mobile quick action -->
    <div class="sm:hidden">
        <a href="{{ route('loan-types.create') }}" class="btn btn-primary btn-sm w-full">
            <i class="fas fa-plus"></i> Add New Loan Type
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
                <h5 class="mb-0 font-weight-bold text-slate-900">Loan Types List</h5>
                <span class="badge bg-primary">{{ $loanTypes->total() }} Total</span>
            </div>

            <form method="GET" action="{{ route('loan-types.index') }}" class="d-flex align-items-center gap-1.5 m-0 w-full sm:w-auto">
                <input type="text" name="search" class="form-control form-control-sm flex-1 sm:w-60"
                       placeholder="Search loan type by name..." value="{{ request('search') }}">
                <button type="submit" class="btn btn-outline-secondary btn-sm" title="Search">
                    <i class="fas fa-search"></i>
                </button>
                @if(request('search'))
                    <a href="{{ route('loan-types.index') }}" class="btn btn-outline-danger btn-sm" title="Clear search">
                        <i class="fas fa-times"></i>
                    </a>
                @endif
            </form>
        </div>
        <div class="table-responsive">
            <table class="table table-hover table-striped mb-0">
                <thead class="thead-light">
                    <tr>
                        <th class="text-center" style="width: 70px;">#</th>
                        <th>Loan Type Name</th>
                        <th class="text-center" style="width: 220px;">Actions</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($loanTypes as $index => $loanType)
                        <tr>
                            <td class="text-center align-middle font-weight-bold text-muted">
                                {{ $loanTypes->firstItem() + $index }}
                            </td>
                            <td class="align-middle font-weight-bold text-dark" style="font-size: 1rem;">
                                {{ $loanType->name }}
                            </td>
                            <td class="text-center align-middle">
                                <div class="d-flex justify-content-center align-items-center">
                                    <a href="{{ route('loan-types.edit', $loanType->id) }}" 
                                       class="btn btn-sm btn-info text-white mr-2 shadow-sm font-weight-bold px-3 py-1"
                                       style="border-radius: 6px; background-color: #0284c7; border-color: #0284c7;">
                                        <i class="fas fa-edit mr-1"></i> Edit
                                    </a>
                                    <form action="{{ route('loan-types.destroy', $loanType->id) }}" method="POST" class="d-inline" onsubmit="return confirm('Are you sure you want to delete the loan type \'{{ addslashes($loanType->name) }}\'?')">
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
                            <td colspan="3" class="text-center py-5 text-muted">
                                <i class="fas fa-folder-open fa-3x mb-3 text-secondary d-block"></i>
                                @if(request('search'))
                                    <p class="mb-2 font-weight-bold">No loan types match "{{ request('search') }}"</p>
                                    <a href="{{ route('loan-types.index') }}" class="btn btn-sm btn-outline-primary">Clear Filter</a>
                                @else
                                    <p class="mb-2 font-weight-bold">No loan types found.</p>
                                    <a href="{{ route('loan-types.create') }}" class="btn btn-sm btn-primary">Add your first loan type</a>
                                @endif
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        @if($loanTypes->hasPages())
            <div class="card-footer bg-white border-top py-3 d-flex justify-content-between align-items-center flex-wrap">
                <div class="text-muted small mb-2 mb-md-0">
                    Showing {{ $loanTypes->firstItem() }} to {{ $loanTypes->lastItem() }} of {{ $loanTypes->total() }} entries
                </div>
                <div>
                    {{ $loanTypes->links('pagination::bootstrap-4') }}
                </div>
            </div>
        @endif
    </div>
</div>
@endsection
