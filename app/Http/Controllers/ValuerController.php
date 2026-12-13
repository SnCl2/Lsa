<?php

namespace App\Http\Controllers;

use App\Models\Invoice;
use App\Models\InvoiceItem;
use App\Models\Valuer;
use App\Models\Work;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;

class ValuerController extends Controller
{
    public function index()
    {
        $valuers = Valuer::orderBy('code')->get();
        $workCounts = Work::selectRaw('valuer, count(*) as total')
            ->whereNotNull('valuer')
            ->groupBy('valuer')
            ->pluck('total', 'valuer');

        return view('valuers.index', compact('valuers', 'workCounts'));
    }

    public function create()
    {
        $valuer = new Valuer([
            'invoice_format' => Valuer::FORMAT_KKDA_TALLY,
            'invoice_number_format' => Valuer::NUMBER_FORMAT_FY,
            'is_active' => true,
            'state_name' => 'West Bengal',
            'state_code' => '19',
            'invoice_padding' => 4,
            'default_sac_code' => '998331',
            'default_gst_rate' => 18.00,
            'default_taxable_amount' => 3000.00,
            'default_particulars_prefix' => 'VALUATION FEES',
            'jurisdiction_text' => 'SUBJECT TO KOLKATA JURISDICTION',
            'footer_note' => 'This is a Computer Generated Invoice',
        ]);

        return view('valuers.create', compact('valuer'));
    }

    public function store(Request $request)
    {
        $validated = $this->validateValuer($request);
        $valuer = new Valuer();
        $this->saveValuer($valuer, $request, $validated);

        return redirect()->route('valuers.index')->with('success', "Valuer '{$valuer->name}' created successfully.");
    }

    public function edit(Valuer $valuer)
    {
        return view('valuers.edit', compact('valuer'));
    }

    public function update(Request $request, Valuer $valuer)
    {
        $validated = $this->validateValuer($request, $valuer);
        $oldCode = $valuer->code;
        $this->saveValuer($valuer, $request, $validated);

        // Keep existing works linked if code was renamed
        if ($oldCode !== $valuer->code) {
            Work::where('valuer', $oldCode)->update(['valuer' => $valuer->code]);
        }

        return redirect()->route('valuers.edit', $valuer)->with('success', "Valuer '{$valuer->name}' settings updated.");
    }

    public function destroy(Valuer $valuer)
    {
        $worksCount = Work::where('valuer', $valuer->code)->count();
        if ($worksCount > 0 || $valuer->invoices()->exists()) {
            return redirect()->route('valuers.index')
                ->with('error', "Cannot delete valuer '{$valuer->name}' because it is linked to existing works or invoices. You can mark it inactive instead.");
        }

        foreach (['logo_path', 'signature_path', 'qr_image_path'] as $col) {
            if ($valuer->$col) {
                Storage::disk('public')->delete($valuer->$col);
            }
        }
        $valuer->delete();

        return redirect()->route('valuers.index')->with('success', 'Valuer deleted.');
    }

