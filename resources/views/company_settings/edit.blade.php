@extends('layouts.app')

@section('header', 'Company Settings')
@section('subheader', 'Manage supplier profile, GSTIN/PAN, bank details, QR/UPI, logo, and invoice defaults.')

@section('content')
<div class="mx-auto max-w-5xl space-y-4">
    @if(session('success'))
        <div class="alert alert-success alert-dismissible fade show shadow-sm" role="alert">
            <i class="fas fa-check-circle mr-2"></i><strong>Success:</strong> {{ session('success') }}
            <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
        </div>
    @endif

    @if($errors->any())
        <div class="alert alert-danger alert-dismissible fade show shadow-sm" role="alert">
            <i class="fas fa-exclamation-circle mr-2"></i>
            <ul class="mb-0 pl-4">
                @foreach($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
            <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
        </div>
    @endif

    <form method="POST" action="{{ route('company-settings.update') }}" enctype="multipart/form-data" class="space-y-4">
        @csrf
        @method('PUT')

        <!-- Supplier / Company Profile -->
        <div class="card shadow-sm">
            <div class="card-header bg-light">
                <h5 class="mb-0 font-weight-bold text-slate-900">
                    <i class="fas fa-building text-primary mr-2"></i> Company & Tax Profile
                </h5>
            </div>
            <div class="card-body">
                <div class="row g-3">
                    <div class="col-md-6">
                        <label class="form-label font-weight-bold small">Company / Legal Name <span class="text-danger">*</span></label>
                        <input type="text" name="company_name" class="form-control" required
                               value="{{ old('company_name', $setting->company_name) }}" placeholder="e.g. KOUSHIK KUMAR DAS">
                    </div>
                    <div class="col-md-3">
                        <label class="form-label font-weight-bold small">GSTIN / UIN</label>
                        <input type="text" name="gstin" class="form-control text-uppercase"
                               value="{{ old('gstin', $setting->gstin) }}" placeholder="e.g. 19AHAPD5062G1ZN">
                    </div>
                    <div class="col-md-3">
                        <label class="form-label font-weight-bold small">Company's PAN</label>
                        <input type="text" name="pan" class="form-control text-uppercase"
                               value="{{ old('pan', $setting->pan) }}" placeholder="e.g. AHAPD5062G">
                    </div>

                    <div class="col-md-6">
                        <label class="form-label font-weight-bold small">Address (multi-line supported)</label>
                        <textarea name="address_line" rows="3" class="form-control"
                                  placeholder="20/1, CHETLA HAT ROAD&#10;ALIPORE, KOLKATA">{{ old('address_line', $setting->address_line) }}</textarea>
                    </div>
                    <div class="col-md-6">
                        <div class="row g-3">
                            <div class="col-md-8">
                                <label class="form-label font-weight-bold small">State Name</label>
                                <input type="text" name="state_name" class="form-control"
                                       value="{{ old('state_name', $setting->state_name) }}" placeholder="e.g. West Bengal">
                            </div>
                            <div class="col-md-4">
                                <label class="form-label font-weight-bold small">State Code</label>
                                <input type="text" name="state_code" class="form-control"
                                       value="{{ old('state_code', $setting->state_code) }}" placeholder="e.g. 19">
                            </div>
                            <div class="col-12">
                                <label class="form-label font-weight-bold small">Contact Numbers</label>
                                <input type="text" name="contact_numbers" class="form-control"
                                       value="{{ old('contact_numbers', $setting->contact_numbers) }}" placeholder="e.g. 9433240397, 9830776121, 9007985152">
                            </div>
                        </div>
                    </div>

                    <div class="col-12">
                        <label class="form-label font-weight-bold small">E-Mail(s)</label>
                        <input type="text" name="emails" class="form-control"
                               value="{{ old('emails', $setting->emails) }}" placeholder="e.g. kkdareport@gmail.com / valuerkoushik@yahoo.co.in">
                    </div>
                </div>
            </div>
        </div>

        <!-- Bank & Payment QR Details -->
        <div class="card shadow-sm">
            <div class="card-header bg-light">
                <h5 class="mb-0 font-weight-bold text-slate-900">
                    <i class="fas fa-university text-primary mr-2"></i> Bank & Payment QR Details
                </h5>
            </div>
            <div class="card-body">
                <div class="row g-3">
                    <div class="col-md-6">
                        <label class="form-label font-weight-bold small">A/c Holder's Name</label>
                        <input type="text" name="bank_account_holder" class="form-control"
                               value="{{ old('bank_account_holder', $setting->bank_account_holder) }}" placeholder="e.g. KOUSHIK KUMAR DAS">
                    </div>
                    <div class="col-md-6">
                        <label class="form-label font-weight-bold small">Bank Name</label>
                        <input type="text" name="bank_name" class="form-control"
                               value="{{ old('bank_name', $setting->bank_name) }}" placeholder="e.g. SBI 38901755651">
                    </div>
                    <div class="col-md-4">
                        <label class="form-label font-weight-bold small">A/c No.</label>
                        <input type="text" name="bank_account_number" class="form-control"
                               value="{{ old('bank_account_number', $setting->bank_account_number) }}" placeholder="e.g. 38901755651">
                    </div>
                    <div class="col-md-4">
                        <label class="form-label font-weight-bold small">Branch & IFS Code</label>
                        <input type="text" name="bank_branch_ifsc" class="form-control"
                               value="{{ old('bank_branch_ifsc', $setting->bank_branch_ifsc) }}" placeholder="e.g. CHETLA BRANCH & SBIN0003691">
                    </div>
                    <div class="col-md-4">
                        <label class="form-label font-weight-bold small">SWIFT Code / Vendor ID</label>
                        <input type="text" name="swift_or_vendor_id" class="form-control"
                               value="{{ old('swift_or_vendor_id', $setting->swift_or_vendor_id) }}" placeholder="e.g. VENDOR ID-KOUS7211582">
                    </div>

                    <div class="col-md-6">
                        <label class="form-label font-weight-bold small">UPI ID (for dynamic "Scan to pay" QR)</label>
                        <input type="text" name="upi_id" class="form-control"
                               value="{{ old('upi_id', $setting->upi_id) }}" placeholder="e.g. koushik@sbi">
                        <small class="text-muted">When set (and no static QR overrides it), each invoice generates a UPI QR with the exact invoice total.</small>
                    </div>
                    <div class="col-md-6">
                        <label class="form-label font-weight-bold small">UPI Payee Name</label>
                        <input type="text" name="upi_payee_name" class="form-control"
                               value="{{ old('upi_payee_name', $setting->upi_payee_name) }}" placeholder="e.g. KOUSHIK KUMAR DAS">
                    </div>
                </div>
            </div>
        </div>

        <!-- Invoice Numbering & Defaults -->
        <div class="card shadow-sm">
            <div class="card-header bg-light">
                <h5 class="mb-0 font-weight-bold text-slate-900">
                    <i class="fas fa-file-invoice text-primary mr-2"></i> Invoice Defaults
                </h5>
            </div>
            <div class="card-body">
                <div class="row g-3">
                    <div class="col-md-3">
                        <label class="form-label font-weight-bold small">Invoice Prefix <span class="text-danger">*</span></label>
                        <input type="text" name="invoice_prefix" class="form-control" required
                               value="{{ old('invoice_prefix', $setting->invoice_prefix) }}" placeholder="KKDA">
                    </div>
                    <div class="col-md-2">
                        <label class="form-label font-weight-bold small">Number Padding <span class="text-danger">*</span></label>
                        <input type="number" name="invoice_padding" min="1" max="8" class="form-control" required
                               value="{{ old('invoice_padding', $setting->invoice_padding) }}">
                    </div>
                    <div class="col-md-3">
                        <label class="form-label font-weight-bold small">Default HSN/SAC Code</label>
                        <input type="text" name="default_sac_code" class="form-control"
                               value="{{ old('default_sac_code', $setting->default_sac_code) }}" placeholder="998331">
                    </div>
                    <div class="col-md-2">
                        <label class="form-label font-weight-bold small">Default GST % <span class="text-danger">*</span></label>
                        <input type="number" step="0.01" min="0" max="100" name="default_gst_rate" class="form-control" required
                               value="{{ old('default_gst_rate', $setting->default_gst_rate) }}">
                    </div>
                    <div class="col-md-2">
                        <label class="form-label font-weight-bold small">Particulars Prefix <span class="text-danger">*</span></label>
                        <input type="text" name="default_particulars_prefix" class="form-control" required
                               value="{{ old('default_particulars_prefix', $setting->default_particulars_prefix) }}" placeholder="VALUATION FEES">
                    </div>

                    <div class="col-md-6">
                        <label class="form-label font-weight-bold small">Jurisdiction Text</label>
                        <input type="text" name="jurisdiction_text" class="form-control"
                               value="{{ old('jurisdiction_text', $setting->jurisdiction_text) }}" placeholder="SUBJECT TO KOLKATA JURISDICTION">
                    </div>
                    <div class="col-md-6">
                        <label class="form-label font-weight-bold small">Footer Note</label>
                        <input type="text" name="footer_note" class="form-control"
                               value="{{ old('footer_note', $setting->footer_note) }}" placeholder="This is a Computer Generated Invoice">
                    </div>
                </div>
            </div>
        </div>

        <!-- Branding & Images -->
        <div class="card shadow-sm">
            <div class="card-header bg-light">
                <h5 class="mb-0 font-weight-bold text-slate-900">
                    <i class="fas fa-images text-primary mr-2"></i> Logo, Authorised Signatory Stamp & Static QR
                </h5>
            </div>
            <div class="card-body">
                <div class="row g-4">
                    <div class="col-md-4">
                        <label class="form-label font-weight-bold small">Company Logo</label>
                        @if($setting->logo_path)
                            <div class="mb-2 p-2 border rounded bg-white text-center">
                                <img src="{{ asset('storage/' . $setting->logo_path) }}" alt="Company Logo" style="max-height: 70px;" class="mx-auto">
                                <div class="form-check mt-2 text-left">
                                    <input class="form-check-input" type="checkbox" name="remove_logo" value="1" id="removeLogo">
                                    <label class="form-check-label small text-danger" for="removeLogo">Remove current logo</label>
                                </div>
                            </div>
                        @endif
                        <input type="file" name="logo" class="form-control form-control-sm" accept="image/png,image/jpeg,image/webp">
                    </div>

                    <div class="col-md-4">
                        <label class="form-label font-weight-bold small">Signature / Stamp Image</label>
                        @if($setting->signature_path)
                            <div class="mb-2 p-2 border rounded bg-white text-center">
                                <img src="{{ asset('storage/' . $setting->signature_path) }}" alt="Signature Stamp" style="max-height: 70px;" class="mx-auto">
                                <div class="form-check mt-2 text-left">
                                    <input class="form-check-input" type="checkbox" name="remove_signature" value="1" id="removeSignature">
                                    <label class="form-check-label small text-danger" for="removeSignature">Remove current signature</label>
                                </div>
                            </div>
                        @endif
                        <input type="file" name="signature" class="form-control form-control-sm" accept="image/png,image/jpeg,image/webp">
                    </div>

                    <div class="col-md-4">
                        <label class="form-label font-weight-bold small">Static Payment QR Image (optional)</label>
                        @if($setting->qr_image_path)
                            <div class="mb-2 p-2 border rounded bg-white text-center">
                                <img src="{{ asset('storage/' . $setting->qr_image_path) }}" alt="Payment QR" style="max-height: 70px;" class="mx-auto">
                                <div class="form-check mt-2 text-left">
                                    <input class="form-check-input" type="checkbox" name="remove_qr_image" value="1" id="removeQr">
                                    <label class="form-check-label small text-danger" for="removeQr">Remove static QR</label>
                                </div>
                            </div>
                        @endif
                        <input type="file" name="qr_image" class="form-control form-control-sm" accept="image/png,image/jpeg,image/webp">
                        <small class="text-muted d-block mt-1">If uploaded, overrides dynamic UPI QR.</small>
                    </div>
                </div>
            </div>
        </div>

        <div class="d-flex justify-content-end gap-2">
            <a href="{{ route('account.index') }}" class="btn btn-outline-secondary">Back to Account</a>
            <button type="submit" class="btn btn-primary px-4">
                <i class="fas fa-save mr-1"></i> Save Company Settings
            </button>
        </div>
    </form>
</div>
@endsection
