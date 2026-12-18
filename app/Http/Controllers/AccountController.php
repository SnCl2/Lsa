<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Models\CompanySetting;
use App\Models\Invoice;
use App\Models\InvoiceItem;
use App\Models\Valuer;
use App\Models\Work;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

class AccountController extends Controller
{
    private const POSITIVE_RESULTS = ['Positive', '+ve'];

    public const WORK_TYPE_HEADINGS = [
        'Valuation' => 'VALUATION FEES',
        'Fair Rent Valuation' => 'FAIR RENT VALUATION FEES',
        'Estimate' => 'ESTIMATE FEES',
        'Completion Certificate' => 'COMPLETION CERTIFICATE FEES',
        'Vetting' => 'VETTING FEES',
    ];

    public function index(Request $request)
    {
        $tab = $request->get('tab', 'pending');
        if (!in_array($tab, ['pending', 'billed', 'payment_done'])) {
            $tab = 'pending';
        }

        $query = Work::whereIn('result', self::POSITIVE_RESULTS);

        if ($tab === 'pending') {
            $query->where('is_billing_done', false);
        } elseif ($tab === 'billed') {
            $query->where('is_billing_done', true)->where('payment_status', 'Payment Due');
        } else {
            $query->where('payment_status', 'Paid');
        }

        // Apply Filters
        $query = $this->applyFilters($query, $request);

        $works = $query->with([
            'creator',
            'surveyor',
            'reporter',
            'checker',
            'deliveryPerson',
            'bankBranch',
            'relatives',
            'inspection',
            'report',
            'billingDoneBy',
            'invoice',
        ])->orderBy('created_at', 'desc')->paginate(10)->withQueryString();

        $countPending = Work::whereIn('result', self::POSITIVE_RESULTS)->where('is_billing_done', false)->count();
        $countBilled = Work::whereIn('result', self::POSITIVE_RESULTS)->where('is_billing_done', true)->where('payment_status', 'Payment Due')->count();
        $countPaymentDone = Work::whereIn('result', self::POSITIVE_RESULTS)->where('payment_status', 'Paid')->count();

        $dropdownData = $this->getDropdownData();
        $workTypeHeadings = self::WORK_TYPE_HEADINGS;
        $valuers = Valuer::orderBy('code')->get();
        $valuerProfiles = $valuers->mapWithKeys(function (Valuer $v) {
            return [
                $v->code => [
                    'id' => $v->id,
                    'code' => $v->code,
                    'name' => $v->name,
                    'invoice_format' => $v->invoice_format,
                    'format_label' => Valuer::FORMATS[$v->invoice_format] ?? $v->invoice_format,
                    'is_non_gst' => $v->isNonGst(),
                    'company_name' => $v->company_name,
                    'gstin' => $v->gstin,
                    'pan' => $v->pan,
                    'state_name' => $v->state_name ?? 'West Bengal',
                    'state_code' => (string) ($v->state_code ?? '19'),
                    'bank_name' => $v->bank_name,
                    'upi_id' => $v->upi_id,
                    'has_qr_image' => !empty($v->qr_image_path),
                    'default_sac_code' => $v->default_sac_code ?? '998331',
                    'default_gst_rate' => $v->isNonGst() ? 0.0 : (float) ($v->default_gst_rate ?? 18),
                    'default_taxable_amount' => (float) ($v->default_taxable_amount ?? 3000),
                    'default_particulars_prefix' => $v->default_particulars_prefix ?? 'VALUATION FEES',
                    'next_invoice_number' => Invoice::generateNextNumber($v),
                ],
            ];
        });
        $defaultValuer = $valuers->first();
        $nextInvoiceNumber = $defaultValuer ? Invoice::generateNextNumber($defaultValuer) : Invoice::generateNextNumber();

        return view('account.index', compact(
            'works',
            'tab',
            'countPending',
            'countBilled',
            'countPaymentDone',
            'dropdownData',
            'workTypeHeadings',
            'valuers',
            'valuerProfiles',
            'nextInvoiceNumber'
        ));
    }