    public function previewFormat(Request $request)
    {
        $format = (string) $request->query('format', Valuer::FORMAT_KKDA_TALLY);
        if (!array_key_exists($format, Valuer::FORMATS)) {
            $format = Valuer::FORMAT_KKDA_TALLY;
        }

        $valuer = $request->filled('valuer_id')
            ? Valuer::find($request->query('valuer_id'))
            : null;

        $defaults = $valuer ? $valuer->toArray() : [
            'company_name' => 'KOUSHIK KUMAR DAS',
            'address_line' => "20/1, CHETLA HAT ROAD\nALIPORE, KOLKATA",
            'gstin' => '19AHAPD5062G1ZN',
            'pan' => 'AHAPD5062G',
            'state_name' => 'West Bengal',
            'state_code' => '19',
            'contact_numbers' => '9433240397, 9830776121',
            'emails' => 'kkdareport@gmail.com',
            'bank_account_holder' => 'KOUSHIK KUMAR DAS',
            'bank_name' => 'STATE BANK OF INDIA',
            'bank_account_number' => '38901755651',
            'bank_branch_ifsc' => 'CHETLA BRANCH | SBIN0003691',
            'swift_or_vendor_id' => 'VENDOR ID-KOUS7211582',
            'invoice_prefix' => 'KKDA',
            'default_sac_code' => '998331',
            'default_gst_rate' => 18,
            'default_taxable_amount' => 3000,
            'default_particulars_prefix' => 'VALUATION FEES',
            'jurisdiction_text' => 'SUBJECT TO KOLKATA JURISDICTION',
            'footer_note' => 'This is a Computer Generated Invoice',
            'terms_and_conditions' => "Subject to our home Jurisdiction.\nOur Responsibility Ceases as soon as goods leaves our Premises.",
        ];

        $overrideKeys = [
            'company_name', 'address_line', 'gstin', 'pan', 'state_name', 'state_code',
            'contact_numbers', 'emails', 'bank_account_holder', 'bank_name',
            'bank_account_number', 'bank_branch_ifsc', 'swift_or_vendor_id', 'upi_id',
            'upi_payee_name', 'invoice_prefix', 'default_sac_code', 'default_gst_rate',
            'default_taxable_amount', 'default_particulars_prefix', 'jurisdiction_text',
            'footer_note', 'terms_and_conditions',
        ];
        foreach ($overrideKeys as $k) {
            if ($request->filled($k)) {
                $defaults[$k] = $request->query($k);
            }
        }

        $isNonGst = $format === Valuer::FORMAT_NABENDU_NON_GST;
        $taxable = round((float) ($defaults['default_taxable_amount'] ?? 3000), 2);
        if ($taxable <= 0) {
            $taxable = 3000.00;
        }
        $gstRate = $isNonGst ? 0.0 : round((float) ($defaults['default_gst_rate'] ?? 18), 2);
        $taxAmt = round($taxable * ($gstRate / 100), 2);
        $cgst = round($taxAmt / 2, 2);
        $sgst = round($taxAmt - $cgst, 2);
        $total = round($taxable + $cgst + $sgst, 2);

        $prefix = trim((string) ($defaults['invoice_prefix'] ?? 'KKDA'));
        $sampleInvoiceNo = $format === Valuer::FORMAT_NABENDU_NON_GST
            ? "{$prefix}/" . strtoupper(now()->format('M')) . "/0001"
            : "{$prefix}/26-27/0001";

        $invoice = new Invoice([
            'invoice_number' => $sampleInvoiceNo,
            'invoice_date' => now()->format('Y-m-d'),
            'reference_no_date' => 'SBI/1 dt. ' . now()->format('d-M-y'),
            'buyers_order_no' => 'SBI, SME HOWRAH',
            'buyers_order_date' => now()->format('Y-m-d'),
            'buyer_name' => 'STATE BANK OF INDIA (SAMPLE BUYER)',
            'buyer_address' => "123 Sample Street\nKolkata - 700001",
            'buyer_gstin' => '19AAACS8577K3ZK',
            'buyer_pan' => 'AAACS8577K',
            'buyer_phone' => '9830000000',
            'buyer_state_name' => $defaults['state_name'] ?? 'West Bengal',
            'buyer_state_code' => $defaults['state_code'] ?? '19',
            'taxable_value' => $taxable,
            'gst_rate' => $gstRate,
            'cgst_rate' => $isNonGst ? 0 : round($gstRate / 2, 2),
            'cgst_amount' => $cgst,
            'sgst_rate' => $isNonGst ? 0 : round($gstRate / 2, 2),
            'sgst_amount' => $sgst,
            'igst_rate' => 0,
            'igst_amount' => 0,
            'total_tax_amount' => $taxAmt,
            'total_amount' => $total,
        ]);

        $partPrefix = trim((string) ($defaults['default_particulars_prefix'] ?? 'VALUATION FEES'));
        $sampleParticulars = $format === Valuer::FORMAT_KKDA_DETAILED
            ? "{$partPrefix}\nFOR\nSAMPLE APPLICANT NAME\nSAMPLE ADDRESS, PIN - 700001\nDEED NO.: I-000123/2026\nFMV : 50,00,000/-"
            : "{$partPrefix} FOR SAMPLE APPLICANT NAME";

        $item = new InvoiceItem([
            'sl_no' => 1,
            'particulars' => $sampleParticulars,
            'hsn_sac' => $defaults['default_sac_code'] ?? '998331',
            'gst_rate' => $gstRate,
            'taxable_amount' => $taxable,
            'cgst_amount' => $cgst,
            'sgst_amount' => $sgst,
            'igst_amount' => 0,
            'total_amount' => $total,
        ]);
        $item->setRelation('work', new Work(['custom_id' => 'DEC-01']));
        $invoice->setRelation('items', collect([$item]));

        $pdf = InvoiceController::buildPdf($invoice, $defaults, $format, $valuer);

        return $pdf->stream('preview_' . $format . '.pdf');
    }

