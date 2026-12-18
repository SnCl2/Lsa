@extends('layouts.app')

@section('content')
<div class="mx-auto max-w-7xl">
    <div class="d-flex flex-wrap justify-content-between align-items-center mb-4 gap-2">
        <h2 class="text-xl font-bold tracking-tight text-slate-900 sm:text-2xl mb-0">Account &amp; Billing</h2>
        <div class="d-flex flex-wrap align-items-center gap-2">
            @if(auth()->user()->roles->contains('name', 'Super Admin') || auth()->user()->roles->contains('name', 'KKDA Admin'))
                <a href="{{ route('valuers.index') }}" class="btn btn-sm btn-outline-secondary">
                    <i class="fas fa-building-user mr-1"></i> Valuer Settings
                </a>
            @endif
            @if($tab === 'pending')
                <button type="button" class="btn btn-sm btn-success" id="btnCreateCombinedInvoice" disabled>
                    <i class="fas fa-file-invoice-dollar mr-1"></i> Create Invoice <span id="selectedWorksCountBadge" class="badge bg-light text-dark ms-1">0</span>
                </button>
            @endif
        </div>
    </div>

    <!-- Tab navigation -->
    <div class="card mb-4 shadow-sm">
        <div class="card-body p-3">
            <div class="d-flex flex-wrap align-items-center" style="gap: 8px;">
                @php
                    $params = request()->except('tab');
                @endphp
                <a href="{{ route('account.index', array_merge($params, ['tab' => 'pending'])) }}"
                   class="btn btn-sm {{ $tab === 'pending' ? 'btn-primary' : 'btn-outline-primary' }}">
                    <i class="fas fa-clock"></i> Pending Billing
                    <span class="badge badge-light ml-2">{{ $countPending }}</span>
                </a>
                <a href="{{ route('account.index', array_merge($params, ['tab' => 'billed'])) }}"
                   class="btn btn-sm {{ $tab === 'billed' ? 'btn-warning' : 'btn-outline-warning' }}">
                    <i class="fas fa-file-invoice"></i> Billed
                    <span class="badge badge-light ml-2">{{ $countBilled }}</span>
                </a>
                <a href="{{ route('account.index', array_merge($params, ['tab' => 'payment_done'])) }}"
                   class="btn btn-sm {{ $tab === 'payment_done' ? 'btn-success' : 'btn-outline-success' }}">
                    <i class="fas fa-check-circle"></i> Payment Done
                    <span class="badge badge-light ml-2">{{ $countPaymentDone }}</span>
                </a>
            </div>
        </div>
    </div>

    <!-- Filters -->
    <div class="card mb-4 shadow-sm border-0">
        <div class="card-header bg-light border-0 py-3 d-flex justify-content-between align-items-center">
            <h5 class="mb-0 text-primary"><i class="fas fa-filter mr-2"></i> Advanced Filters</h5>
            <button class="btn btn-sm btn-outline-secondary" type="button" data-bs-toggle="collapse" data-bs-target="#filterCollapse" aria-expanded="{{ request()->hasAny(['search','bank_branch','work_type','valuer','created_date_from','invoice_date_from','billing_date_from']) ? 'true' : 'false' }}" aria-controls="filterCollapse">
                <i class="fas fa-chevron-down"></i> Toggle
            </button>
        </div>
        <div id="filterCollapse" class="collapse {{ request()->hasAny(['search','bank_branch','work_type','valuer','created_date_from','invoice_date_from','billing_date_from']) ? 'show' : '' }}">
            <div class="card-body">
                <form method="GET" action="{{ route('account.index') }}">
                    <input type="hidden" name="tab" value="{{ $tab }}">
                    
                    <div class="row">
                        <!-- Search & Basic Filters -->
                        <div class="col-md-3 mb-3">
                            <label class="small font-weight-bold">Search</label>
                            <input type="text" name="search" class="form-control form-control-sm" placeholder="Applicant, Project, ID..." value="{{ request('search') }}">
                        </div>
                        <div class="col-md-3 mb-3">
                            <label class="small font-weight-bold">Bank Branch</label>
                            <select name="bank_branch" class="form-control form-control-sm">
                                <option value="">All Branches</option>
                                @foreach($dropdownData['bank_branches'] as $id => $name)
                                    <option value="{{ $id }}" {{ request('bank_branch') == $id ? 'selected' : '' }}>{{ $name }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div class="col-md-3 mb-3">
                            <label class="small font-weight-bold">Work Type</label>
                            <select name="work_type" class="form-control form-control-sm">
                                <option value="">All Types</option>
                                @foreach($dropdownData['work_types'] as $type)
                                    <option value="{{ $type }}" {{ request('work_type') == $type ? 'selected' : '' }}>{{ $type }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div class="col-md-3 mb-3">
                            <label class="small font-weight-bold">Valuer</label>
                            <select name="valuer" class="form-control form-control-sm">
                                <option value="">All Valuers</option>
                                @foreach($dropdownData['valuers'] as $code => $name)
                                    <option value="{{ $code }}" {{ request('valuer') == $code ? 'selected' : '' }}>{{ strtoupper($code) }} - {{ $name }}</option>
                                @endforeach
                            </select>
                        </div>

                        <!-- Date Ranges -->
                        <div class="col-md-4 mb-3">
                            <label class="small font-weight-bold">Created Date</label>
                            <div class="input-group input-group-sm">
                                <input type="date" name="created_date_from" class="form-control" value="{{ request('created_date_from') }}">
                                <div class="input-group-append"><span class="input-group-text">to</span></div>
                                <input type="date" name="created_date_to" class="form-control" value="{{ request('created_date_to') }}">
                            </div>
                        </div>
                        <div class="col-md-4 mb-3">
                            <label class="small font-weight-bold">Invoice Date</label>
                            <div class="input-group input-group-sm">
                                <input type="date" name="invoice_date_from" class="form-control" value="{{ request('invoice_date_from') }}">
                                <div class="input-group-append"><span class="input-group-text">to</span></div>
                                <input type="date" name="invoice_date_to" class="form-control" value="{{ request('invoice_date_to') }}">
                            </div>
                        </div>
                        <div class="col-md-4 mb-3">
                            <label class="small font-weight-bold">Billing Done Date</label>
                            <div class="input-group input-group-sm">
                                <input type="date" name="billing_date_from" class="form-control" value="{{ request('billing_date_from') }}">
                                <div class="input-group-append"><span class="input-group-text">to</span></div>
                                <input type="date" name="billing_date_to" class="form-control" value="{{ request('billing_date_to') }}">
                            </div>
                        </div>
                    </div>

                    <div class="text-right mt-2">
                        <a href="{{ route('account.index', ['tab' => $tab]) }}" class="btn btn-sm btn-outline-secondary">
                            <i class="fas fa-undo mr-1"></i> Reset
                        </a>
                        <button type="submit" class="btn btn-sm btn-primary ml-2 px-4">
                            <i class="fas fa-search mr-1"></i> Apply Filters
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <!-- Results -->
    <div class="card shadow-sm">
        <div class="card-header bg-primary text-white d-flex flex-wrap justify-content-between align-items-center gap-2">
            <h5 class="mb-0">
                <i class="fas fa-list"></i>
                @if($tab === 'pending') Pending Billing
                @elseif($tab === 'billed') Billed
                @else Payment Done
                @endif
                <span class="badge badge-light ml-2">{{ $works->total() }} Total</span>
            </h5>
            @if($tab === 'pending')
                <div class="small text-white-50">
                    Select one or more works to generate a single or combined Tax Invoice PDF
                </div>
            @endif
        </div>
        <div class="card-body p-0">
            <div class="table-responsive">
                <table class="table table-hover mb-0">
                    <thead class="thead-dark">
                        <tr>
                            @if($tab === 'pending')
                            <th class="text-center" style="width: 38px;">
                                <input type="checkbox" id="selectAllWorks" title="Select all on this page">
                            </th>
                            @endif
                            <th>Date</th>
                            <th>ID / Custom ID</th>
                            <th>Applicant</th>
                            <th>Bank Branch</th>
                            <th>Loan Amount</th>
                            <th>Valuation Values</th>
                            <th>Work Type</th>
                            <th>Result</th>
                            @if($tab !== 'pending')
                            <th>Invoice No.</th>
                            <th>Invoice Amount</th>
                            <th>Payment</th>
                            @endif
                            <th>Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($works as $work)
                        @php
                            $workPayload = [
                                'id' => $work->id,
                                'custom_id' => $work->custom_id,
                                'valuer' => $work->valuer ?? '',
                                'applicant' => $work->name_of_applicant,
                                'address' => trim(implode(', ', array_filter([$work->address_line_1, $work->pin_code]))),
                                'bank_name' => $work->bank_name,
                                'bank_branch_name' => $work->bankBranch?->name ?? '',
                                'bank_branch_gstin' => $work->bankBranch?->gst_number ?? '',
                                'assignment_date' => $work->assignment_date ? (\Carbon\Carbon::parse($work->assignment_date)->format('d-M-y')) : '',
                                'assignment_date_iso' => $work->assignment_date ? (\Carbon\Carbon::parse($work->assignment_date)->format('Y-m-d')) : '',
                                'work_type' => $work->work_type,
                            ];
                        @endphp
                        <tr>
                            @if($tab === 'pending')
                            <td class="text-center align-middle">
                                <input type="checkbox" class="work-select-checkbox" value="{{ $work->id }}" data-work='@json($workPayload)'>
                            </td>
                            @endif
                            <td>
                                <strong>Created:</strong> {{ $work->created_at->format('d/m/Y H:i') }}<br>
                                @if($work->assignment_date)
                                <strong>Assignment:</strong>
                                @if(is_string($work->assignment_date))
                                    @php try { echo \Carbon\Carbon::parse($work->assignment_date)->format('d/m/Y'); } catch (\Exception $e) { echo $work->assignment_date; } @endphp
                                @else
                                    {{ $work->assignment_date->format('d/m/Y') }}
                                @endif
                                @endif
                            </td>
                            <td>
                                <strong>ID:</strong> {{ $work->id }}<br>
                                <strong>Custom ID:</strong> {{ $work->custom_id ?? 'N/A' }}
                                @if($work->valuer)
                                    <br><span class="badge bg-light text-dark border mt-1">Valuer: {{ strtoupper($work->valuer) }}</span>
                                @endif
                            </td>
                            <td>{{ $work->name_of_applicant }}</td>
                            <td>{{ $work->bankBranch?->name ?? 'N/A' }}</td>
                            <td>{{ $work->loan_amount_requested }}</td>
                            <td>
                                <div class="small"><strong>FMV:</strong> {{ $work->actual_value !== null ? number_format($work->actual_value, 2) : '—' }}</div>
                                <div class="small"><strong>RV:</strong> {{ $work->realised_value !== null ? number_format($work->realised_value, 2) : '—' }}</div>
                                <div class="small"><strong>DV:</strong> {{ $work->fair_market_value !== null ? number_format($work->fair_market_value, 2) : '—' }}</div>
                            </td>
                            <td>{{ $work->work_type }}</td>
                            <td>{{ $work->result ?? '—' }}</td>
                            @if($tab !== 'pending')
                            <td>{{ $work->invoice_number ?? '—' }}</td>
                            <td>{{ $work->invoice_amount !== null ? number_format($work->invoice_amount, 2) : '—' }}</td>
                            <td>
                                <span class="badge {{ $work->payment_status === 'Paid' ? 'badge-success' : 'badge-warning' }}">
                                    {{ $work->payment_status ?? '—' }}
                                </span>
                            </td>
                            @endif
                            <td>
                                <div class="d-flex flex-wrap gap-1">
                                    <a href="{{ route('works.show', $work->id) }}" class="btn btn-info btn-sm">View</a>
                                    @if($tab === 'pending')
                                        <button type="button" class="btn btn-success btn-sm btn-single-invoice" data-work='@json($workPayload)'>
                                            <i class="fas fa-file-invoice"></i> Create Invoice
                                        </button>
                                        <button type="button" class="btn btn-primary btn-sm btn-mark-billing" data-work-id="{{ $work->id }}" data-work-applicant="{{ $work->name_of_applicant }}">
                                            Mark billing done
                                        </button>
                                    @else
                                        @if($work->invoice_id)
                                            <a href="{{ route('invoices.pdf', $work->invoice_id) }}" target="_blank" class="btn btn-danger btn-sm" title="Download / View Tax Invoice PDF">
                                                <i class="fas fa-file-pdf"></i> PDF
                                            </a>
                                        @endif
                                        <button type="button" class="btn btn-warning btn-sm btn-edit-billing" data-work-id="{{ $work->id }}"
                                                data-invoice-number="{{ $work->invoice_number }}"
                                                data-invoice-date="{{ $work->invoice_date ? $work->invoice_date->format('Y-m-d') : '' }}"
                                                data-invoice-amount="{{ $work->invoice_amount }}"
                                                data-amount-without-gst="{{ $work->amount_without_gst }}"
                                                data-gst-amount="{{ $work->gst_amount }}"
                                                data-payment-status="{{ $work->payment_status }}">
                                            Edit billing
                                        </button>
                                    @endif
                                </div>
                            </td>
                        </tr>
                        @empty
                        <tr>
                            <td colspan="{{ $tab === 'pending' ? 11 : 13 }}" class="text-center text-muted py-4">No works found.</td>
                        </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
        <div class="card-footer bg-light">
            <div class="d-flex justify-content-between align-items-center">
                <div class="text-muted">
                    Showing {{ $works->firstItem() ?? 0 }} to {{ $works->lastItem() ?? 0 }} of {{ $works->total() }} entries
                </div>
                <div>{{ $works->links() }}</div>
            </div>
        </div>
    </div>
</div>

<!-- Billing modal -->
<div class="modal fade" id="billingModal" tabindex="-1">
    <div class="modal-dialog">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title" id="billingModalTitle">Mark billing done</h5>
                <button type="button" class="close" data-dismiss="modal">&times;</button>
            </div>
            <form id="billingForm">
                @csrf
                <div class="modal-body">
                    <input type="hidden" id="billingWorkId" name="work_id">
                    <input type="hidden" id="billingFormMode" name="_mode" value="mark">
                    <div class="form-group">
                        <label for="billingInvoiceNumber">Invoice number</label>
                        <input type="text" class="form-control" id="billingInvoiceNumber" name="invoice_number" placeholder="Optional">
                    </div>
                    <div class="form-group">
                        <label for="billingInvoiceDate">Invoice date</label>
                        <input type="date" class="form-control" id="billingInvoiceDate" name="invoice_date">
                    </div>
                    <div class="form-group">
                        <label for="billingInvoiceAmount">Invoice amount</label>
                        <input type="number" step="0.01" min="0" class="form-control" id="billingInvoiceAmount" name="invoice_amount" placeholder="Optional">
                    </div>
                    <div class="form-group">
                        <label for="billingAmountWithoutGst">Amount without GST</label>
                        <input type="number" step="0.01" min="0" class="form-control" id="billingAmountWithoutGst" name="amount_without_gst" placeholder="Optional">
                    </div>
                    <div class="form-group">
                        <label for="billingGstAmount">GST amount</label>
                        <input type="number" step="0.01" min="0" class="form-control" id="billingGstAmount" name="gst_amount" placeholder="Optional">
                    </div>
                    <div class="form-group">
                        <label for="billingPaymentStatus">Payment status</label>
                        <select class="form-control" id="billingPaymentStatus" name="payment_status">
                            <option value="Payment Due">Payment Due</option>
                            <option value="Paid">Paid</option>
                        </select>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" class="btn btn-primary" id="billingSubmitBtn">Save</button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- Create Invoice (Single / Combined) modal -->
<style>
    #createInvoiceModal .ci-items-table th,
    #createInvoiceModal .ci-items-table td {
        padding: 6px 6px !important;
        vertical-align: middle;
    }
    #createInvoiceModal .ci-items-table .form-control-sm {
        padding: 4px 7px !important;
        height: 32px;
        font-size: 0.8rem;
    }
    #createInvoiceModal .ci-items-table input[type=number]::-webkit-inner-spin-button,
    #createInvoiceModal .ci-items-table input[type=number]::-webkit-outer-spin-button {
        -webkit-appearance: none;
        margin: 0;
    }
    #createInvoiceModal .ci-items-table input[type=number] {
        -moz-appearance: textfield;
    }
