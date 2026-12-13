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

<!-- Valuer Identity & Assigned PDF Format -->
<div class="card shadow-sm">
    <div class="card-header bg-light">
        <h5 class="mb-0 font-weight-bold text-slate-900">
            <i class="fas fa-stamp text-primary mr-2"></i> Valuer Identity &amp; Invoice Format
        </h5>
    </div>
    <div class="card-body">
        <div class="row g-3">
            <div class="col-md-2">
                <label class="form-label font-weight-bold small">Valuer Code <span class="text-danger">*</span></label>
                <input type="text" name="code" class="form-control text-lowercase" required
                       value="{{ old('code', $valuer->code) }}" placeholder="e.g. a, b, c, e">
                <small class="text-muted">Lowercase letters/numbers.</small>
            </div>
            <div class="col-md-4">
                <label class="form-label font-weight-bold small">Display Name (in dropdowns) <span class="text-danger">*</span></label>
                <input type="text" name="name" class="form-control" required
                       value="{{ old('name', $valuer->name) }}" placeholder="e.g. Valuer A (KKDA)">
            </div>
            <div class="col-md-4">
                <label class="form-label font-weight-bold small">Assigned PDF Format <span class="text-danger">*</span></label>
                <div class="d-flex gap-2">
                    <select name="invoice_format" id="valuerInvoiceFormat" class="form-select" required>
                        @foreach(\App\Models\Valuer::FORMATS as $fmtKey => $fmtLabel)
                            <option value="{{ $fmtKey }}" {{ old('invoice_format', $valuer->invoice_format) === $fmtKey ? 'selected' : '' }}>
                                {{ $fmtLabel }}
                            </option>
                        @endforeach
                    </select>
                    <button type="button" id="btnToggleFormatPreview" class="btn btn-outline-primary btn-sm text-nowrap" title="Toggle live PDF preview">
                        <i class="fas fa-eye mr-1"></i> Preview
                    </button>
                </div>
            </div>
            <div class="col-md-2 d-flex align-items-end pb-2">
                <div class="form-check">
                    <input class="form-check-input" type="checkbox" name="is_active" value="1" id="valuerActive"
                           {{ old('is_active', $valuer->is_active ?? true) ? 'checked' : '' }}>
                    <label class="form-check-label font-weight-bold small" for="valuerActive">Active Valuer</label>
                </div>
            </div>
        </div>

        <!-- Live PDF Format Preview -->
        <div id="formatPreviewPanel" class="mt-3 rounded border bg-slate-50 p-3">
            <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-2">
                <div class="small font-weight-bold text-slate-800">
                    <i class="fas fa-file-pdf text-danger mr-1"></i>
                    Live Format Preview: <span id="formatPreviewTitle" class="text-primary"></span>
                </div>
                <div class="d-flex gap-2">
                    <button type="button" id="btnRefreshFormatPreview" class="btn btn-xs btn-outline-secondary">
                        <i class="fas fa-sync-alt mr-1"></i> Refresh Preview
                    </button>
                    <a href="#" id="btnOpenFormatPreviewTab" target="_blank" class="btn btn-xs btn-outline-primary">
                        <i class="fas fa-external-link-alt mr-1"></i> Open in New Tab
                    </a>
                </div>
            </div>
            <iframe id="formatPreviewFrame" src="about:blank" style="width: 100%; height: 500px; border: 1px solid #cbd5e1; background: #fff; border-radius: 6px;"></iframe>
        </div>
    </div>
</div>

