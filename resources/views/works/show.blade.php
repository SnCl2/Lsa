@extends('layouts.app')

@section('content')

@if ($errors->any())
    <div class="alert alert-danger">
        <ul>
            @foreach ($errors->all() as $error)
                <li>{{ $error }}</li>
            @endforeach
        </ul>
    </div>
@endif

<div class="mx-auto max-w-7xl">
    <div class="card">
        <div class="card-header d-flex flex-wrap justify-content-between align-items-center gap-2">
            <div>
                <h2 class="card-title mb-0">Work Details #{{ $work->custom_id ?? $work->id }}</h2>
            </div>
            <div class="d-flex align-items-center gap-2">
                <a href="{{ route('works.index') }}" class="btn btn-sm btn-outline-secondary">
                    <i class="fas fa-arrow-left"></i> Back to Works
                </a>
                @if(Route::has('works.edit'))
                <a href="{{ route('works.edit', $work->id) }}" class="btn btn-sm btn-primary">
                    <i class="fas fa-edit"></i> Edit Work
                </a>
                @endif
            </div>
        </div>
        <div class="card-body">
            <!-- Work Identification -->
            <h5 class="mb-3">Work Identification</h5>
            <div class="row mb-3">
                <div class="col-md-4">
                    <label class="form-label">Work ID:</label>
                    <p class="form-control-plaintext font-weight-bold">{{ $work->id }}</p>
                </div>
                <div class="col-md-4">
                    <label class="form-label">Custom ID:</label>
                    <p class="form-control-plaintext font-weight-bold">{{ $work->custom_id ?? 'N/A' }}</p>
                </div>
                <div class="col-md-4">
                    <label class="form-label">RMLS Number:</label>
                    <p class="form-control-plaintext font-weight-bold">{{ $work->rmls_number ?? 'N/A' }}</p>
                </div>
            </div>

            <!-- Applicant Details Section -->
            <h5 class="mb-3">Applicant Details</h5>
            <div class="row">
                <div class="col-md-6">
                    <label class="form-label">Name of Applicant:</label>
                    <p class="form-control-plaintext">{{ $work->name_of_applicant ?? 'N/A' }}</p>
                </div>
                <div class="col-md-6">
                    <label class="form-label">Number of Applicants:</label>
                    <p class="form-control-plaintext">{{ $work->number_of_applicants ?? 'N/A' }}</p>
                </div>
            </div>
            
            <!-- Relatives Section -->
            <h5 class="mt-4 mb-3">Other Applicants</h5>
            @if($work->relatives->isNotEmpty())
                <ul>
                    @foreach($work->relatives as $relative)
                        <li>{{ $relative->name }}  - {{ $relative->phone_number }}</li>
                    @endforeach
                </ul>
            @else
                <p class="text-muted">No relatives added.</p>
            @endif

            <!-- Bank Details Section -->
            <h5 class="mt-4 mb-3">Bank Details</h5>
            <div class="row">
                <div class="col-md-6">
                    <label class="form-label">Bank Name:</label>
                    <p class="form-control-plaintext">{{ $work->bank_name ?? 'N/A' }}</p>
                </div>
                <div class="col-md-6">
                    <label class="form-label">Bank Branch:</label>
                    <p class="form-control-plaintext">{{ optional($work->bankBranch)->name ?? 'N/A' }}</p>
                </div>
            </div>

            <!-- Address Section -->
            <h5 class="border-top pt-4 mt-4 mb-3">Address</h5>
            <div class="row">
                @foreach(['address_line_1', 'pin_code', 'police_station'] as $field)
                    <div class="col-md-4">
                        <label class="form-label">{{ ucwords(str_replace('_', ' ', $field)) }}:</label>
                        <p class="form-control-plaintext">{{ $work->$field ?? 'N/A' }}</p>
                    </div>
                @endforeach
            </div>

            <!-- Loan & Project Details -->
            <h5 class="border-top pt-4 mt-4 mb-3">Loan & Project Details</h5>
            <div class="row">
                <div class="col-md-4">
                    <label class="form-label">Project Name:</label>
                    <p class="form-control-plaintext font-weight-bold">{{ $work->project_name ?? 'N/A' }}</p>
                </div>
                <div class="col-md-4">
                    <label class="form-label">Project Type:</label>
                    <p class="form-control-plaintext">
                        @if($work->project)
                            @if($work->project->project_type === 'Approved')
                                <span class="badge bg-success text-white px-2 py-1 font-weight-bold">
                                    <i class="fas fa-check-circle mr-1"></i>Approved
                                </span>
                            @elseif($work->project->project_type === 'Screen')
                                <span class="badge bg-warning text-dark px-2 py-1 font-weight-bold">
                                    <i class="fas fa-desktop mr-1"></i>Screen
                                </span>
                            @else
                                <span class="badge bg-secondary text-white px-2 py-1 font-weight-bold">
                                    {{ $work->project->project_type ?? 'Normal' }}
                                </span>
                            @endif
                        @elseif($work->project_name)
                            <span class="text-muted font-italic">Not specified</span>
                        @else
                            <span class="text-muted">N/A</span>
                        @endif
                    </p>
                </div>
                <div class="col-md-4">
                    <label class="form-label">Project Rate:</label>
                    <p class="form-control-plaintext font-weight-bold">
                        @if($work->project && !is_null($work->project->project_rate))
                            <span class="text-success">₹ {{ number_format($work->project->project_rate, 2) }}</span>
                        @elseif($work->project_name)
                            <span class="text-muted font-italic font-weight-normal">—</span>
                        @else
                            <span class="text-muted">N/A</span>
                        @endif
                    </p>
                </div>
                <div class="col-md-6">
                    <label class="form-label">Loan Amount Requested:</label>
                    <p class="form-control-plaintext">₹{{ $work->loan_amount_requested ?? '--' }}</p>
                </div>
                <div class="col-md-6">
                    <label class="form-label">Loan Type:</label>
                    <p class="form-control-plaintext">{{ $work->loan_type ?? 'N/A' }}</p>
                </div>
            </div>

            <!-- Valuation Details -->
            <h5 class="border-top pt-4 mt-4 mb-3">Valuation Details</h5>
            <div class="row">
                <div class="col-md-4">
                    <label class="form-label">FMV:</label>
                    <p class="form-control-plaintext">{{ $work->actual_value !== null ? '₹' . number_format($work->actual_value, 2) : 'N/A' }}</p>
                </div>
                <div class="col-md-4">
                    <label class="form-label">RV:</label>
                    <p class="form-control-plaintext">{{ $work->realised_value !== null ? '₹' . number_format($work->realised_value, 2) : 'N/A' }}</p>
                </div>
                <div class="col-md-4">
                    <label class="form-label">DV:</label>
                    <p class="form-control-plaintext">{{ $work->fair_market_value !== null ? '₹' . number_format($work->fair_market_value, 2) : 'N/A' }}</p>
                </div>
            </div>

            <!-- Status Information -->
            <h5 class="border-top pt-4 mt-4 mb-3">Work & Payment Status</h5>
            <div class="row">
                <div class="col-md-6">
                    <label class="form-label">Status:</label>
                    <p class="form-control-plaintext">
                        <span class="badge bg-info">{{ $work->status ?? 'Pending' }}</span>
                        @if($work->is_hold)
                            <span class="badge bg-danger ml-2"><i class="fas fa-pause"></i> On Hold</span>
                        @endif
                    </p>
                </div>
                <div class="col-md-6">
                    <label class="form-label">Work Type:</label>
                    <p class="form-control-plaintext">{{ $work->work_type ?? 'N/A' }}</p>
                </div>
                <div class="col-md-6">
                    <label class="form-label">Payment Status:</label>
                    <p class="form-control-plaintext">
                        <span class="badge {{ $work->payment_status == 'Paid' ? 'bg-success' : 'bg-danger' }}">
                            {{ $work->payment_status ?? 'Unpaid' }}
                        </span>
                    </p>
                </div>
                <div class="col-md-6">
                    <label class="form-label">Delivery Status:</label>
                    <p class="form-control-plaintext">
                        <span class="badge {{ $work->delivery_status == 'Delivered' ? 'bg-success' : 'bg-warning' }}">
                            {{ $work->delivery_status ?? 'Pending' }}
                        </span>
                    </p>
                </div>
                @if($work->result)
                <div class="col-md-6">
                    <label class="form-label">Result:</label>
                    <p class="form-control-plaintext">
                        <span class="badge {{ $work->result === 'Positive' ? 'bg-success' : ($work->result === 'Negative' ? 'bg-danger' : 'bg-secondary') }}">
                            {{ $work->result }}
                        </span>
                    </p>
                </div>
                @endif
            </div>

            <!-- Assignee Information -->
            <h5 class="border-top pt-4 mt-4 mb-3">Assignee Information</h5>
            <div class="row">
                @foreach([
                    'surveyor' => 'Surveyor',
                    'reporter' => 'Reporter',
                    'checker' => 'Checker',
                    'deliveryPerson' => 'Delivery Person'
                ] as $relation => $label)
                    <div class="col-md-6">
                        <label class="form-label">Assignee {{ $label }}:</label>
                        <p class="form-control-plaintext">{{ optional($work->$relation)->name ?? 'Not Assigned' }}</p>
                    </div>
                @endforeach
            </div>

            <!-- PDF Section -->
            @if($work->pdf_1)
                <div class="mt-4">
                    <label class="form-label">PDF Document:</label>
                    <!--<a>https://valuerkkda.com/public{{ Storage::url($work->pdf_1) }}</p>-->
                    <iframe src="https://valuerkkda.com/public{{ Storage::url($work->pdf_1) }}" width="100%" height="600px"></iframe>


                    

                </div>
            @endif

        </div>
    </div>
</div>

@endsection