</style>
<div class="modal fade" id="createInvoiceModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-xl modal-dialog-scrollable">
        <form id="createInvoiceForm" class="modal-content" style="max-height: calc(100vh - 2rem); display: flex; flex-direction: column; overflow: hidden;">
            @csrf
            <div class="modal-header bg-success text-white flex-shrink-0">
                <h5 class="modal-title" id="createInvoiceModalTitle">
                    <i class="fas fa-file-invoice-dollar mr-2"></i> Create Tax Invoice
                </h5>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body space-y-4" style="overflow-y: auto; flex: 1 1 auto; min-height: 0;">
                <div id="invoiceErrorBox" class="alert alert-danger d-none mb-3"></div>

                <!-- Dynamic Valuer & Format Selection -->
                <div class="rounded border bg-slate-50 px-3 py-2 text-xs text-slate-700 space-y-2">
                    <div class="row g-2 align-items-center">
                        <div class="col-md-5">
                            <label class="form-label small font-weight-bold mb-1">Valuer &amp; Invoice Profile <span class="text-danger">*</span></label>
                            <select class="form-select form-select-sm" id="ciValuerSelect">
                                @foreach($valuers as $val)
                                    <option value="{{ $val->code }}">{{ strtoupper($val->code) }} - {{ $val->name }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div class="col-md-5">
                            <div class="small text-muted">Assigned PDF Format</div>
                            <span class="badge bg-primary" id="ciFormatBadge">—</span>
                        </div>
                        <div class="col-md-2 text-md-end">
                            @if(auth()->user()->roles->contains('name', 'Super Admin') || auth()->user()->roles->contains('name', 'KKDA Admin'))
                                <a href="{{ route('valuers.index') }}" class="text-primary text-decoration-none font-weight-bold">
                                    <i class="fas fa-sliders-h mr-1"></i> Valuer Settings
                                </a>
                            @endif
                        </div>
                    </div>
                    <div id="ciMixedValuerWarning" class="alert alert-warning py-1 px-2 mb-0 small d-none">
                        <i class="fas fa-exclamation-triangle mr-1"></i> Selected works have different valuers. Verify the chosen valuer profile &amp; format before generating.
                    </div>
                    <div class="d-flex flex-wrap gap-3 pt-1 border-top" id="ciValuerPreview"></div>
                </div>

                <!-- Invoice Metadata -->
                    <div class="row g-3">
                        <div class="col-md-3">
                            <label class="form-label small font-weight-bold">Invoice No. <span class="text-danger">*</span></label>
                            <input type="text" class="form-control form-control-sm" id="ciInvoiceNumber" name="invoice_number" required value="{{ $nextInvoiceNumber }}">
                        </div>
                        <div class="col-md-3">
                            <label class="form-label small font-weight-bold">Invoice Date <span class="text-danger">*</span></label>
                            <input type="date" class="form-control form-control-sm" id="ciInvoiceDate" name="invoice_date" required value="{{ now()->format('Y-m-d') }}">
                        </div>
                        <div class="col-md-3">
                            <label class="form-label small font-weight-bold">Reference No. &amp; Date</label>
                            <input type="text" class="form-control form-control-sm" id="ciReferenceNoDate" name="reference_no_date" placeholder="e.g. SBI/NOV/2043 dt. 27-Nov-26">
                        </div>
                        <div class="col-md-3">
                            <label class="form-label small font-weight-bold">Other References</label>
                            <input type="text" class="form-control form-control-sm" id="ciOtherReferences" name="other_references">
                        </div>
                        <div class="col-md-4">
                            <label class="form-label small font-weight-bold">Buyer's Order No. (Bank / Branch)</label>
                            <input type="text" class="form-control form-control-sm" id="ciBuyersOrderNo" name="buyers_order_no" placeholder="e.g. SBI, SME HOWRAH">
                        </div>
                        <div class="col-md-4">
                            <label class="form-label small font-weight-bold">Buyer's Order Date</label>
                            <input type="date" class="form-control form-control-sm" id="ciBuyersOrderDate" name="buyers_order_date" value="{{ now()->format('Y-m-d') }}">
                        </div>
                        <div class="col-md-4">
                            <label class="form-label small font-weight-bold">Payment Status <span class="text-danger">*</span></label>
                            <select class="form-select form-select-sm" id="ciPaymentStatus" name="payment_status">
                                <option value="Payment Due">Payment Due</option>
                                <option value="Paid">Paid</option>
                            </select>
                        </div>
                    </div>

                    <hr class="my-2">

                    <!-- Buyer (Bill To) -->
                    <div>
                        <div class="d-flex flex-wrap justify-content-between align-items-center mb-2 gap-2">
                            <h6 class="mb-0 font-weight-bold text-primary">Buyer (Bill to)</h6>
                            <div class="btn-group btn-group-sm" role="group">
                                <button type="button" class="btn btn-outline-primary" id="btnBuyerPresetApplicant">Use Applicant</button>
                                <button type="button" class="btn btn-outline-secondary" id="btnBuyerPresetBank">Use Bank Branch</button>
                            </div>
                        </div>
                        <div class="row g-3">
                            <div class="col-md-4">
                                <label class="form-label small font-weight-bold">Buyer Name <span class="text-danger">*</span></label>
                                <input type="text" class="form-control form-control-sm" id="ciBuyerName" name="buyer_name" required>
                            </div>
                            <div class="col-md-3">
                                <label class="form-label small font-weight-bold">GSTIN / UIN</label>
                                <input type="text" class="form-control form-control-sm text-uppercase" id="ciBuyerGstin" name="buyer_gstin" placeholder="e.g. 19AACCC4600R1ZE">
                            </div>
                            <div class="col-md-3">
                                <label class="form-label small font-weight-bold">State Name</label>
                                <input type="text" class="form-control form-control-sm" id="ciBuyerStateName" name="buyer_state_name" value="West Bengal">
                            </div>
                            <div class="col-md-2">
                                <label class="form-label small font-weight-bold">State Code</label>
                                <input type="text" class="form-control form-control-sm" id="ciBuyerStateCode" name="buyer_state_code" value="19">
                            </div>
                            <div class="col-md-6">
                                <label class="form-label small font-weight-bold">Buyer Address</label>
                                <textarea class="form-control form-control-sm" id="ciBuyerAddress" name="buyer_address" rows="2"></textarea>
                            </div>
                            <div class="col-md-3">
                                <label class="form-label small font-weight-bold">Buyer Phone</label>
                                <input type="text" class="form-control form-control-sm" id="ciBuyerPhone" name="buyer_phone">
                            </div>
                            <div class="col-md-3">
                                <label class="form-label small font-weight-bold">Buyer PAN</label>
                                <input type="text" class="form-control form-control-sm text-uppercase" id="ciBuyerPan" name="buyer_pan">
                            </div>
                        </div>
                    </div>

                    <hr class="my-2">

                    <!-- Line Items -->
                    <div>
                        <div class="d-flex justify-content-between align-items-center mb-2">
                            <h6 class="mb-0 font-weight-bold text-primary">
                                Line Items (1 row per selected work)
                                <span class="text-muted font-weight-normal small ms-2">Heading: <strong id="ciParticularsHeadingPreview">VALUATION FEES</strong></span>
                            </h6>
                            <span class="badge bg-info text-dark" id="ciTaxModeBadge">CGST + SGST (Intra-State)</span>
                        </div>
                        <div class="table-responsive">
                            <table class="table table-sm table-bordered mb-0 ci-items-table">
                                <thead class="table-light">
                                    <tr>
                                        <th style="width: 34px;" class="text-center">Sl</th>
                                        <th style="min-width: 230px;">Particulars <span class="text-danger">*</span></th>
                                        <th style="width: 84px; min-width: 84px;">HSN/SAC</th>
                                        <th style="width: 68px; min-width: 68px;">GST %</th>
                                        <th style="width: 64px; min-width: 64px;">Qty</th>
                                        <th style="width: 84px; min-width: 84px;">Rate</th>
                                        <th style="width: 60px; min-width: 60px;">per</th>
                                        <th style="width: 112px; min-width: 112px;">Taxable Amt <span class="text-danger">*</span></th>
                                        <th style="width: 94px; min-width: 94px;" class="text-end">Line Total</th>
                                    </tr>
                                </thead>
                                <tbody id="ciItemsBody"></tbody>
                                <tbody id="ciDocketBody">
                                    <tr class="table-warning" id="ciDocketRow">
                                        <td class="text-center align-middle"><span class="badge bg-secondary">Fixed</span></td>
                                        <td>
                                            <div class="input-group input-group-sm">
                                                <span class="input-group-text font-weight-bold">Docket Charges</span>
                                                <input type="text" class="form-control form-control-sm" id="ciDocketName" placeholder="e.g. By post">
                                            </div>
                                        </td>
                                        <td><input type="text" class="form-control form-control-sm" id="ciDocketSac" placeholder="—"></td>
                                        <td><input type="number" step="0.01" min="0" max="0" class="form-control form-control-sm bg-light" id="ciDocketGst" value="0" readonly title="GST is not applicable to Docket Charges"></td>
                                        <td colspan="3" class="text-end align-middle text-muted small font-weight-bold">Charges (No GST):</td>
                                        <td><input type="number" step="0.01" min="0" class="form-control form-control-sm" id="ciDocketCharge" placeholder="e.g. 1000"></td>
                                        <td class="text-end align-middle font-weight-bold" id="ciDocketLineTotal">0.00</td>
                                    </tr>
                                </tbody>
                                <tfoot class="table-light">
                                    <tr>
                                        <td colspan="7" class="text-end font-weight-bold">Taxable Value:</td>
                                        <td colspan="2" class="text-end font-weight-bold" id="ciSummaryTaxable">0.00</td>
                                    </tr>
                                    <tr id="ciCgstRow">
                                        <td colspan="7" class="text-end">CGST:</td>
                                        <td colspan="2" class="text-end" id="ciSummaryCgst">0.00</td>
                                    </tr>
                                    <tr id="ciSgstRow">
                                        <td colspan="7" class="text-end">SGST:</td>
                                        <td colspan="2" class="text-end" id="ciSummarySgst">0.00</td>
                                    </tr>
                                    <tr id="ciIgstRow" class="d-none">
                                        <td colspan="7" class="text-end">IGST:</td>
                                        <td colspan="2" class="text-end" id="ciSummaryIgst">0.00</td>
                                    </tr>
                                    <tr>
                                        <td colspan="7" class="text-end font-weight-bold text-success">Grand Total (₹):</td>
                                        <td colspan="2" class="text-end font-weight-bold text-success" id="ciSummaryGrandTotal">0.00</td>
                                    </tr>
                                </tfoot>
                            </table>
                        </div>
                    </div>
            </div>
            <div class="modal-footer flex-shrink-0 bg-white">
                <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                <button type="submit" class="btn btn-success px-4" id="ciSubmitBtn">
                    <i class="fas fa-file-pdf mr-1"></i> Generate Invoice PDF &amp; Mark Billed
                </button>
            </div>
        </form>
    </div>
</div>

<script>
document.addEventListener('DOMContentLoaded', function() {
    const modal = document.getElementById('billingModal');
    const form = document.getElementById('billingForm');
    const workIdInput = document.getElementById('billingWorkId');
    const modeInput = document.getElementById('billingFormMode');
    const submitBtn = document.getElementById('billingSubmitBtn');
    const titleEl = document.getElementById('billingModalTitle');

    function getCsrf() {
        return document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || '{{ csrf_token() }}';
    }

    function openModal(mode, workId, data) {
        data = data || {};
        workIdInput.value = workId;
        modeInput.value = mode;
        document.getElementById('billingInvoiceNumber').value = data.invoice_number || '';
        document.getElementById('billingInvoiceDate').value = data.invoice_date || '';
        document.getElementById('billingInvoiceAmount').value = data.invoice_amount != null ? data.invoice_amount : '';
        document.getElementById('billingAmountWithoutGst').value = data.amount_without_gst != null ? data.amount_without_gst : '';
        document.getElementById('billingGstAmount').value = data.gst_amount != null ? data.gst_amount : '';
        document.getElementById('billingPaymentStatus').value = data.payment_status || 'Payment Due';
        titleEl.textContent = mode === 'mark' ? 'Mark billing done' : 'Edit billing';
        submitBtn.textContent = 'Save';
        bootstrap.Modal.getOrCreateInstance(modal).show();
    }

    document.querySelectorAll('.btn-mark-billing').forEach(function(btn) {
        btn.addEventListener('click', function() {
            openModal('mark', this.getAttribute('data-work-id'));
        });
    });

    document.querySelectorAll('.btn-edit-billing').forEach(function(btn) {
        btn.addEventListener('click', function() {
            openModal('edit', this.getAttribute('data-work-id'), {
                invoice_number: this.getAttribute('data-invoice-number') || '',
                invoice_date: this.getAttribute('data-invoice-date') || '',
                invoice_amount: this.getAttribute('data-invoice-amount') || '',
                amount_without_gst: this.getAttribute('data-amount-without-gst') || '',
                gst_amount: this.getAttribute('data-gst-amount') || '',
                payment_status: this.getAttribute('data-payment-status') || 'Payment Due'
            });
        });
    });

    form.addEventListener('submit', function(e) {
        e.preventDefault();
        const workId = workIdInput.value;
        const mode = modeInput.value;
        const formData = new FormData(form);
        formData.delete('_token');
        formData.delete('work_id');
        formData.delete('_mode');
        const payload = {};
        formData.forEach((v, k) => { if (v) payload[k] = v; });

        const url = mode === 'mark'
            ? '{{ url("works") }}/' + workId + '/mark-billing-done'
            : '{{ url("works") }}/' + workId + '/billing';
        const method = mode === 'mark' ? 'POST' : 'PATCH';

        submitBtn.disabled = true;
        fetch(url, {
            method: method,
            headers: {
                'Content-Type': 'application/json',
                'X-CSRF-TOKEN': getCsrf(),
                'Accept': 'application/json',
                'X-Requested-With': 'XMLHttpRequest'
            },
            body: JSON.stringify(payload)
        })
        .then(function(r) { return r.json().then(function(j) { return { ok: r.ok, json: j }; }); })
        .then(function(_ref) {
            var ok = _ref.ok, json = _ref.json;
            submitBtn.disabled = false;
            if (ok && json.success) {
                bootstrap.Modal.getOrCreateInstance(modal).hide();
                location.reload();
            } else {
                alert(json.message || 'An error occurred.');
            }
        })
        .catch(function(err) {
            submitBtn.disabled = false;
            alert('An error occurred.');
            console.error(err);
        });
    });

    // --- Create Invoice (Single & Combined) ---
    const valuerProfiles = @json($valuerProfiles);
    const workTypeHeadings = @json($workTypeHeadings);
    const valuerCodes = Object.keys(valuerProfiles);
    let activeValuer = valuerProfiles[valuerCodes[0]] || {
        id: null, code: 'a', name: 'Default', invoice_format: 'kkda_tally', format_label: 'KKDA Tally Tax Invoice',
        is_non_gst: false, company_name: '', gstin: '', pan: '', state_name: 'West Bengal', state_code: '19',
        bank_name: '', upi_id: '', has_qr_image: false, default_sac_code: '998331', default_gst_rate: 18,
        default_taxable_amount: 3000, default_particulars_prefix: 'VALUATION FEES', next_invoice_number: @json($nextInvoiceNumber),
    };

    const selectAllEl = document.getElementById('selectAllWorks');
    const createCombinedBtn = document.getElementById('btnCreateCombinedInvoice');
    const selectedBadgeEl = document.getElementById('selectedWorksCountBadge');
    const ciModalEl = document.getElementById('createInvoiceModal');
    const ciForm = document.getElementById('createInvoiceForm');
    const ciValuerSelect = document.getElementById('ciValuerSelect');
    const ciItemsBody = document.getElementById('ciItemsBody');
    const ciDocketNameInput = document.getElementById('ciDocketName');
    const ciDocketSacInput = document.getElementById('ciDocketSac');
    const ciDocketGstInput = document.getElementById('ciDocketGst');
    const ciDocketChargeInput = document.getElementById('ciDocketCharge');
    const ciDocketLineTotalEl = document.getElementById('ciDocketLineTotal');
    const ciErrorBox = document.getElementById('invoiceErrorBox');
    const ciSubmitBtn = document.getElementById('ciSubmitBtn');
    const ciInvoiceNumberInput = document.getElementById('ciInvoiceNumber');
    const ciInvoiceDateInput = document.getElementById('ciInvoiceDate');
    const ciBuyerStateCodeInput = document.getElementById('ciBuyerStateCode');
    let activeWorks = [];
    let invoiceNumberTouched = false;

    function getCheckedWorks() {
        const list = [];
        document.querySelectorAll('.work-select-checkbox:checked').forEach(function(cb) {
            try {
                list.push(JSON.parse(cb.getAttribute('data-work')));
            } catch (e) {}
        });
        return list;
    }

    function refreshSelectionToolbar() {
        if (!createCombinedBtn || !selectedBadgeEl) return;
        const count = document.querySelectorAll('.work-select-checkbox:checked').length;
        selectedBadgeEl.textContent = count;
        createCombinedBtn.disabled = count === 0;
    }

    if (selectAllEl) {
        selectAllEl.addEventListener('change', function() {
            document.querySelectorAll('.work-select-checkbox').forEach(function(cb) {
                cb.checked = selectAllEl.checked;
            });
            refreshSelectionToolbar();
        });
    }

    document.querySelectorAll('.work-select-checkbox').forEach(function(cb) {
        cb.addEventListener('change', refreshSelectionToolbar);
    });

    if (ciInvoiceNumberInput) {
        ciInvoiceNumberInput.addEventListener('input', function() {
            invoiceNumberTouched = true;
        });
    }

    function fetchNextNumberForCurrentValuer() {
        if (invoiceNumberTouched || !ciInvoiceDateInput.value) return;
        const params = new URLSearchParams({
            date: ciInvoiceDateInput.value,
            valuer_id: activeValuer.id || '',
            valuer_code: activeValuer.code || '',
        });
        fetch('{{ route("account.nextInvoiceNumber") }}?' + params.toString(), {
            headers: { 'Accept': 'application/json', 'X-Requested-With': 'XMLHttpRequest' }
        })
        .then(r => r.json())
        .then(data => {
            if (data.success && data.invoice_number) {
                ciInvoiceNumberInput.value = data.invoice_number;
            }
        })
        .catch(() => {});
    }

    if (ciInvoiceDateInput) {
        ciInvoiceDateInput.addEventListener('change', fetchNextNumberForCurrentValuer);
    }

    function isInterState() {
        if (activeValuer.is_non_gst) return false;
        const bCode = (ciBuyerStateCodeInput?.value || '').trim();
        const cCode = (activeValuer.state_code || '').trim();
        return bCode !== '' && cCode !== '' && bCode !== cCode;
    }

    function recalculateTotals() {
        const isNonGst = !!activeValuer.is_non_gst;
        const interState = isInterState();
        document.getElementById('ciTaxModeBadge').textContent = isNonGst
            ? 'Non-GST (0% Tax)'
            : (interState ? 'IGST (Inter-State)' : 'CGST + SGST (Intra-State)');
        document.getElementById('ciCgstRow').classList.toggle('d-none', isNonGst || interState);
        document.getElementById('ciSgstRow').classList.toggle('d-none', isNonGst || interState);
        document.getElementById('ciIgstRow').classList.toggle('d-none', isNonGst || !interState);

        let sumTaxable = 0, sumCgst = 0, sumSgst = 0, sumIgst = 0;

        ciItemsBody.querySelectorAll('tr').forEach(function(tr) {
            const taxable = parseFloat(tr.querySelector('.ci-item-taxable').value) || 0;
            const gstInput = tr.querySelector('.ci-item-gst');
            const gstRate = isNonGst ? 0 : (parseFloat(gstInput.value) || 0);
            const tax = isNonGst ? 0 : (Math.round(taxable * (gstRate / 100) * 100) / 100);
            let cgst = 0, sgst = 0, igst = 0;
            if (!isNonGst) {
                if (interState) {
                    igst = tax;
                } else {
                    cgst = Math.round((tax / 2) * 100) / 100;
                    sgst = Math.round((tax - cgst) * 100) / 100;
                }
            }
            const lineTotal = taxable + cgst + sgst + igst;
            tr.querySelector('.ci-item-line-total').textContent = lineTotal.toFixed(2);

            sumTaxable += taxable;
            sumCgst += cgst;
            sumSgst += sgst;
            sumIgst += igst;
        });

        const docketCharge = Math.max(0, parseFloat(ciDocketChargeInput?.value) || 0);
        if (ciDocketLineTotalEl) {
            ciDocketLineTotalEl.textContent = docketCharge.toFixed(2);
        }
        sumTaxable += docketCharge;

        const grandTotal = sumTaxable + sumCgst + sumSgst + sumIgst;
        document.getElementById('ciSummaryTaxable').textContent = sumTaxable.toFixed(2);
        document.getElementById('ciSummaryCgst').textContent = sumCgst.toFixed(2);
        document.getElementById('ciSummarySgst').textContent = sumSgst.toFixed(2);
        document.getElementById('ciSummaryIgst').textContent = sumIgst.toFixed(2);
        document.getElementById('ciSummaryGrandTotal').textContent = grandTotal.toFixed(2);
    }

    if (ciBuyerStateCodeInput) {
        ciBuyerStateCodeInput.addEventListener('input', recalculateTotals);
    }

    function applyBuyerPreset(mode) {
        if (!activeWorks.length) return;
        const first = activeWorks[0];
        const nameEl = document.getElementById('ciBuyerName');
        const gstinEl = document.getElementById('ciBuyerGstin');
        const addrEl = document.getElementById('ciBuyerAddress');
        const appBtn = document.getElementById('btnBuyerPresetApplicant');
        const bankBtn = document.getElementById('btnBuyerPresetBank');

        if (mode === 'bank') {
            nameEl.value = first.bank_branch_name || first.bank_name || first.applicant || '';
            gstinEl.value = first.bank_branch_gstin || '';
            addrEl.value = '';
            bankBtn?.classList.remove('btn-outline-secondary');
            bankBtn?.classList.add('btn-primary');
            appBtn?.classList.remove('btn-primary');
            appBtn?.classList.add('btn-outline-primary');
        } else {
            nameEl.value = first.applicant || '';
            gstinEl.value = '';
            addrEl.value = first.address || '';
            appBtn?.classList.remove('btn-outline-primary');
            appBtn?.classList.add('btn-primary');
            bankBtn?.classList.remove('btn-primary');
            bankBtn?.classList.add('btn-outline-secondary');
        }
    }

    document.getElementById('btnBuyerPresetApplicant')?.addEventListener('click', () => applyBuyerPreset('applicant'));
    document.getElementById('btnBuyerPresetBank')?.addEventListener('click', () => applyBuyerPreset('bank'));

    function escapeHtml(str) {
        return String(str || '').replace(/[&<>"']/g, function(m) {
            return ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#039;' })[m];
        });
    }

    function renderValuerPreview() {
        document.getElementById('ciFormatBadge').textContent = activeValuer.format_label || activeValuer.invoice_format;
        const qrText = activeValuer.has_qr_image
            ? 'Static QR'
            : (activeValuer.upi_id ? ('UPI (' + activeValuer.upi_id + ')') : 'None');
        document.getElementById('ciValuerPreview').innerHTML =
            '<span><strong>Supplier:</strong> ' + escapeHtml(activeValuer.company_name || '—') + '</span>' +
            '<span><strong>GSTIN:</strong> ' + escapeHtml(activeValuer.gstin || 'None') + '</span>' +
            '<span><strong>PAN:</strong> ' + escapeHtml(activeValuer.pan || '—') + '</span>' +
            '<span><strong>State:</strong> ' + escapeHtml(activeValuer.state_name || '—') + ' (' + escapeHtml(activeValuer.state_code || '—') + ')</span>' +
            '<span><strong>SAC:</strong> ' + escapeHtml(activeValuer.default_sac_code || '—') + '</span>' +
            '<span><strong>Default GST:</strong> ' + activeValuer.default_gst_rate + '%</span>' +
            '<span><strong>Bank:</strong> ' + escapeHtml(activeValuer.bank_name || 'Not set') + '</span>' +
            '<span><strong>QR/UPI:</strong> ' + escapeHtml(qrText) + '</span>';
    }

    function applyValuerProfile(code, updateItems) {
        activeValuer = valuerProfiles[code] || valuerProfiles[valuerCodes[0]] || activeValuer;
        if (ciValuerSelect && activeValuer.code) {
            ciValuerSelect.value = activeValuer.code;
        }
        renderValuerPreview();

        if (!invoiceNumberTouched) {
            ciInvoiceNumberInput.value = activeValuer.next_invoice_number || '';
            fetchNextNumberForCurrentValuer();
        }
        document.getElementById('ciBuyerStateName').value = activeValuer.state_name || 'West Bengal';
        document.getElementById('ciBuyerStateCode').value = activeValuer.state_code || '19';

        if (updateItems) {
            renderInvoiceItems();
        } else {
            recalculateTotals();
        }
    }

    function resolveWorkType(rawWorkType) {
        const raw = String(rawWorkType || '').trim().toLowerCase();
        return Object.keys(workTypeHeadings).find(k => k.toLowerCase() === raw) || 'Valuation';
    }

    function getHeadingForWorkType(workType) {
        const matched = resolveWorkType(workType);
        return workTypeHeadings[matched] || 'VALUATION FEES';
    }

    function updateParticularsHeadingPreview() {
        const headingEl = document.getElementById('ciParticularsHeadingPreview');
        if (!headingEl) return;
        const headings = [];
        ciItemsBody.querySelectorAll('.ci-item-work-type').forEach(function(sel) {
            const h = getHeadingForWorkType(sel.value);
            if (!headings.includes(h)) headings.push(h);
        });
        headingEl.textContent = headings.length ? headings.join(', ') : 'VALUATION FEES';
    }

    if (ciDocketChargeInput) {
        ciDocketChargeInput.addEventListener('input', recalculateTotals);
    }

    if (ciValuerSelect) {
        ciValuerSelect.addEventListener('change', function() {
            invoiceNumberTouched = false;
            applyValuerProfile(this.value, true);
        });
    }

    function renderInvoiceItems() {
        ciItemsBody.innerHTML = '';
        const sac = activeValuer.default_sac_code || '998331';
        const gstRate = activeValuer.is_non_gst ? 0 : (activeValuer.default_gst_rate ?? 18);
        const defaultFee = activeValuer.default_taxable_amount ?? 3000;
        const workTypeNames = Object.keys(workTypeHeadings);

        activeWorks.forEach(function(w, idx) {
            const particulars = w.applicant || ('Work #' + w.id);
            const selectedWorkType = resolveWorkType(w.work_type);
            const headingText = getHeadingForWorkType(selectedWorkType);
            const workTypeOptionsHtml = workTypeNames.map(function(name) {
                return '<option value="' + escapeHtml(name) + '"' + (name === selectedWorkType ? ' selected' : '') + '>' + escapeHtml(name) + '</option>';
            }).join('');

            const tr = document.createElement('tr');
            tr.setAttribute('data-work-id', w.id);
            tr.innerHTML =
                '<td class="text-center align-top">' + (idx + 1) + '</td>' +
                '<td class="align-top">' +
                    '<div class="d-flex align-items-center gap-1 mb-1">' +
                        '<select class="form-select form-select-sm ci-item-work-type" style="max-width: 170px;">' + workTypeOptionsHtml + '</select>' +
                        '<span class="badge bg-light text-dark border ci-item-heading-badge">' + escapeHtml(headingText) + '</span>' +
                    '</div>' +
                    '<input type="text" class="form-control form-control-sm ci-item-particulars" required value="' + escapeHtml(particulars) + '">' +
                '</td>' +
                '<td class="align-top"><input type="text" class="form-control form-control-sm ci-item-sac" value="' + escapeHtml(sac) + '"></td>' +
                '<td class="align-top"><input type="number" step="0.01" min="0" max="100" class="form-control form-control-sm ci-item-gst" required value="' + gstRate + '"' + (activeValuer.is_non_gst ? ' readonly' : '') + '></td>' +
                '<td class="align-top"><input type="text" class="form-control form-control-sm ci-item-qty"></td>' +
                '<td class="align-top"><input type="number" step="0.01" min="0" class="form-control form-control-sm ci-item-rate"></td>' +
                '<td class="align-top"><input type="text" class="form-control form-control-sm ci-item-per"></td>' +
                '<td class="align-top"><input type="number" step="0.01" min="0" class="form-control form-control-sm ci-item-taxable" required value="' + defaultFee + '" placeholder="3000"></td>' +
                '<td class="text-end align-top font-weight-bold ci-item-line-total">0.00</td>';

            tr.querySelector('.ci-item-work-type').addEventListener('change', function() {
                tr.querySelector('.ci-item-heading-badge').textContent = getHeadingForWorkType(this.value);
                updateParticularsHeadingPreview();
            });
            tr.querySelector('.ci-item-taxable').addEventListener('input', recalculateTotals);
            tr.querySelector('.ci-item-gst').addEventListener('input', recalculateTotals);
            ciItemsBody.appendChild(tr);
        });

        updateParticularsHeadingPreview();
        recalculateTotals();
    }

    function openCreateInvoiceModal(works) {
        if (!works || !works.length) return;
        activeWorks = works;
        invoiceNumberTouched = false;
        ciErrorBox.classList.add('d-none');
        ciErrorBox.textContent = '';

        ciInvoiceDateInput.value = '{{ now()->format("Y-m-d") }}';

        const banks = [...new Set(works.map(w => w.bank_name).filter(Boolean))];
        const refCode = [banks.join('/'), works.length].filter(Boolean).join('/');
        const refDate = works[0].assignment_date || '{{ now()->format("d-M-y") }}';
        document.getElementById('ciReferenceNoDate').value = refDate ? (refCode + ' dt. ' + refDate) : refCode;

        const branches = [...new Set(works.map(w => w.bank_branch_name).filter(Boolean))];
        document.getElementById('ciBuyersOrderNo').value = branches.join(', ');
        document.getElementById('ciBuyersOrderDate').value = works[0].assignment_date_iso || '{{ now()->format("Y-m-d") }}';
        document.getElementById('ciOtherReferences').value = '';
        document.getElementById('ciBuyerPhone').value = '';
        document.getElementById('ciBuyerPan').value = '';

        const distinctValuers = [...new Set(works.map(w => (w.valuer || '').toLowerCase()).filter(Boolean))];
        document.getElementById('ciMixedValuerWarning').classList.toggle('d-none', distinctValuers.length <= 1);
        const initialValuerCode = (distinctValuers[0] && valuerProfiles[distinctValuers[0]]) ? distinctValuers[0] : valuerCodes[0];

        if (ciDocketNameInput) ciDocketNameInput.value = '';
        if (ciDocketSacInput) ciDocketSacInput.value = '';
        if (ciDocketGstInput) ciDocketGstInput.value = '0';
        if (ciDocketChargeInput) ciDocketChargeInput.value = '';

        applyBuyerPreset('bank');

        document.getElementById('createInvoiceModalTitle').innerHTML =
            '<i class="fas fa-file-invoice-dollar mr-2"></i> ' +
            (works.length > 1 ? 'Create Combined Tax Invoice (' + works.length + ' Works)' : 'Create Tax Invoice');

        applyValuerProfile(initialValuerCode, true);
        bootstrap.Modal.getOrCreateInstance(ciModalEl).show();
    }

    if (createCombinedBtn) {
        createCombinedBtn.addEventListener('click', function() {
            openCreateInvoiceModal(getCheckedWorks());
        });
    }

    document.querySelectorAll('.btn-single-invoice').forEach(function(btn) {
        btn.addEventListener('click', function() {
            try {
                const w = JSON.parse(this.getAttribute('data-work'));
                openCreateInvoiceModal([w]);
            } catch (e) {}
        });
    });

    if (ciForm) {
        ciForm.addEventListener('submit', function(e) {
            e.preventDefault();
            ciErrorBox.classList.add('d-none');

            const items = [];
            const workIds = [];
            ciItemsBody.querySelectorAll('tr').forEach(function(tr) {
                const workId = parseInt(tr.getAttribute('data-work-id'), 10);
                workIds.push(workId);
                const rateVal = tr.querySelector('.ci-item-rate').value;
                const rowWorkType = tr.querySelector('.ci-item-work-type')?.value || 'Valuation';
                items.push({
                    work_id: workId,
                    work_type: rowWorkType,
                    particulars_heading: getHeadingForWorkType(rowWorkType),
                    particulars: tr.querySelector('.ci-item-particulars').value,
                    hsn_sac: tr.querySelector('.ci-item-sac').value || null,
                    gst_rate: parseFloat(tr.querySelector('.ci-item-gst').value) || 0,
                    quantity: tr.querySelector('.ci-item-qty').value || null,
                    rate: rateVal !== '' ? parseFloat(rateVal) : null,
                    per: tr.querySelector('.ci-item-per').value || null,
                    taxable_amount: parseFloat(tr.querySelector('.ci-item-taxable').value) || 0,
                });
            });

            const docketCharge = Math.max(0, parseFloat(ciDocketChargeInput?.value) || 0);
            if (docketCharge > 0) {
                const docketDetail = (ciDocketNameInput?.value || '').trim();
                items.push({
                    work_id: null,
                    particulars: docketDetail ? ('Docket Charges - ' + docketDetail) : 'Docket Charges',
                    hsn_sac: ciDocketSacInput?.value || null,
                    gst_rate: 0,
                    quantity: null,
                    rate: null,
                    per: null,
                    taxable_amount: docketCharge,
                });
            }

            const payload = {
                work_ids: workIds,
                valuer_id: activeValuer.id || null,
                valuer_code: activeValuer.code || null,
                invoice_number: ciInvoiceNumberInput.value,
                invoice_date: ciInvoiceDateInput.value,
                reference_no_date: document.getElementById('ciReferenceNoDate').value || null,
                other_references: document.getElementById('ciOtherReferences').value || null,
                buyers_order_no: document.getElementById('ciBuyersOrderNo').value || null,
                buyers_order_date: document.getElementById('ciBuyersOrderDate').value || null,
                buyer_name: document.getElementById('ciBuyerName').value,
                buyer_address: document.getElementById('ciBuyerAddress').value || null,
                buyer_phone: document.getElementById('ciBuyerPhone').value || null,
                buyer_gstin: document.getElementById('ciBuyerGstin').value || null,
                buyer_pan: document.getElementById('ciBuyerPan').value || null,
                buyer_state_name: document.getElementById('ciBuyerStateName').value || null,
                buyer_state_code: document.getElementById('ciBuyerStateCode').value || null,
                payment_status: document.getElementById('ciPaymentStatus').value,
                items: items,
            };

            ciSubmitBtn.disabled = true;
            fetch('{{ route("account.createInvoice") }}', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    'X-CSRF-TOKEN': getCsrf(),
                    'Accept': 'application/json',
                    'X-Requested-With': 'XMLHttpRequest'
                },
                body: JSON.stringify(payload)
            })
            .then(r => r.json().then(j => ({ ok: r.ok, json: j })))
            .then(function(res) {
                ciSubmitBtn.disabled = false;
                if (res.ok && res.json.success) {
                    bootstrap.Modal.getOrCreateInstance(ciModalEl).hide();
                    if (res.json.pdf_url) {
                        window.open(res.json.pdf_url, '_blank');
                    }
                    location.reload();
                } else {
                    const msg = res.json.message || 'Validation failed.';
                    const details = res.json.errors ? Object.values(res.json.errors).flat().join(' ') : '';
                    ciErrorBox.textContent = details ? (msg + ' ' + details) : msg;
                    ciErrorBox.classList.remove('d-none');
                }
            })
            .catch(function(err) {
                ciSubmitBtn.disabled = false;
                ciErrorBox.textContent = 'An unexpected error occurred while creating the invoice.';
                ciErrorBox.classList.remove('d-none');
                console.error(err);
            });
        });
    }
});
</script>
@endsection