    private function validateValuer(Request $request, ?Valuer $valuer = null): array
    {
        $request->merge([
            'code' => strtolower(trim((string) $request->input('code'))),
        ]);

        return $request->validate([
            'code' => [
                'required',
                'string',
                'max:50',
                'regex:/^[a-z0-9_-]+$/',
                Rule::unique('valuers', 'code')->ignore($valuer?->id),
            ],
            'name' => 'required|string|max:255',
            'invoice_format' => ['required', Rule::in(array_keys(Valuer::FORMATS))],
            'invoice_number_format' => ['required', Rule::in(array_keys(Valuer::NUMBER_FORMATS))],
            'is_active' => 'nullable|boolean',
            'company_name' => 'required|string|max:255',
            'address_line' => 'nullable|string|max:1000',
            'gstin' => 'nullable|string|max:30',
            'pan' => 'nullable|string|max:20',
            'state_name' => 'nullable|string|max:100',
            'state_code' => 'nullable|string|max:10',
            'contact_numbers' => 'nullable|string|max:255',
            'emails' => 'nullable|string|max:255',
            'upi_id' => 'nullable|string|max:150',
            'upi_payee_name' => 'nullable|string|max:150',
            'bank_account_holder' => 'nullable|string|max:255',
            'bank_name' => 'nullable|string|max:255',
            'bank_account_number' => 'nullable|string|max:100',
            'bank_branch_ifsc' => 'nullable|string|max:255',
            'swift_or_vendor_id' => 'nullable|string|max:255',
            'invoice_prefix' => 'required|string|max:30',
            'invoice_padding' => 'required|integer|min:1|max:8',
            'default_sac_code' => 'nullable|string|max:30',
            'default_gst_rate' => 'required|numeric|min:0|max:100',
            'default_taxable_amount' => 'required|numeric|min:0',
            'default_particulars_prefix' => 'required|string|max:255',
            'jurisdiction_text' => 'nullable|string|max:255',
            'footer_note' => 'nullable|string|max:255',
            'terms_and_conditions' => 'nullable|string|max:2000',
            'logo' => 'nullable|image|mimes:png,jpg,jpeg,webp|max:2048',
            'signature' => 'nullable|image|mimes:png,jpg,jpeg,webp|max:2048',
            'qr_image' => 'nullable|image|mimes:png,jpg,jpeg,webp|max:2048',
        ]);
    }

    private function saveValuer(Valuer $valuer, Request $request, array $validated): void
    {
        foreach (['logo' => 'logo_path', 'signature' => 'signature_path', 'qr_image' => 'qr_image_path'] as $input => $column) {
            if ($request->boolean('remove_' . $input) && $valuer->$column) {
                Storage::disk('public')->delete($valuer->$column);
                $valuer->$column = null;
            }
            if ($request->hasFile($input)) {
                if ($valuer->$column) {
                    Storage::disk('public')->delete($valuer->$column);
                }
                $valuer->$column = $request->file($input)->store('valuers', 'public');
            }
        }

        $data = collect($validated)->except(['logo', 'signature', 'qr_image'])->all();
        $data['is_active'] = $request->boolean('is_active');
        $valuer->fill($data);
        $valuer->save();
    }
}
