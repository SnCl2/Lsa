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
    <div class="d-flex justify-content-between align-items-center mb-4">
        <h2 class="text-xl font-bold tracking-tight text-slate-900 sm:text-2xl mb-0">Edit Work</h2>
        <a href="{{ route('works.index') }}" class="btn btn-outline-secondary btn-sm">
            <i class="fas fa-arrow-left"></i> Back to Works
        </a>
    </div>
    <form action="{{ route('works.update', $work->id) }}" method="POST" enctype="multipart/form-data">
        @csrf
        @method('PUT')
        <div class="form-row">
            <div class="form-group col-md-6">
                <label for="custom_id">Custom ID</label>
                <input type="text"
                       class="form-control bg-light"
                       id="custom_id"
                       value="{{ $work->custom_id }}"
                       data-original-valuer="{{ $work->valuer }}"
                       data-original-custom-id="{{ $work->custom_id }}"
                       readonly
                       disabled>
                <small class="form-text text-muted" id="custom_id_help">Auto-generated sequence number (updates automatically if Valuer changes).</small>
            </div>
            @if(auth()->user()->roles->contains('name', 'Super Admin') || auth()->user()->roles->contains('name', 'KKDA Admin'))
            <div class="form-group col-md-6">
                <label for="assignment_date">Assignment Date</label>
                <input type="date" class="form-control" id="assignment_date" name="assignment_date" value="{{ $work->assignment_date ? (is_string($work->assignment_date) ? $work->assignment_date : $work->assignment_date->format('Y-m-d')) : '' }}" >
            </div>
            @endif
        </div>
        <div class="form-row">
            <div class="form-group col-md-6">
                <label for="name_of_applicant">Name of Applicant</label>
                <input type="text" class="form-control" id="name_of_applicant" name="name_of_applicant" value="{{ $work->name_of_applicant }}" required>
            </div>
            <div class="form-group col-md-6">
                <label for="number_of_applicants">Contact Number</label>
                <input type="number" class="form-control" id="number_of_applicants" name="number_of_applicants" value="{{ $work->number_of_applicants }}" required>
            </div>
        </div>
        <div class="form-row">
            <div class="form-group col-md-6">
                <label for="bank_name">Bank Name</label>
                <select class="form-control select2-search" id="bank_name" name="bank_name" data-placeholder="Search or select bank...">
                    <option value="">Select Bank Name</option>
                    @php
                        $currentBankName = old('bank_name', $work->bank_name);
                        $foundBank = false;
                    @endphp
                    @if(isset($bankNames))
                        @foreach($bankNames as $bn)
                            @if($currentBankName == $bn->name)
                                @php $foundBank = true; @endphp
                            @endif
                            <option value="{{ $bn->name }}" {{ $currentBankName == $bn->name ? 'selected' : '' }}>{{ $bn->name }}</option>
                        @endforeach
                    @endif
                    @if($currentBankName && !$foundBank)
                        <option value="{{ $currentBankName }}" selected>{{ $currentBankName }}</option>
                    @endif
                </select>
            </div>
            <div class="form-group col-md-6">
                <label for="bank_branch">Bank Branch</label>
                <select class="form-control select2-search" id="bank_branch" name="bank_branch" data-placeholder="Search or select bank branch...">
                    <option value="">Select Bank Branch</option>
                    @foreach($usersByRole['Bank Branch'] as $id => $name)
                        <option value="{{ $id }}" {{ $work->bank_branch == $id ? 'selected' : '' }}>{{ $name }}</option>
                    @endforeach
                </select>
            </div>
        </div>
        <div class="form-row">
            <div class="form-group col-md-6">
                <label for="rmls_number">RMLS Number</label>
                <input type="text" class="form-control" id="rmls_number" name="rmls_number" value="{{ old('rmls_number', $work->rmls_number) }}" placeholder="Enter RMLS Number">
            </div>
            <div class="form-group col-md-6">
                <label for="source">Source</label>
                <select class="form-control select2-search" id="source" name="source" data-placeholder="Search or select source...">
                    <option value="">Select Source</option>
                    @php
                        $currentSource = old('source', $work->source);
                        $foundSource = false;
                    @endphp
                    @if(isset($sources))
                        @foreach($sources as $s)
                            @if($currentSource == $s->name)
                                @php $foundSource = true; @endphp
                            @endif
                            <option value="{{ $s->name }}" {{ $currentSource == $s->name ? 'selected' : '' }}>{{ $s->name }}</option>
                        @endforeach
                    @endif
                    @if($currentSource && !$foundSource)
                        <option value="{{ $currentSource }}" selected>{{ $currentSource }}</option>
                    @endif
                </select>
            </div>
        </div>
        <div class="form-row">
            <div class="form-group col-md-12">
                <label for="address_line_1">HOLDING NO. / PREMISES NO.</label>
                <div class="d-flex">
                    <!-- Dropdown -->
                    @php
                        $selectedPrefix = '';
                        if (str_starts_with($work->address_line_1 ?? '', 'Holding No')) {
                            $selectedPrefix = 'Holding No';
                        } elseif (str_starts_with($work->address_line_1 ?? '', 'Premises No')) {
                            $selectedPrefix = 'Premises No';
                        } elseif (str_starts_with($work->address_line_1 ?? '', 'Khatian No')) {
                            $selectedPrefix = 'Khatian No';
                        }
                    @endphp
                    <select id="prefixSelect" class="form-control mr-2" style="max-width: 200px;">
                        <option value="">-- Select --</option>
                        <option value="Holding No" {{ $selectedPrefix == 'Holding No' ? 'selected' : '' }}>Holding No</option>
                        <option value="Premises No" {{ $selectedPrefix == 'Premises No' ? 'selected' : '' }}>Premises No</option>
                        <option value="Khatian No" {{ $selectedPrefix == 'Khatian No' ? 'selected' : '' }}>Khatian No</option>
                    </select>
            
                    <!-- Input -->
                    <input type="text" class="form-control" id="address_line_1" name="address_line_1" value="{{ $work->address_line_1 }}">
                </div>
            </div>
        </div>
        <div class="form-row">
            <div class="form-group col-md-6">
                <label for="pin_code">Pin Code</label>
                <input type="text" class="form-control" id="pin_code" name="pin_code" value="{{ $work->pin_code }}">
            </div>
            <div class="form-group col-md-6">
                <label for="police_station">Police Station</label>
                <input type="text" class="form-control" id="police_station" name="police_station" value="{{ $work->police_station }}">
            </div>
        </div>
        <div class="form-row">
            <div class="form-group col-md-6">
                <label for="project_name">Project Name</label>
                <select class="form-control select2-search" id="project_name" name="project_name" data-placeholder="Search or select project...">
                    <option value="">Select Project Name</option>
                    @php
                        $currentProjectName = old('project_name', $work->project_name);
                        $foundProject = false;
                    @endphp
                    @if(isset($projectNames))
                        @foreach($projectNames as $pn)
                            @if($currentProjectName == $pn->name)
                                @php $foundProject = true; @endphp
                            @endif
                            <option value="{{ $pn->name }}" {{ $currentProjectName == $pn->name ? 'selected' : '' }}>{{ $pn->name }}</option>
                        @endforeach
                    @endif
                    @if($currentProjectName && !$foundProject)
                        <option value="{{ $currentProjectName }}" selected>{{ $currentProjectName }}</option>
                    @endif
                </select>

                <!-- Dynamic Project Type & Rate Card -->
                <div id="project_info_box" class="mt-2 p-2 px-3 rounded border bg-light shadow-sm" style="display: none;">
                    <div class="d-flex align-items-center justify-content-between flex-wrap">
                        <div>
                            <span class="text-muted text-uppercase font-weight-bold mr-1" style="font-size: 0.72rem; letter-spacing: 0.5px;">Type:</span>
                            <span id="project_type_badge" class="badge badge-secondary px-2 py-1 font-weight-bold">Normal</span>
                        </div>
                        <div>
                            <span class="text-muted text-uppercase font-weight-bold mr-1" style="font-size: 0.72rem; letter-spacing: 0.5px;">Rate:</span>
                            <span id="project_rate_badge" class="font-weight-bold text-dark">—</span>
                        </div>
                    </div>
                </div>
            </div>
            <div class="form-group col-md-6">
                <label for="loan_amount_requested">Loan Amount Requested</label>
                <div class="d-flex">
                    <!-- Unit dropdown -->
                    @php
                        $selectedUnit = '';
                        if (str_ends_with(trim($work->loan_amount_requested ?? ''), 'Lakh')) {
                            $selectedUnit = 'Lakh';
                        } elseif (str_ends_with(trim($work->loan_amount_requested ?? ''), 'Cr')) {
                            $selectedUnit = 'Cr';
                        }
                    @endphp
                    <select class="form-control mr-2" id="unit" style="max-width: 200px;">
                        <option value="">Select Unit</option>
                        <option value="Lakh" {{ $selectedUnit == 'Lakh' ? 'selected' : '' }}>Lakh</option>
                        <option value="Cr" {{ $selectedUnit == 'Cr' ? 'selected' : '' }}>Cr</option>
                    </select>
            
                    <!-- Loan amount input -->
                    <input type="text" class="form-control" id="loan_amount_requested" name="loan_amount_requested" value="{{ $work->loan_amount_requested}}">
                </div>
            </div>
        </div>
        <div class="form-row">
            <div class="form-group col-md-6">
                <label for="loan_type">Loan Type</label>
                <select class="form-control" id="loan_type" name="loan_type">
                    <option value="">Select Loan Type</option>
                    @php
                        $currentLoanType = old('loan_type', $work->loan_type);
                        $foundCurrent = false;
                    @endphp
                    @foreach($loanTypes as $lt)
                        @if($currentLoanType == $lt->name)
                            @php $foundCurrent = true; @endphp
                        @endif
                        <option value="{{ $lt->name }}" {{ $currentLoanType == $lt->name ? 'selected' : '' }}>{{ $lt->name }}</option>
                    @endforeach
                    @if($currentLoanType && !$foundCurrent)
                        <option value="{{ $currentLoanType }}" selected>{{ $currentLoanType }}</option>
                    @endif
                </select>
            </div>
            <div class="form-group col-md-6">
                <label for="pdf_1">Upload PDF</label>
                <input type="file" class="form-control-file" id="pdf_1" name="pdf_1">
            </div>
        </div>
        <div class="form-row">
            <div class="form-group col-md-4">
                <label for="actual_value">FMV</label>
                <input type="number" step="0.01" class="form-control" id="actual_value" name="actual_value" value="{{ $work->actual_value }}" placeholder="Enter FMV">
            </div>
            <div class="form-group col-md-4">
                <label for="realised_value">RV</label>
                <input type="number" step="0.01" class="form-control" id="realised_value" name="realised_value" value="{{ $work->realised_value }}" placeholder="Enter RV">
            </div>
            <div class="form-group col-md-4">
                <label for="fair_market_value">DV</label>
                <input type="number" step="0.01" class="form-control" id="fair_market_value" name="fair_market_value" value="{{ $work->fair_market_value }}" placeholder="Enter DV">
            </div>
        </div>
        <div class="form-row">
            <div class="form-group col-md-6">
                <label for="work_type">Work Type</label>
                <select class="form-control" id="work_type" name="work_type" required>
                    <option value="">Select Work Type</option>
                    <option value="Valuation" {{ $work->work_type == 'Valuation' ? 'selected' : '' }}>Valuation</option>
                    <option value="Fair Rent Valuation" {{ $work->work_type == 'Fair Rent Valuation' ? 'selected' : '' }}>Fair Rent Valuation</option>
                    <option value="Estimate" {{ $work->work_type == 'Estimate' ? 'selected' : '' }}>Estimate</option>
                    <option value="Completion Certificate" {{ $work->work_type == 'Completion Certificate' ? 'selected' : '' }}>Completion Certificate</option>
                    <option value="Vetting" {{ $work->work_type == 'Vetting' ? 'selected' : '' }}>Vetting</option>
                </select>
            </div>
            <div class="form-group col-md-6">
                <label for="valuer">Valuer</label>
                <select class="form-control" id="valuer" name="valuer">
                    <option value="">Select Valuer</option>
                    @foreach($valuers as $v)
                        <option value="{{ $v->code }}" {{ $work->valuer == $v->code ? 'selected' : '' }}>
                            {{ strtoupper($v->code) }} - {{ $v->name }}
                        </option>
                    @endforeach
                </select>
            </div>
        </div>
        <div class="form-row">
            <div class="form-group col-md-12">
                <label for="remarks">Remarks</label>
                <textarea class="form-control" id="remarks" name="remarks" rows="3" placeholder="Enter remarks (optional)">{{ $work->remarks }}</textarea>
            </div>
        </div>
        @php
            $canManageAdminFields = (auth()->user()->roles->contains('name', 'Super Admin') || auth()->user()->roles->contains('name', 'KKDA Admin')) && !auth()->user()->roles->contains('name', 'In-Charge');
        @endphp
        @if($canManageAdminFields)
        <div class="form-row">
            <div class="form-group col-md-4">
                <label for="result">Result</label>
                <select class="form-control" id="result" name="result">
                    <option value="">Select Result</option>
                    <option value="Positive" {{ $work->result == 'Positive' ? 'selected' : '' }}>Positive</option>
                    <option value="Negative" {{ $work->result == 'Negative' ? 'selected' : '' }}>Negative</option>
                    <option value="Canceled" {{ $work->result == 'Canceled' ? 'selected' : '' }}>Canceled</option>
                    <option value="Return" {{ $work->result == 'Return' ? 'selected' : '' }}>Return</option>
                </select>
            </div>
            <div class="form-group col-md-4">
                <label for="status">Status</label>
                <select class="form-control" id="status" name="status">
                    <option value="New File" {{ $work->status == 'New File' ? 'selected' : '' }}>New File</option>
                    <option value="Surveying" {{ $work->status == 'Surveying' ? 'selected' : '' }}>Surveying</option>
                    <option value="Reporting" {{ $work->status == 'Reporting' ? 'selected' : '' }}>Reporting</option>
                    <option value="Checking" {{ $work->status == 'Checking' ? 'selected' : '' }}>Checking</option>
                    <option value="Printing" {{ $work->status == 'Printing' ? 'selected' : '' }}>Printing</option>
                    <option value="Completed" {{ $work->status == 'Completed' ? 'selected' : '' }}>Completed</option>
                </select>
                <small class="form-text text-muted">To set Completed, first mark Printed = Yes from the works list.</small>
            </div>
            <div class="form-group col-md-4">
                <label for="is_hold">Hold Status</label>
                <div class="custom-control custom-switch mt-2">
                    <input type="hidden" name="is_hold" value="0">
                    <input type="checkbox" class="custom-control-input" id="is_hold" name="is_hold" value="1" {{ old('is_hold', $work->is_hold) ? 'checked' : '' }}>
                    <label class="custom-control-label text-danger font-weight-bold" for="is_hold">
                        <i class="fas fa-pause-circle"></i> Put this work On Hold
                    </label>
                </div>
                <small class="form-text text-muted">Hold can be toggled without changing current workflow stage.</small>
            </div>
        </div>
        <div class="form-row">
            <div class="form-group col-md-4">
                <label for="report_submit_date">Report Submit Date</label>
                <input type="date" class="form-control" id="report_submit_date" name="report_submit_date" value="{{ $work->report_submit_date ? (is_string($work->report_submit_date) ? $work->report_submit_date : $work->report_submit_date->format('Y-m-d')) : '' }}" placeholder="Set when report is printed">
                <small class="form-text text-muted">Auto-set when Print is checked on index, or edit manually here.</small>
            </div>
            <div class="form-group col-md-4">
                <label for="payment_status">Payment Status</label>
                <select class="form-control" id="payment_status" name="payment_status">
                    <option value="Payment Due" {{ $work->payment_status == 'Payment Due' ? 'selected' : '' }}>Payment Due</option>
                    <option value="Paid" {{ $work->payment_status == 'Paid' ? 'selected' : '' }}>Paid</option>
                </select>
            </div>
            <div class="form-group col-md-4">
                <label for="delivery_status">Delivery Status</label>
                <select class="form-control" id="delivery_status" name="delivery_status">
                    <option value="Delivery Due" {{ $work->delivery_status == 'Delivery Due' ? 'selected' : '' }}>Delivery Due</option>
                    <option value="Delivery Done" {{ $work->delivery_status == 'Delivery Done' ? 'selected' : '' }}>Delivery Done</option>
                </select>
            </div>
        </div>
        <div class="form-row">
            <div class="form-group col-md-6">
                <label for="assignee_surveyor">Assignee Surveyor</label>
                <select class="form-control" id="assignee_surveyor" name="assignee_surveyor">
                    <option value="">Select Surveyor</option>
                    @foreach($usersByRole['Surveyor'] as $id => $name)
                        <option value="{{ $id }}" {{ $work->assignee_surveyor == $id ? 'selected' : '' }}>{{ $name }}</option>
                    @endforeach
                </select>
            </div>
            <div class="form-group col-md-6">
                <label for="assignee_reporter">Assignee Reporter</label>
                <select class="form-control" id="assignee_reporter" name="assignee_reporter">
                    <option value="">Select Reporter</option>
                    @foreach($usersByRole['Reporter'] as $id => $name)
                        <option value="{{ $id }}" {{ $work->assignee_reporter == $id ? 'selected' : '' }}>{{ $name }}</option>
                    @endforeach
                </select>
            </div>
        </div>
        <div class="form-row">
            <div class="form-group col-md-6">
                <label for="assignee_checker">Assignee Checker</label>
                <select class="form-control" id="assignee_checker" name="assignee_checker">
                    <option value="">Select Checker</option>
                    @foreach($usersByRole['Checker'] as $id => $name)
                        <option value="{{ $id }}" {{ $work->assignee_checker == $id ? 'selected' : '' }}>{{ $name }}</option>
                    @endforeach
                </select>
            </div>
            <div class="form-group col-md-6">
                <label for="assignee_delivery">Assignee Delivery</label>
                <select class="form-control" id="assignee_delivery" name="assignee_delivery">
                    <option value="">Select Delivery Person</option>
                    @foreach($usersByRole['Delivery Person'] as $id => $name)
                        <option value="{{ $id }}" {{ $work->assignee_delivery == $id ? 'selected' : '' }}>{{ $name }}</option>
                    @endforeach
                </select>
            </div>
        </div>
        @endif
        <button type="submit" class="btn btn-primary mt-3">Update Work</button>
    </form>
    @if($work->pdf_1)
                <div class="mt-4">
                    <label class="form-label">PDF Document:</label>
                    <!--<a>https://valuerkkda.com/public{{ Storage::url($work->pdf_1) }}</p>-->
                    <iframe src="https://valuerkkda.com/public{{ Storage::url($work->pdf_1) }}" width="100%" height="600px"></iframe>


                    

                </div>
            @endif
            
            <form action="{{ route('works.uploadDocuments', $work->id) }}" method="POST" enctype="multipart/form-data" class="p-4 border rounded bg-light">
              @csrf
              <div class="mb-3">
                <label for="final_report_word" class="form-label">Upload Final Report (Word)</label>
                <input class="form-control" type="file" name="final_report_word" id="final_report_word" accept=".doc,.docx">
              </div>
              <div class="mb-3">
                <label for="final_report_pdf" class="form-label">Upload Final Report (PDF)</label>
                <input class="form-control" type="file" name="final_report_pdf" id="final_report_pdf" accept=".pdf">
              </div>
              <button type="submit" class="btn btn-primary">Upload</button>
            </form>
            
            
            
            
            
            <script>
                document.addEventListener("DOMContentLoaded", function () {
                    let oldValues = @json(old());
            
                    document.querySelectorAll("input[type='text'], input[type='number'], input[type='date']").forEach(input => {
                        let inputName = input.getAttribute("name");
                        if (inputName && oldValues[inputName] !== undefined) {
                            input.value = oldValues[inputName];
                        }
                    });
            
                    document.querySelectorAll("select").forEach(select => {
                        let selectName = select.getAttribute("name");
                        if (selectName && oldValues[selectName] !== undefined) {
                            select.value = oldValues[selectName];
                        }
                    });

                    // Initialize Select2 with search
                    if (typeof $.fn.select2 !== 'undefined') {
                        $('.select2-search').each(function() {
                            const placeholder = $(this).data('placeholder') || 'Search or select...';
                            $(this).select2({
                                theme: 'bootstrap4',
                                width: '100%',
                                placeholder: placeholder,
                                allowClear: !$(this).prop('required')
                            });
                        });
                    }
                });
                
                const unitSelect = document.getElementById("unit");
                if (unitSelect) {
                    unitSelect.addEventListener("change", function() {
                        let unit = this.value;
                        let inputField = document.getElementById("loan_amount_requested");
                        if (unit && inputField) {
                            inputField.value = inputField.value.replace(/ Lakh| Cr/g, '').trim() + " " + unit; 
                        }
                    });
                }


                const prefixSelect = document.getElementById('prefixSelect');
                const addressInput = document.getElementById('address_line_1');
                if (prefixSelect && addressInput) {
                    prefixSelect.addEventListener('change', function () {
                        const prefix = this.value;
                        const currentValue = addressInput.value;

                        const cleanedValue = currentValue.replace(/^(Holding No|Premises No|Khatian No):\s*/i, '');
                        addressInput.value = prefix ? `${prefix}: ${cleanedValue}` : cleanedValue;
                    });
                }

                // Dynamic Project Type & Rate details
                @php
                    $projectDataMap = isset($projectNames) ? $projectNames->mapWithKeys(function ($pn) {
                        return [$pn->name => [
                            'type' => $pn->project_type ?? 'Normal',
                            'rate' => !is_null($pn->project_rate) ? (float)$pn->project_rate : null,
                            'bank_name' => $pn->bank_name,
                            'bank_branch' => $pn->bank_branch,
                        ]];
                    }) : [];
                @endphp
                const projectData = @json($projectDataMap);

                function updateProjectDetails() {
                    const projectInput = document.getElementById('project_name');
                    const infoBox = document.getElementById('project_info_box');
                    const typeBadge = document.getElementById('project_type_badge');
                    const rateBadge = document.getElementById('project_rate_badge');

                    if (!projectInput || !infoBox) return;

                    const val = projectInput.value.trim();
                    if (val && projectData[val]) {
                        const item = projectData[val];
                        infoBox.style.display = 'block';

                        if (item.type === 'Approved') {
                            typeBadge.className = 'badge badge-success px-2 py-1 font-weight-bold';
                            typeBadge.innerHTML = '<i class="fas fa-check-circle mr-1"></i>Approved';
                        } else if (item.type === 'Screen') {
                            typeBadge.className = 'badge badge-warning px-2 py-1 font-weight-bold text-dark';
                            typeBadge.innerHTML = '<i class="fas fa-desktop mr-1"></i>Screen';
                        } else {
                            typeBadge.className = 'badge badge-secondary px-2 py-1 font-weight-bold';
                            typeBadge.textContent = item.type || 'Normal';
                        }

                        if (item.rate !== null && item.rate !== undefined) {
                            const formattedRate = '₹ ' + Number(item.rate).toLocaleString('en-IN', { minimumFractionDigits: 2, maximumFractionDigits: 2 });
                            rateBadge.className = 'font-weight-bold text-success';
                            rateBadge.textContent = formattedRate;
                        } else {
                            rateBadge.className = 'text-muted font-italic font-weight-normal';
                            rateBadge.textContent = 'Not specified';
                        }

                        // Auto-fill linked bank and branch if empty
                        const bankInput = document.getElementById('bank_name');
                        const branchSelect = document.getElementById('bank_branch');
                        if (item.bank_name && bankInput && !bankInput.value) {
                            $(bankInput).val(item.bank_name).trigger('change');
                        }
                        if (item.bank_branch && branchSelect && !branchSelect.value) {
                            $(branchSelect).val(item.bank_branch).trigger('change');
                        }
                    } else {
                        infoBox.style.display = 'none';
                    }
                }

                const projectInputEl = document.getElementById('project_name');
                if (projectInputEl) {
                    $(projectInputEl).on('change select2:select select2:clear', updateProjectDetails);
                    projectInputEl.addEventListener('input', updateProjectDetails);
                    projectInputEl.addEventListener('change', updateProjectDetails);
                    updateProjectDetails();
                }

                const valuerSelectEl = document.getElementById('valuer');
                const customIdInputEl = document.getElementById('custom_id');
                const customIdHelpEl = document.getElementById('custom_id_help');
                if (valuerSelectEl && customIdInputEl) {
                    const originalValuer = customIdInputEl.dataset.originalValuer || '';
                    const originalCustomId = customIdInputEl.dataset.originalCustomId || '';

                    async function updateCustomIdPreview() {
                        const selectedValuer = valuerSelectEl.value || '';

                        if (!selectedValuer) {
                            customIdInputEl.value = originalCustomId;
                            if (customIdHelpEl) {
                                customIdHelpEl.textContent = originalCustomId
                                    ? 'Keeping existing Custom ID (select a Valuer to assign a new one).'
                                    : 'Select a Valuer to auto-generate a Custom ID on save.';
                            }
                            return;
                        }

                        if (selectedValuer === originalValuer && originalCustomId) {
                            customIdInputEl.value = originalCustomId;
                            if (customIdHelpEl) {
                                customIdHelpEl.textContent = 'Auto-generated sequence number (updates automatically if Valuer changes).';
                            }
                            return;
                        }

                        if (customIdHelpEl) {
                            customIdHelpEl.textContent = 'Checking next available Custom ID...';
                        }

                        try {
                            const url = `{{ route('works.nextCustomId') }}?valuer=${encodeURIComponent(selectedValuer)}`;
                            const res = await fetch(url, { headers: { 'Accept': 'application/json' } });
                            if (!res.ok) throw new Error('Failed to fetch next Custom ID');
                            const data = await res.json();
                            if (valuerSelectEl.value !== selectedValuer) return;

                            customIdInputEl.value = data.custom_id || originalCustomId;
                            if (customIdHelpEl) {
                                customIdHelpEl.textContent = data.custom_id
                                    ? `Next available Custom ID for Valuer ${selectedValuer.toUpperCase()} (will be assigned on save).`
                                    : 'Auto-generated sequence number.';
                            }
                        } catch (err) {
                            if (valuerSelectEl.value === selectedValuer && customIdHelpEl) {
                                customIdHelpEl.textContent = 'New Custom ID for selected Valuer will be assigned on save.';
                            }
                        }
                    }

                    valuerSelectEl.addEventListener('change', updateCustomIdPreview);
                }
            </script>
            @endsection