<!-- Supplier / Legal Profile -->
<div class="card shadow-sm">
    <div class="card-header bg-light">
        <h5 class="mb-0 font-weight-bold text-slate-900">
            <i class="fas fa-building text-primary mr-2"></i> Legal &amp; Tax Profile
        </h5>
    </div>
    <div class="card-body">
        <div class="row g-3">
            <div class="col-md-6">
                <label class="form-label font-weight-bold small">Legal / Firm Name on Invoice <span class="text-danger">*</span></label>
                <input type="text" name="company_name" class="form-control" required
                       value="{{ old('company_name', $valuer->company_name) }}" placeholder="e.g. KOUSHIK KUMAR DAS">
            </div>
            <div class="col-md-3">
                <label class="form-label font-weight-bold small">GSTIN / UIN</label>
                <input type="text" name="gstin" class="form-control text-uppercase"
                       value="{{ old('gstin', $valuer->gstin) }}" placeholder="Leave blank for Non-GST">
            </div>
            <div class="col-md-3">
                <label class="form-label font-weight-bold small">PAN</label>
                <input type="text" name="pan" class="form-control text-uppercase"
                       value="{{ old('pan', $valuer->pan) }}" placeholder="e.g. AHAPD5062G">
            </div>

            <div class="col-md-6">
                <label class="form-label font-weight-bold small">Address (street / city only)</label>
                <textarea name="address_line" rows="3" class="form-control"
                          placeholder="20/1, CHETLA HAT ROAD&#10;ALIPORE, KOLKATA">{{ old('address_line', $valuer->address_line) }}</textarea>
            </div>
            <div class="col-md-6">
                <div class="row g-3">
                    <div class="col-md-8">
                        <label class="form-label font-weight-bold small">State Name</label>
                        <input type="text" name="state_name" class="form-control"
                               value="{{ old('state_name', $valuer->state_name) }}" placeholder="e.g. West Bengal">
                    </div>
                    <div class="col-md-4">
                        <label class="form-label font-weight-bold small">State Code</label>
                        <input type="text" name="state_code" class="form-control"
                               value="{{ old('state_code', $valuer->state_code) }}" placeholder="e.g. 19">
                    </div>
                    <div class="col-12">
                        <label class="form-label font-weight-bold small">Contact / Mobile No.</label>
                        <input type="text" name="contact_numbers" class="form-control"
                               value="{{ old('contact_numbers', $valuer->contact_numbers) }}" placeholder="e.g. 9433240397, 9830776121">
                    </div>
                </div>
            </div>

            <div class="col-12">
                <label class="form-label font-weight-bold small">E-Mail(s)</label>
                <input type="text" name="emails" class="form-control"
                       value="{{ old('emails', $valuer->emails) }}" placeholder="e.g. kkdareport@gmail.com">
            </div>
        </div>
    </div>
</div>

<!-- Bank & Payment QR Details -->
<div class="card shadow-sm">
    <div class="card-header bg-light">
        <h5 class="mb-0 font-weight-bold text-slate-900">
            <i class="fas fa-university text-primary mr-2"></i> Bank &amp; Payment QR Details
        </h5>
    </div>
    <div class="card-body">
        <div class="row g-3">
            <div class="col-md-6">
                <label class="form-label font-weight-bold small">A/c Holder's Name</label>
                <input type="text" name="bank_account_holder" class="form-control"
                       value="{{ old('bank_account_holder', $valuer->bank_account_holder) }}">
            </div>
            <div class="col-md-6">
                <label class="form-label font-weight-bold small">Bank Name</label>
                <input type="text" name="bank_name" class="form-control"
                       value="{{ old('bank_name', $valuer->bank_name) }}" placeholder="e.g. STATE BANK OF INDIA">
            </div>
            <div class="col-md-4">
                <label class="form-label font-weight-bold small">A/c No.</label>
                <input type="text" name="bank_account_number" class="form-control"
                       value="{{ old('bank_account_number', $valuer->bank_account_number) }}">
            </div>
            <div class="col-md-4">
                <label class="form-label font-weight-bold small">Branch &amp; IFS Code</label>
                <input type="text" name="bank_branch_ifsc" class="form-control"
                       value="{{ old('bank_branch_ifsc', $valuer->bank_branch_ifsc) }}" placeholder="e.g. CHETLA BRANCH | SBIN0003691">
                <small class="text-muted">Use `|` to separate Branch and IFSC when shown in separate rows.</small>
            </div>
            <div class="col-md-4">
                <label class="form-label font-weight-bold small">SWIFT Code / Vendor ID</label>
                <input type="text" name="swift_or_vendor_id" class="form-control"
                       value="{{ old('swift_or_vendor_id', $valuer->swift_or_vendor_id) }}">
            </div>

            <div class="col-md-6">
                <label class="form-label font-weight-bold small">UPI ID (for dynamic QR on KKDA Tally format)</label>
                <input type="text" name="upi_id" class="form-control"
                       value="{{ old('upi_id', $valuer->upi_id) }}">
            </div>
            <div class="col-md-6">
                <label class="form-label font-weight-bold small">UPI Payee Name</label>
                <input type="text" name="upi_payee_name" class="form-control"
                       value="{{ old('upi_payee_name', $valuer->upi_payee_name) }}">
            </div>
        </div>
    </div>
</div>

