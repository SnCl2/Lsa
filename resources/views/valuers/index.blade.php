@extends('layouts.app')

@section('header', 'Valuer Settings')
@section('subheader', 'Manage valuers, their individual billing profiles, and assigned invoice PDF formats.')

@section('header_actions')
    <a href="{{ route('valuers.create') }}" class="btn btn-primary btn-sm">
        <i class="fas fa-plus mr-1"></i> Add Valuer
    </a>
@endsection

@section('content')
<div class="mx-auto max-w-7xl space-y-4">
    @if(session('success'))
        <div class="alert alert-success alert-dismissible fade show shadow-sm" role="alert">
            <i class="fas fa-check-circle mr-2"></i>{{ session('success') }}
            <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
        </div>
    @endif

    @if(session('error'))
        <div class="alert alert-danger alert-dismissible fade show shadow-sm" role="alert">
            <i class="fas fa-exclamation-circle mr-2"></i>{{ session('error') }}
            <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
        </div>
    @endif

    <div class="card shadow-sm overflow-hidden">
        <div class="card-header bg-white d-flex justify-content-between align-items-center">
            <h5 class="mb-0 font-weight-bold text-slate-900">
                Configured Valuers <span class="badge bg-primary ms-2">{{ $valuers->count() }}</span>
            </h5>
            <a href="{{ route('valuers.create') }}" class="btn btn-primary btn-sm sm:hidden">
                <i class="fas fa-plus"></i> Add Valuer
            </a>
        </div>
        <div class="table-responsive">
            <table class="table table-hover mb-0">
                <thead class="thead-light">
                    <tr>
                        <th>Code</th>
                        <th>Display Name / Legal Name</th>
                        <th>Invoice Format</th>
                        <th>Numbering</th>
                        <th>GST / PAN</th>
                        <th class="text-center">Default GST</th>
                        <th class="text-center">Works</th>
                        <th class="text-center">Status</th>
                        <th class="text-end">Actions</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($valuers as $valuer)
                        <tr>
                            <td class="align-middle font-weight-bold text-uppercase">{{ $valuer->code }}</td>
                            <td class="align-middle">
                                <div class="font-weight-bold text-dark">{{ $valuer->name }}</div>
                                <div class="small text-muted">{{ $valuer->company_name }}</div>
                            </td>
                            <td class="align-middle">
                                <span class="badge bg-info text-dark">
                                    {{ \App\Models\Valuer::FORMATS[$valuer->invoice_format] ?? $valuer->invoice_format }}
                                </span>
                            </td>
                            <td class="align-middle small">
                                <div><strong>Prefix:</strong> {{ $valuer->invoice_prefix }}</div>
                                <div class="text-muted">{{ $valuer->invoice_number_format === 'prefix_month_seq' ? 'PREFIX/MON/SEQ' : 'PREFIX/FY/SEQ' }}</div>
                            </td>
                            <td class="align-middle small">
                                <div><strong>GSTIN:</strong> {{ $valuer->gstin ?: '—' }}</div>
                                <div><strong>PAN:</strong> {{ $valuer->pan ?: '—' }}</div>
                            </td>
                            <td class="align-middle text-center">
                                {{ rtrim(rtrim(number_format((float) $valuer->default_gst_rate, 2, '.', ''), '0'), '.') }}%
                            </td>
                            <td class="align-middle text-center">
                                <span class="badge bg-secondary">{{ number_format($workCounts[$valuer->code] ?? 0) }}</span>
                            </td>
                            <td class="align-middle text-center">
                                @if($valuer->is_active)
                                    <span class="badge bg-success">Active</span>
                                @else
                                    <span class="badge bg-secondary">Inactive</span>
                                @endif
                            </td>
                            <td class="align-middle text-end">
                                <div class="d-inline-flex gap-1">
                                    <a href="{{ route('valuers.edit', $valuer) }}" class="btn btn-sm btn-warning">
                                        <i class="fas fa-edit mr-1"></i> Settings
                                    </a>
                                    @if(($workCounts[$valuer->code] ?? 0) === 0)
                                        <form method="POST" action="{{ route('valuers.destroy', $valuer) }}" onsubmit="return confirm('Delete this valuer?');" class="d-inline">
                                            @csrf
                                            @method('DELETE')
                                            <button type="submit" class="btn btn-sm btn-outline-danger" title="Delete">
                                                <i class="fas fa-trash"></i>
                                            </button>
                                        </form>
                                    @endif
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="9" class="text-center py-4 text-muted">No valuers configured yet.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
</div>
@endsection