    private function applyFilters($query, Request $request)
    {
        if ($request->filled('search')) {
            $search = $request->input('search');
            $query->where(function ($q) use ($search) {
                $q->where('name_of_applicant', 'like', "%{$search}%")
                    ->orWhere('project_name', 'like', "%{$search}%")
                    ->orWhere('bank_name', 'like', "%{$search}%")
                    ->orWhere('custom_id', 'like', "%{$search}%")
                    ->orWhere('invoice_number', 'like', "%{$search}%");
            });
        }

        if ($request->filled('bank_branch')) {
            $query->where('bank_branch', $request->bank_branch);
        }

        if ($request->filled('bank_name')) {
            $query->where('bank_name', $request->bank_name);
        }

        if ($request->filled('work_type')) {
            $query->where('work_type', $request->work_type);
        }

        if ($request->filled('valuer')) {
            $query->where('valuer', $request->valuer);
        }

        // Created Date range
        if ($request->filled('created_date_from')) {
            $query->whereDate('created_at', '>=', $request->created_date_from);
        }
        if ($request->filled('created_date_to')) {
            $query->whereDate('created_at', '<=', $request->created_date_to);
        }

        // Invoice Date range
        if ($request->filled('invoice_date_from')) {
            $query->whereDate('invoice_date', '>=', $request->invoice_date_from);
        }
        if ($request->filled('invoice_date_to')) {
            $query->whereDate('invoice_date', '<=', $request->invoice_date_to);
        }

        // Billing Done Date range
        if ($request->filled('billing_date_from')) {
            $query->whereDate('billing_done_at', '>=', $request->billing_date_from);
        }
        if ($request->filled('billing_date_to')) {
            $query->whereDate('billing_done_at', '<=', $request->billing_date_to);
        }

        return $query;
    }

    private function getDropdownData()
    {
        return [
            'bank_branches' => \App\Models\User::whereHas('roles', function($q) {
                $q->where('name', 'Bank Branch');
            })->pluck('name', 'id'),
            'work_types' => ['Valuation', 'Fair Rent Valuation', 'Estimate', 'Completion Certificate', 'Vetting'],
            'valuers' => Valuer::orderBy('code')->pluck('name', 'code')->toArray(),
        ];
    }

    public function markBillingDone(Request $request, Work $work)
    {
        $user = auth()->user();
        if (!$user->roles->contains('name', 'Super Admin') && !$user->roles->contains('name', 'KKDA Admin') && !$user->roles->contains('name', 'Accountant')) {
            return response()->json(['success' => false, 'message' => 'Unauthorized.'], 403);
        }

        if (!in_array($work->result, self::POSITIVE_RESULTS)) {
            return response()->json(['success' => false, 'message' => 'Only positive works can be marked as billing done.'], 422);
        }
        if ($work->is_billing_done) {
            return response()->json(['success' => false, 'message' => 'Billing is already marked done for this work.'], 422);
        }

        $validated = $request->validate([
            'invoice_number' => 'nullable|string|max:255',
            'invoice_date' => 'nullable|date',
            'invoice_amount' => 'nullable|numeric|min:0',
            'amount_without_gst' => 'nullable|numeric|min:0',
            'gst_amount' => 'nullable|numeric|min:0',
            'payment_status' => ['nullable', Rule::in(['Payment Due', 'Paid'])],
        ]);

        $work->is_billing_done = true;
        $work->billing_done_at = now();
        $work->billing_done_by = $user->id;
        $work->payment_status = $validated['payment_status'] ?? 'Payment Due';
        foreach (['invoice_number', 'invoice_date', 'invoice_amount', 'amount_without_gst', 'gst_amount'] as $key) {
            if (array_key_exists($key, $validated) && $validated[$key] !== null) {
                $work->$key = $validated[$key];
            }
        }
        $work->save();

        return response()->json(['success' => true, 'message' => 'Billing marked as done.']);
    }

    public function updateBilling(Request $request, Work $work)
    {
        $user = auth()->user();
        if (!$user->roles->contains('name', 'Super Admin') && !$user->roles->contains('name', 'KKDA Admin') && !$user->roles->contains('name', 'Accountant')) {
            return response()->json(['success' => false, 'message' => 'Unauthorized.'], 403);
        }

        if (!$work->is_billing_done) {
            return response()->json(['success' => false, 'message' => 'Billing has not been marked done for this work.'], 422);
        }

        $validated = $request->validate([
            'invoice_number' => 'nullable|string|max:255',
            'invoice_date' => 'nullable|date',
            'invoice_amount' => 'nullable|numeric|min:0',
            'amount_without_gst' => 'nullable|numeric|min:0',
            'gst_amount' => 'nullable|numeric|min:0',
            'payment_status' => ['nullable', Rule::in(['Payment Due', 'Paid'])],
        ]);

        foreach (['invoice_number', 'invoice_date', 'invoice_amount', 'amount_without_gst', 'gst_amount', 'payment_status'] as $key) {
            if (array_key_exists($key, $validated)) {
                $work->$key = $validated[$key];
            }
        }
        $work->save();

        return response()->json(['success' => true, 'message' => 'Billing updated.']);
    }