<!-- Invoice Numbering, Defaults & Terms -->
<div class="card shadow-sm">
    <div class="card-header bg-light">
        <h5 class="mb-0 font-weight-bold text-slate-900">
            <i class="fas fa-file-invoice text-primary mr-2"></i> Invoice Numbering, Defaults &amp; Terms
        </h5>
    </div>
    <div class="card-body">
        <div class="row g-3">
            <div class="col-md-3">
                <label class="form-label font-weight-bold small">Invoice Prefix <span class="text-danger">*</span></label>
                <input type="text" name="invoice_prefix" class="form-control" required
                       value="{{ old('invoice_prefix', $valuer->invoice_prefix) }}" placeholder="KKDA / ND / AKG">
            </div>
            <div class="col-md-4">
                <label class="form-label font-weight-bold small">Numbering Pattern <span class="text-danger">*</span></label>
                <select name="invoice_number_format" class="form-select" required>
                    @foreach(\App\Models\Valuer::NUMBER_FORMATS as $nfKey => $nfLabel)
                        <option value="{{ $nfKey }}" {{ old('invoice_number_format', $valuer->invoice_number_format) === $nfKey ? 'selected' : '' }}>
                            {{ $nfLabel }}
                        </option>
                    @endforeach
                </select>
            </div>
            <div class="col-md-2">
                <label class="form-label font-weight-bold small">Padding <span class="text-danger">*</span></label>
                <input type="number" name="invoice_padding" min="1" max="8" class="form-control" required
                       value="{{ old('invoice_padding', $valuer->invoice_padding) }}">
            </div>
            <div class="col-md-3">
                <label class="form-label font-weight-bold small">Default HSN/SAC</label>
                <input type="text" name="default_sac_code" class="form-control"
                       value="{{ old('default_sac_code', $valuer->default_sac_code) }}">
            </div>

            <div class="col-md-3">
                <label class="form-label font-weight-bold small">Default GST % <span class="text-danger">*</span></label>
                <input type="number" step="0.01" min="0" max="100" name="default_gst_rate" id="valuerDefaultGst" class="form-control" required
                       value="{{ old('default_gst_rate', $valuer->default_gst_rate) }}">
            </div>
            <div class="col-md-3">
                <label class="form-label font-weight-bold small">Default Fee (₹) <span class="text-danger">*</span></label>
                <input type="number" step="0.01" min="0" name="default_taxable_amount" class="form-control" required
                       value="{{ old('default_taxable_amount', $valuer->default_taxable_amount) }}">
            </div>
            <div class="col-md-6">
                <label class="form-label font-weight-bold small">Default Particulars Prefix <span class="text-danger">*</span></label>
                <input type="text" name="default_particulars_prefix" class="form-control" required
                       value="{{ old('default_particulars_prefix', $valuer->default_particulars_prefix) }}">
            </div>

            <div class="col-md-6">
                <label class="form-label font-weight-bold small">Jurisdiction Text</label>
                <input type="text" name="jurisdiction_text" class="form-control"
                       value="{{ old('jurisdiction_text', $valuer->jurisdiction_text) }}">
            </div>
            <div class="col-md-6">
                <label class="form-label font-weight-bold small">Footer Note</label>
                <input type="text" name="footer_note" class="form-control"
                       value="{{ old('footer_note', $valuer->footer_note) }}">
            </div>
            <div class="col-12">
                <label class="form-label font-weight-bold small">Terms &amp; Conditions (one per line — used in Non-GST &amp; GST Table formats)</label>
                <textarea name="terms_and_conditions" rows="3" class="form-control"
                          placeholder="Subject to our home Jurisdiction.&#10;Our Responsibility Ceases as soon as goods leaves our Premises...">{{ old('terms_and_conditions', $valuer->terms_and_conditions) }}</textarea>
            </div>
        </div>
    </div>
</div>