    public function nextInvoiceNumber(Request $request)
    {
        $user = auth()->user();
        if (!$this->canManageBilling($user)) {
            return response()->json(['success' => false, 'message' => 'Unauthorized.'], 403);
        }

        $date = $request->filled('date') ? Carbon::parse($request->input('date')) : now();
        $valuer = $request->filled('valuer_id')
            ? Valuer::find($request->input('valuer_id'))
            : Valuer::findByCodeOrFirst($request->input('valuer_code'));

        return response()->json([
            'success' => true,
            'invoice_number' => Invoice::generateNextNumber($valuer, $date),
        ]);
    }

    public function createInvoice(Request $request)
    {
        $user = auth()->user();
        if (!$this->canManageBilling($user)) {
            return response()->json(['success' => false, 'message' => 'Unauthorized.'], 403);
        }

        $validated = $request->validate([
            'work_ids' => 'required|array|min:1',
            'work_ids.*' => 'required|integer|distinct|exists:works,id',
            'valuer_id' => 'nullable|integer|exists:valuers,id',
            'valuer_code' => 'nullable|string|max:50',
            'invoice_number' => 'required|string|max:255|unique:invoices,invoice_number',
            'invoice_date' => 'required|date',
            'reference_no_date' => 'nullable|string|max:255',
            'other_references' => 'nullable|string|max:255',
            'buyers_order_no' => 'nullable|string|max:255',
            'buyers_order_date' => 'nullable|date',
            'buyer_name' => 'required|string|max:255',
            'buyer_address' => 'nullable|string|max:1000',
            'buyer_phone' => 'nullable|string|max:50',
            'buyer_gstin' => 'nullable|string|max:30',
            'buyer_pan' => 'nullable|string|max:20',
            'buyer_state_name' => 'nullable|string|max:100',
            'buyer_state_code' => 'nullable|string|max:10',
            'payment_status' => ['required', Rule::in(['Payment Due', 'Paid'])],
            'work_type' => ['nullable', 'string', Rule::in(array_keys(self::WORK_TYPE_HEADINGS))],
            'particulars_heading' => 'nullable|string|max:255',
            'items' => 'required|array|min:1',
            'items.*.work_id' => 'nullable|integer',
            'items.*.work_type' => ['nullable', 'string', Rule::in(array_keys(self::WORK_TYPE_HEADINGS))],
            'items.*.particulars_heading' => 'nullable|string|max:255',
            'items.*.particulars' => 'required|string|max:500',
            'items.*.hsn_sac' => 'nullable|string|max:30',
            'items.*.gst_rate' => 'required|numeric|min:0|max:100',
            'items.*.quantity' => 'nullable|string|max:50',
            'items.*.rate' => 'nullable|numeric|min:0',
            'items.*.per' => 'nullable|string|max:30',
            'items.*.taxable_amount' => 'required|numeric|min:0',
        ]);

        $workIds = collect($validated['work_ids'])->map(fn ($id) => (int) $id)->values();
        $allItems = collect($validated['items']);
        $workItems = $allItems->filter(fn ($item) => !empty($item['work_id']));
        $extraItems = $allItems->filter(fn ($item) => empty($item['work_id']))->values();
        $itemsByWork = $workItems->keyBy(fn ($item) => (int) $item['work_id']);

        if (
            $workItems->count() !== $workIds->count()
            || $itemsByWork->keys()->sort()->values()->all() !== $workIds->sort()->values()->all()
        ) {
            return response()->json([
                'success' => false,
                'message' => 'Invoice line items must match the selected works.',
            ], 422);
        }

        $firstWork = Work::find($workIds->first());
        $valuer = !empty($validated['valuer_id'])
            ? Valuer::findOrFail($validated['valuer_id'])
            : Valuer::findByCodeOrFirst($validated['valuer_code'] ?? $firstWork?->valuer);

        [$selectedWorkType, $defaultParticularsHeading] = $this->resolveWorkTypeAndHeading(
            $validated['work_type'] ?? $firstWork?->work_type,
            $validated['particulars_heading'] ?? null
        );

        $isNonGst = $valuer->isNonGst();
        $companyStateCode = trim((string) ($valuer->state_code ?? ''));
        $buyerStateCode = trim((string) ($validated['buyer_state_code'] ?? ''));
        $isIgst = !$isNonGst && $buyerStateCode !== '' && $companyStateCode !== '' && $buyerStateCode !== $companyStateCode;

        try {
            $invoice = DB::transaction(function () use ($workIds, $itemsByWork, $extraItems, $validated, $valuer, $defaultParticularsHeading, $selectedWorkType, $isNonGst, $buyerStateCode, $isIgst, $user) {
                $works = Work::whereIn('id', $workIds)->lockForUpdate()->get()->keyBy('id');

                if ($works->count() !== $workIds->count()) {
                    throw new \RuntimeException('One or more selected works were not found.');
                }

                foreach ($works as $work) {
                    if (!in_array($work->result, self::POSITIVE_RESULTS, true)) {
                        throw new \RuntimeException("Work #{$work->id} does not have a positive result.");
                    }
                    if ($work->is_billing_done) {
                        throw new \RuntimeException("Work #{$work->id} is already marked as billed.");
                    }
                }

                $totalTaxable = 0.0;
                $totalCgst = 0.0;
                $totalSgst = 0.0;
                $totalIgst = 0.0;
                $firstGstRate = null;
                $preparedItems = [];
                $slNo = 1;

                $orderedItemEntries = collect();
                foreach ($workIds as $workId) {
                    $orderedItemEntries->push([
                        'work' => $works->get($workId),
                        'work_id' => $workId,
                        'data' => $itemsByWork->get($workId),
                    ]);
                }
                foreach ($extraItems as $extra) {
                    $orderedItemEntries->push([
                        'work' => null,
                        'work_id' => null,
                        'data' => $extra,
                    ]);
                }

                $firstWorkHeading = null;
                foreach ($orderedItemEntries as $entry) {
                    $itemData = $entry['data'];
                    $isDocket = empty($entry['work_id']);
                    $taxable = round((float) $itemData['taxable_amount'], 2);
                    // GST is never applicable to non-work / docket charges.
                    $gstRate = ($isNonGst || $isDocket) ? 0.0 : round((float) $itemData['gst_rate'], 2);
                    $firstGstRate ??= $gstRate;

                    $itemWorkType = null;
                    $itemHeading = null;
                    if (!$isDocket) {
                        [$itemWorkType, $itemHeading] = $this->resolveWorkTypeAndHeading(
                            $itemData['work_type'] ?? $entry['work']?->work_type ?? $selectedWorkType,
                            $itemData['particulars_heading'] ?? null
                        );
                        $firstWorkHeading ??= $itemHeading;
                    }

                    $taxAmount = ($isNonGst || $isDocket) ? 0.0 : round($taxable * ($gstRate / 100), 2);
                    if ($isNonGst || $isDocket) {
                        $igst = 0.0;
                        $cgst = 0.0;
                        $sgst = 0.0;
                    } elseif ($isIgst) {
                        $igst = $taxAmount;
                        $cgst = 0.0;
                        $sgst = 0.0;
                    } else {
                        $cgst = round($taxAmount / 2, 2);
                        $sgst = round($taxAmount - $cgst, 2);
                        $igst = 0.0;
                    }

                    $lineTotal = round($taxable + $cgst + $sgst + $igst, 2);

                    $totalTaxable += $taxable;
                    $totalCgst += $cgst;
                    $totalSgst += $sgst;
                    $totalIgst += $igst;

                    $preparedItems[] = [
                        'work' => $entry['work'],
                        'row' => [
                            'work_id' => $entry['work_id'],
                            'work_type' => $itemWorkType,
                            'particulars_heading' => $itemHeading,
                            'sl_no' => $slNo++,
                            'particulars' => trim((string) $itemData['particulars']),
                            'hsn_sac' => !empty($itemData['hsn_sac']) ? $itemData['hsn_sac'] : ($isDocket ? null : $valuer->default_sac_code),
                            'gst_rate' => $gstRate,
                            'quantity' => $itemData['quantity'] ?? null,
                            'rate' => $itemData['rate'] ?? null,
                            'per' => $itemData['per'] ?? null,
                            'taxable_amount' => $taxable,
                            'cgst_amount' => $cgst,
                            'sgst_amount' => $sgst,
                            'igst_amount' => $igst,
                            'total_amount' => $lineTotal,
                        ],
                    ];
                }

                $effectiveGstRate = $isNonGst ? 0.0 : ($firstGstRate ?? (float) $valuer->default_gst_rate);
                $totalTax = round($totalCgst + $totalSgst + $totalIgst, 2);
                $grandTotal = round($totalTaxable + $totalTax, 2);

                $companySnapshot = $valuer->toArray();
                $companySnapshot['default_particulars_prefix'] = $firstWorkHeading ?? $defaultParticularsHeading;
                if ($selectedWorkType) {
                    $companySnapshot['work_type'] = $selectedWorkType;
                }

                $invoice = Invoice::create([
                    'valuer_id' => $valuer->id,
                    'valuer_code' => $valuer->code,
                    'invoice_format' => $valuer->invoice_format,
                    'invoice_number' => trim($validated['invoice_number']),
                    'invoice_date' => $validated['invoice_date'],
                    'reference_no_date' => $validated['reference_no_date'] ?? null,
                    'other_references' => $validated['other_references'] ?? null,
                    'buyers_order_no' => $validated['buyers_order_no'] ?? null,
                    'buyers_order_date' => $validated['buyers_order_date'] ?? null,
                    'buyer_name' => trim($validated['buyer_name']),
                    'buyer_address' => $validated['buyer_address'] ?? null,
                    'buyer_phone' => $validated['buyer_phone'] ?? null,
                    'buyer_gstin' => !empty($validated['buyer_gstin']) ? strtoupper(trim($validated['buyer_gstin'])) : null,
                    'buyer_pan' => !empty($validated['buyer_pan']) ? strtoupper(trim($validated['buyer_pan'])) : null,
                    'buyer_state_name' => $validated['buyer_state_name'] ?? null,
                    'buyer_state_code' => $buyerStateCode ?: null,
                    'taxable_value' => round($totalTaxable, 2),
                    'gst_rate' => $effectiveGstRate,
                    'cgst_rate' => ($isNonGst || $isIgst) ? 0 : round($effectiveGstRate / 2, 2),
                    'cgst_amount' => round($totalCgst, 2),
                    'sgst_rate' => ($isNonGst || $isIgst) ? 0 : round($effectiveGstRate / 2, 2),
                    'sgst_amount' => round($totalSgst, 2),
                    'igst_rate' => (!$isNonGst && $isIgst) ? $effectiveGstRate : 0,
                    'igst_amount' => round($totalIgst, 2),
                    'total_tax_amount' => $totalTax,
                    'total_amount' => $grandTotal,
                    'payment_status' => $validated['payment_status'],
                    'company_snapshot' => $companySnapshot,
                    'created_by' => $user->id,
                ]);

                $now = now();
                foreach ($preparedItems as $entry) {
                    $row = $entry['row'];
                    $row['invoice_id'] = $invoice->id;
                    InvoiceItem::create($row);

                    /** @var Work|null $work */
                    $work = $entry['work'];
                    if ($work) {
                        $work->invoice_id = $invoice->id;
                        $work->is_billing_done = true;
                        $work->billing_done_at = $now;
                        $work->billing_done_by = $user->id;
                        $work->payment_status = $validated['payment_status'];
                        $work->invoice_number = $invoice->invoice_number;
                        $work->invoice_date = $invoice->invoice_date;
                        $work->amount_without_gst = $row['taxable_amount'];
                        $work->gst_amount = round($row['cgst_amount'] + $row['sgst_amount'] + $row['igst_amount'], 2);
                        $work->invoice_amount = $row['total_amount'];
                        $work->save();
                    }
                }

                return $invoice;
            });
        } catch (\RuntimeException $e) {
            return response()->json(['success' => false, 'message' => $e->getMessage()], 422);
        }

        return response()->json([
            'success' => true,
            'message' => 'Invoice generated and selected works marked as billed.',
            'invoice_id' => $invoice->id,
            'invoice_number' => $invoice->invoice_number,
            'pdf_url' => route('invoices.pdf', $invoice->id),
        ]);
    }

    private function resolveWorkTypeAndHeading(?string $rawWorkType, ?string $explicitHeading = null): array
    {
        $raw = trim((string) $rawWorkType);
        $matchedType = collect(array_keys(self::WORK_TYPE_HEADINGS))
            ->first(fn (string $key) => strcasecmp($key, $raw) === 0) ?? 'Valuation';

        $heading = trim((string) $explicitHeading);
        if ($heading === '') {
            $heading = self::WORK_TYPE_HEADINGS[$matchedType];
        }

        return [$matchedType, $heading];
    }

    private function canManageBilling($user): bool
    {
        return $user->roles->contains('name', 'Super Admin')
            || $user->roles->contains('name', 'KKDA Admin')
            || $user->roles->contains('name', 'Accountant');
    }
}