<!-- Logo, Signature & QR -->
<div class="card shadow-sm">
    <div class="card-header bg-light">
        <h5 class="mb-0 font-weight-bold text-slate-900">
            <i class="fas fa-images text-primary mr-2"></i> Logo, Authorised Signatory Stamp &amp; Static QR
        </h5>
    </div>
    <div class="card-body">
        <div class="row g-4">
            <div class="col-md-4">
                <label class="form-label font-weight-bold small">Logo Image</label>
                @if($valuer->logo_path)
                    <div class="mb-2 p-2 border rounded bg-white text-center">
                        <img src="{{ asset('storage/' . $valuer->logo_path) }}" alt="Logo" style="max-height: 70px;" class="mx-auto">
                        <div class="form-check mt-2 text-left">
                            <input class="form-check-input" type="checkbox" name="remove_logo" value="1" id="removeLogo">
                            <label class="form-check-label small text-danger" for="removeLogo">Remove current logo</label>
                        </div>
                    </div>
                @endif
                <input type="file" name="logo" class="form-control form-control-sm" accept="image/png,image/jpeg,image/webp">
            </div>

            <div class="col-md-4">
                <label class="form-label font-weight-bold small">Signature / Credentials Stamp Image</label>
                @if($valuer->signature_path)
                    <div class="mb-2 p-2 border rounded bg-white text-center">
                        <img src="{{ asset('storage/' . $valuer->signature_path) }}" alt="Signature" style="max-height: 70px;" class="mx-auto">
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
                @if($valuer->qr_image_path)
                    <div class="mb-2 p-2 border rounded bg-white text-center">
                        <img src="{{ asset('storage/' . $valuer->qr_image_path) }}" alt="QR" style="max-height: 70px;" class="mx-auto">
                        <div class="form-check mt-2 text-left">
                            <input class="form-check-input" type="checkbox" name="remove_qr_image" value="1" id="removeQr">
                            <label class="form-check-label small text-danger" for="removeQr">Remove static QR</label>
                        </div>
                    </div>
                @endif
                <input type="file" name="qr_image" class="form-control form-control-sm" accept="image/png,image/jpeg,image/webp">
            </div>
        </div>
    </div>
</div>

<script>
document.addEventListener('DOMContentLoaded', function () {
    const formatSelect = document.getElementById('valuerInvoiceFormat');
    const previewPanel = document.getElementById('formatPreviewPanel');
    const previewFrame = document.getElementById('formatPreviewFrame');
    const previewTitle = document.getElementById('formatPreviewTitle');
    const toggleBtn = document.getElementById('btnToggleFormatPreview');
    const refreshBtn = document.getElementById('btnRefreshFormatPreview');
    const openTabLink = document.getElementById('btnOpenFormatPreviewTab');
    const defaultGstInput = document.getElementById('valuerDefaultGst');
    const baseUrl = @json(route('valuers.format-preview'));
    const valuerId = @json($valuer->id);

    const previewFields = [
        'company_name', 'address_line', 'gstin', 'pan', 'state_name', 'state_code',
        'contact_numbers', 'emails', 'bank_account_holder', 'bank_name',
        'bank_account_number', 'bank_branch_ifsc', 'swift_or_vendor_id', 'upi_id',
        'upi_payee_name', 'invoice_prefix', 'default_sac_code', 'default_gst_rate',
        'default_taxable_amount', 'default_particulars_prefix', 'jurisdiction_text',
        'footer_note', 'terms_and_conditions'
    ];

    function buildPreviewUrl() {
        const params = new URLSearchParams();
        params.set('format', formatSelect.value);
        if (valuerId) params.set('valuer_id', valuerId);

        const form = formatSelect.closest('form');
        if (form) {
            previewFields.forEach(function (name) {
                const el = form.querySelector('[name="' + name + '"]');
                if (el && el.value !== '') {
                    params.set(name, el.value);
                }
            });
        }
        return baseUrl + '?' + params.toString();
    }

    function loadPreview() {
        const selectedOption = formatSelect.options[formatSelect.selectedIndex];
        previewTitle.textContent = selectedOption ? selectedOption.text : formatSelect.value;
        const url = buildPreviewUrl();
        previewFrame.src = url;
        openTabLink.href = url;
    }

    formatSelect.addEventListener('change', function () {
        if (defaultGstInput) {
            if (this.value === 'nabendu_non_gst') {
                defaultGstInput.value = '0';
            } else if (parseFloat(defaultGstInput.value || '0') === 0) {
                defaultGstInput.value = '18';
            }
        }
        if (!previewPanel.classList.contains('d-none')) {
            loadPreview();
        }
    });

    toggleBtn.addEventListener('click', function () {
        const willShow = previewPanel.classList.contains('d-none');
        previewPanel.classList.toggle('d-none', !willShow);
        if (willShow) {
            loadPreview();
        }
    });

    refreshBtn.addEventListener('click', loadPreview);

    // Load initial preview immediately so admin sees the assigned format right away
    loadPreview();
});
</script>
