<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Models\Work;
use App\Models\User;
use App\Models\Relative;
use App\Models\LoanType;
use App\Models\ProjectName;
use App\Models\BankName;
use App\Models\Source;
use App\Models\Valuer;
use Illuminate\Validation\Rule;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Cache;




class WorkController extends Controller
{
    // public function __construct()
    // {
    //     $this->authorizeResource(Work::class, 'work');
    // }

    
    private function getUsersByRole()
    {
        $roles = [
            'Super Admin',
            'KKDA Admin',
            'In-Charge',
            'Surveyor',
            'Reporter',
            'Checker',
            'Delivery Person',
            'Bank Branch',
            'Accountant'
        ];

        // Two queries instead of one per role: one fetch of users who hold any
        // of these roles plus their role pivots, then a PHP-side grouping.
        $users = User::query()
            ->select('id', 'name')
            ->whereHas('roles', function ($q) use ($roles) {
                $q->whereIn('name', $roles);
            })
            ->with(['roles' => function ($q) use ($roles) {
                $q->whereIn('name', $roles);
            }])
            ->get();

        $usersByRole = [];
        foreach ($users as $user) {
            foreach ($user->roles as $role) {
                $usersByRole[$role->name][$user->id] = $user->name;
            }
        }

        // Ensure every requested role key exists (empty arrays, not missing keys).
        foreach ($roles as $role) {
            $usersByRole[$role] ??= [];
        }

        return $usersByRole;
    }
    
    private function getStatusCounts()
    {
        return Work::selectRaw('status, COUNT(*) as count')
            ->groupBy('status')
            ->pluck('count', 'status')
            ->toArray();
    }
    
    private function applyFilters($query, Request $request)
    {
        // Search Functionality
        if ($request->filled('search')) {
            $search = $request->input('search');
            $query->where(function ($q) use ($search) {
                $q->where('name_of_applicant', 'like', "%{$search}%")
                  ->orWhere('project_name', 'like', "%{$search}%")
                  ->orWhere('bank_name', 'like', "%{$search}%")
                  ->orWhere('source', 'like', "%{$search}%")
                  ->orWhere('pin_code', 'like', "%{$search}%")
                  ->orWhere('status', 'like', "%{$search}%")
                  ->orWhere('custom_id', 'like', "%{$search}%")
                  ->orWhere('assignment_date', 'like', "%{$search}%")
                  ->orWhere('remarks', 'like', "%{$search}%")
                  ->orWhere('number_of_applicants', 'like', "%{$search}%")
                  ->orWhereHas('relatives', function($qr) use ($search) {
                      $qr->where('name', 'like', "%{$search}%")
                        ->orWhere('relative_name', 'like', "%{$search}%");
                  });
            });
        }

        // Filter by Status
        if ($request->filled('status')) {
            $query->where('status', $request->status);
        }

        // Filter by Hold Status
        if ($request->filled('is_hold')) {
            $query->where('is_hold', $request->is_hold == '1' ? 1 : 0);
        }
        
        // Filter by Bank Branch
        if ($request->filled('bank_branch')) {
            $query->where('bank_branch', (int)$request->bank_branch);
        }

        // Filter by Bank Name
        if ($request->filled('bank_name')) {
            $query->where('bank_name', $request->bank_name);
        }

        // Filter by Project Name
        if ($request->filled('project_name')) {
            $query->where('project_name', $request->project_name);
        }

        // Filter by Work Type
        if ($request->filled('work_type')) {
            $query->where('work_type', $request->work_type);
        }

        // Filter by Payment Status
        if ($request->filled('payment_status')) {
            $query->where('payment_status', $request->payment_status);
        }

        // Filter by Delivery Status
        if ($request->filled('delivery_status')) {
            $query->where('delivery_status', $request->delivery_status);
        }
        
        // Filter by Print Status
        if ($request->filled('is_printed')) {
            $isPrinted = $request->is_printed == '1' ? 1 : 0;
            $query->where('is_printed', $isPrinted);
            // When filtering for "not printed", only show works where checking is done
            if ($isPrinted === 0) {
                $query->whereNotNull('checking_ended_at');
            }
        }
        
        // Filter by Source
        if ($request->filled('source')) {
            $query->where('source', $request->source);
        }

        // Filter by Result
        if ($request->filled('result')) {
            $query->where('result', $request->result);
        }

        // Filter by Valuer
        if ($request->filled('valuer')) {
            $query->where('valuer', $request->valuer);
        }

        // Filter by Created Date (range)
        $from = $request->input('created_date_from');
        $to   = $request->input('created_date_to');
        if ($from && $to) {
            $query->whereBetween('created_at', [$from, $to]);
        } elseif ($from) {
            $query->whereDate('created_at', '>=', $from);
        } elseif ($to) {
            $query->whereDate('created_at', '<=', $to);
        }

        // Filter by Report Submit Date (range)
        $rsdFrom = $request->input('report_submit_date_from');
        $rsdTo   = $request->input('report_submit_date_to');
        if ($rsdFrom && $rsdTo) {
            $query->whereBetween('report_submit_date', [$rsdFrom, $rsdTo]);
        } elseif ($rsdFrom) {
            $query->whereDate('report_submit_date', '>=', $rsdFrom);
        } elseif ($rsdTo) {
            $query->whereDate('report_submit_date', '<=', $rsdTo);
        }
        
        return $query;
    }
    public function index(Request $request)
    {
        $query = Work::with([
            'creator', 
            'surveyor', 
            'reporter', 
            'checker', 
            'deliveryPerson', 
            'bankBranch', 
            'relatives',
            'inspection',
            'report',
        ])->orderBy('created_at', 'desc');
        
        // Apply Filters
        $query = $this->applyFilters($query, $request);
    
        $works = $query->paginate(10)->withQueryString();

        $usersByRole = $this->getUsersByRole();
        $statusCounts = $this->getStatusCounts();
        
        // Get result counts for navigation buttons
        $resultCounts = Work::selectRaw('result, COUNT(*) as count')
            ->whereNotNull('result')
            ->groupBy('result')
            ->pluck('count', 'result')
            ->toArray();

        // Count works pending printing
        $pendingPrintCount = Work::whereNotNull('checking_ended_at')->where('is_printed', 0)->count();
        $holdCount = Work::where('is_hold', 1)->count();
        $bankNames = BankName::orderBy('name')->pluck('name');
        $projectNames = ProjectName::orderBy('name')->pluck('name');
        $sources = Source::orderBy('name')->pluck('name');
        $valuers = Valuer::orderBy('code')->get();
    
        return view('works.index', compact('works', 'usersByRole', 'statusCounts', 'resultCounts', 'pendingPrintCount', 'holdCount', 'bankNames', 'projectNames', 'sources', 'valuers'));
    }

    private function downloadCsvResponse($works, $filename = 'works_export.csv')
    {
        $headers = [
            'Content-Type' => 'text/csv',
            'Content-Disposition' => 'attachment; filename="' . $filename . '"',
        ];

        $callback = function () use ($works) {
            $file = fopen('php://output', 'w');

            // CSV Header based on provided sample and available fields
            fputcsv($file, [
                'SL. NO.', 'DATE', 'REF NO.', 'CUSTOMER NAME', 'CONT. NUMBER', 'BANK', 'BRANCH',
                'DONE BY', 'CHECK BY', 'INSPECTION BY', 'INCHARGE', 'STATUS', 'ON HOLD', 'RESULT', 'ASSIGNMENT DATE',
                'PRINT DATE', 'RSD', 'REGION', 'SUB-BRANCH', 'SOURCER', 'HLST/SSL', 'INVOICE NO.', 'INVOICE DATE',
                'PRINCIPLE AMOUNT', 'GST', 'INVOICE AMOUNT', 'BILL STATUS', 'REMARKS'
            ]);

            $rowNum = 1;
            foreach ($works as $work) {
                fputcsv($file, [
                    $rowNum++,
                    optional($work->created_at)->format('n/j/Y'),
                    $work->custom_id,
                    $work->name_of_applicant,
                    $work->number_of_applicants,
                    $work->bank_name,
                    optional($work->bankBranch)->name,
                    optional($work->reporter)->name,     // DONE BY
                    optional($work->checker)->name,      // CHECK BY
                    optional($work->surveyor)->name,     // INSPECTION BY
                    optional($work->creator)->name,      // INCHARGE
                    $work->status,
                    $work->is_hold ? 'Yes' : 'No',
                    $work->result,
                    $work->assignment_date ? (is_string($work->assignment_date) ? $work->assignment_date : $work->assignment_date->format('n/j/Y')) : '',
                    $work->report_submit_date ? (is_string($work->report_submit_date) ? $work->report_submit_date : $work->report_submit_date->format('n/j/Y')) : '',
                    '', // RSD (not tracked)
                    '', // REGION (not tracked)
                    '', // SUB-BRANCH (not tracked)
                    $work->source, // SOURCER (closest available)
                    '', // HLST/SSL (not tracked)
                    $work->invoice_number ?? '',
                    $work->invoice_date ? (is_string($work->invoice_date) ? $work->invoice_date : $work->invoice_date->format('n/j/Y')) : '',
                    $work->amount_without_gst ?? $work->loan_amount_requested, // PRINCIPLE AMOUNT
                    $work->gst_amount ?? '',
                    $work->invoice_amount ?? '',
                    $work->payment_status, // BILL STATUS
                    $work->remarks,
                ]);
            }

            fclose($file);
        };

        return response()->stream($callback, 200, $headers);
    }

    public function export(Request $request)
    {
        // Build the same filtered query as index
        $query = Work::with([
            'creator', 'surveyor', 'reporter', 'checker', 'deliveryPerson', 'bankBranch', 'relatives', 'inspection', 'report'
        ])->orderBy('created_at', 'desc');

        // Apply Filters
        $query = $this->applyFilters($query, $request);
    
        // cursor() streams row-by-row into the response instead of loading the
        // whole export (with all its eager relations) into memory first.
        $works = $query->cursor();

        return $this->downloadCsvResponse($works, 'works_export.csv');
    }


    /**
     * Finding 17: the six role-specific "my works" list methods are identical
     * except for which column identifies the current user.  This shared body
     * does the work; each public method just passes the right column.
     */
    private function renderWorkList(Request $request, string $column)
    {
        $userId = auth()->id(); // Get the currently logged-in user ID

        $query = Work::where($column, $userId)
            ->with([
                'creator',
                'surveyor',
                'reporter',
                'checker',
                'deliveryPerson',
                'bankBranch',
                'relatives',
                'inspection',
                'report',
            ])->orderBy('created_at', 'desc');

        // Apply filters
        $query = $this->applyFilters($query, $request);

        $works = $query->paginate(10)->withQueryString();

        $usersByRole = $this->getUsersByRole();
        $statusCounts = $this->getStatusCounts();

        // Get result counts for navigation buttons
        $resultCounts = Work::selectRaw('result, COUNT(*) as count')
            ->where($column, $userId)
            ->whereNotNull('result')
            ->groupBy('result')
            ->pluck('count', 'result')
            ->toArray();

        // Count works pending printing
        $pendingPrintCount = Work::where($column, $userId)->whereNotNull('checking_ended_at')->where('is_printed', 0)->count();
        $valuers = Valuer::orderBy('code')->get();

        return view('works.index', compact('works','usersByRole', 'statusCounts', 'resultCounts', 'pendingPrintCount', 'valuers'));
    }

    public function myWorks(Request $request)
    {
        return $this->renderWorkList($request, 'created_by');
    }

    public function worksAsSurveyor(Request $request)
    {
        return $this->renderWorkList($request, 'assignee_surveyor');
    }

    public function worksAsChecking(Request $request)
    {
        return $this->renderWorkList($request, 'assignee_checker');
    }

    public function worksAsDelivery(Request $request)
    {
        return $this->renderWorkList($request, 'assignee_delivery');
    }

    public function worksForReporter(Request $request)
    {
        return $this->renderWorkList($request, 'assignee_reporter');
    }

    public function worksForBankBranch(Request $request)
    {
        return $this->renderWorkList($request, 'bank_branch');
    }


    public function create()
    {
        $usersByRole = $this->getUsersByRole();

        // For In-Charge, exclude any user who has KKDA Admin role
        $inChargeUsers = User::select('id', 'name')
            ->whereHas('roles', function ($query) {
                $query->where('name', 'In-Charge');
            })
            ->whereDoesntHave('roles', function ($query) {
                $query->where('name', 'KKDA Admin');
            })
            ->orderBy('name')
            ->pluck('name', 'id');

        $usersByRole['In-Charge'] = $inChargeUsers;

        $loanTypes = LoanType::orderBy('name')->get();
        $projectNames = ProjectName::orderBy('name')->get();
        $bankNames = BankName::orderBy('name')->get();
        $sources = Source::orderBy('name')->get();
        $valuers = Valuer::where('is_active', true)->orderBy('code')->get();

        return view('works.create', compact('usersByRole', 'inChargeUsers', 'loanTypes', 'projectNames', 'bankNames', 'sources', 'valuers'));
    }

    public function store(Request $request)
    {
        try {
            $validatedData = $request->validate([
                'custom_id' => [
                    'nullable',
                    'string',
                    'max:255',
                    Rule::unique('works', 'custom_id')->where(function ($query) use ($request) {
                        return $query->where('valuer', $request->input('valuer'));
                    }),
                ],
                'assignment_date' => 'nullable|date',
                'rmls_number' => 'nullable|string|max:255',
                'name_of_applicant' => 'required|string|max:255',
                'number_of_applicants' => 'required|numeric|min:1', // shared rule (was required|string on create / nullable|numeric on edit)
                'bank_name' => 'nullable|string|max:255',
                'bank_branch' => 'nullable|integer|exists:users,id',
                'source' => 'nullable|string|max:255',
                'address_line_1' => 'nullable|string|max:255',
                'pin_code' => 'nullable|string|max:255',
                'police_station' => 'nullable|string|max:255',
                'project_name' => 'nullable|string|max:255',
                'loan_amount_requested' => 'nullable|string|max:255',
                'loan_type' => 'nullable|string|max:255',
                'pdf_1' => 'nullable|file|mimes:pdf|max:5120', // 5MB limit (was max:204800000000000000000000, effectively unlimited)
                'work_type' => ['nullable', Rule::in(['Valuation', 'Fair Rent Valuation', 'Estimate', 'Completion Certificate', 'Vetting'])],
                'valuer' => ['nullable', Rule::exists('valuers', 'code')],
                // Hold/Canceled moved to result; keep status limited
                'status' => ['nullable', Rule::in(['New File', 'Surveying', 'Reporting', 'Checking', 'Printing', 'Completed'])],
                'is_hold' => 'nullable|boolean',
                'payment_status' => ['nullable', Rule::in(['Payment Due', 'Paid'])],
                'delivery_status' => ['nullable', Rule::in(['Delivery Due', 'Delivery Done'])],
                'result' => ['nullable', Rule::in(['Positive', 'Negative', 'Canceled', 'Return'])],
                'remarks' => 'nullable|string',
                'assignee_surveyor' => 'nullable|integer|exists:users,id',
                'assignee_reporter' => 'nullable|integer|exists:users,id',
                'assignee_checker' => 'nullable|integer|exists:users,id',
                'assignee_delivery' => 'nullable|integer|exists:users,id',
                'actual_value' => 'nullable|numeric|min:0',
                'realised_value' => 'nullable|numeric|min:0',
                'fair_market_value' => 'nullable|numeric|min:0',
                'created_by' => 'nullable|integer|exists:users,id',
            ]);

            $canManageAdminFields = Auth::check() && 
                (Auth::user()->roles->contains('name', 'Super Admin') || Auth::user()->roles->contains('name', 'KKDA Admin')) && 
                !Auth::user()->roles->contains('name', 'In-Charge');

            if (!$canManageAdminFields) {
                unset(
                    $validatedData['result'],
                    $validatedData['assignee_surveyor'],
                    $validatedData['assignee_reporter'],
                    $validatedData['assignee_checker'],
                    $validatedData['assignee_delivery']
                );
                $validatedData['status'] = 'New File';
                $validatedData['payment_status'] = 'Payment Due';
                $validatedData['delivery_status'] = 'Delivery Due';
                $validatedData['is_hold'] = 0;
            } else {
                if (empty($validatedData['status'])) {
                    $validatedData['status'] = 'New File';
                }
                if (empty($validatedData['payment_status'])) {
                    $validatedData['payment_status'] = 'Payment Due';
                }
                if (empty($validatedData['delivery_status'])) {
                    $validatedData['delivery_status'] = 'Delivery Due';
                }
                $validatedData['is_hold'] = $request->boolean('is_hold');
            }

            if (empty($validatedData['work_type'])) {
                $validatedData['work_type'] = 'Valuation';
            }

            if ($request->hasFile('pdf_1')) {
                $filePath = $request->file('pdf_1')->store('pdfs', 'public');
                $validatedData['pdf_1'] = $filePath;
            }

            $isKkdaAdminOrSuper = Auth::check() && (
                Auth::user()->roles->contains('name', 'KKDA Admin') || 
                Auth::user()->roles->contains('name', 'Super Admin')
            );

            if ($isKkdaAdminOrSuper && $request->filled('created_by')) {
                // Ensure the selected user has the In-Charge role and is not a KKDA Admin
                $selectedInCharge = User::where('id', $request->input('created_by'))
                    ->whereHas('roles', function ($query) {
                        $query->where('name', 'In-Charge');
                    })
                    ->whereDoesntHave('roles', function ($query) {
                        $query->where('name', 'KKDA Admin');
                    })
                    ->first();

                $validatedData['created_by'] = $selectedInCharge ? $selectedInCharge->id : Auth::id();
            } else {
                $validatedData['created_by'] = Auth::id();
            }

            // Always auto-generate custom_id on creation based on the selected valuer
            unset($validatedData['custom_id']);

            $work = Work::create($validatedData);
            
            // Auto-assign if status is special at creation
            if (($validatedData['status'] ?? null) === 'Reporting') {
                $this->autoAssignRole($work, 'Reporter', 'Reporting', 'assignee_reporter');
            } elseif (($validatedData['status'] ?? null) === 'Checking') {
                $this->autoAssignRole($work, 'Checker', 'Checking', 'assignee_checker');
            }
            $work->save();
            
            $successMessage = ($request->input('form_step') === 'lead') 
                ? 'Lead created successfully.' 
                : 'Work created successfully.';

            return redirect()->route('works.myWorks')->with('success', $successMessage);
        } catch (\Exception $e) {
            return back()->withInput()->withErrors(['error' => 'An error occurred: ' . $e->getMessage()]);
        }
    }

    public function show($id)
{
    $work = Work::with([
        'creator', 
        'surveyor', 
        'reporter', 
        'checker', 
        'deliveryPerson', 
        'bankBranch', 
        'relatives',
        'project'
    ])->findOrFail($id);

    return view('works.show', compact('work'));
}


    public function edit($id)
    {
        $usersByRole = $this->getUsersByRole();

        $loanTypes = LoanType::orderBy('name')->get();
        $projectNames = ProjectName::orderBy('name')->get();
        $bankNames = BankName::orderBy('name')->get();
        $sources = Source::orderBy('name')->get();

        $work = Work::findOrFail($id);
        $valuers = Valuer::where('is_active', true)
            ->when($work->valuer, fn($q) => $q->orWhere('code', $work->valuer))
            ->orderBy('code')
            ->get();

        return view('works.edit', compact('work', 'usersByRole', 'loanTypes', 'projectNames', 'bankNames', 'sources', 'valuers'));
    }


    public function update(Request $request, $id)
    {
        try {
            $canManageAdminFields = Auth::check() && 
                (Auth::user()->roles->contains('name', 'Super Admin') || Auth::user()->roles->contains('name', 'KKDA Admin')) && 
                !Auth::user()->roles->contains('name', 'In-Charge');

            // Validate Input
            $validatedData = $request->validate([
                'custom_id' => [
                    'nullable',
                    'string',
                    'max:255',
                    Rule::unique('works', 'custom_id')->where(function ($query) use ($request) {
                        return $query->where('valuer', $request->input('valuer'));
                    })->ignore($id),
                ],
                'assignment_date' => 'nullable|date',
                'rmls_number' => 'nullable|string|max:255',
                'name_of_applicant' => 'required|string|max:255',
                'number_of_applicants' => 'required|numeric|min:1', // shared rule (was required|string on create / nullable|numeric on edit)
                'bank_name' => 'nullable|string|max:255',
                'bank_branch' => 'nullable|integer|exists:users,id',
                'source' => 'nullable|string|max:255',
                'address_line_1' => 'nullable|string|max:255',
                'pin_code' => 'nullable|string|max:10',
                'police_station' => 'nullable|string|max:255',
                'project_name' => 'nullable|string|max:255',
                'loan_amount_requested' => 'nullable|string|max:255',
                'loan_type' => 'nullable|string|max:255',
                'pdf_1' => 'nullable|file|mimes:pdf|max:5120', // 5MB limit (was max:204800000000000000000000, effectively unlimited)
                'work_type' => ['nullable', Rule::in(['Valuation', 'Fair Rent Valuation', 'Estimate', 'Completion Certificate', 'Vetting'])],
                'valuer' => ['nullable', Rule::exists('valuers', 'code')],
                'status' => ['nullable', Rule::in(['New File', 'Surveying', 'Reporting', 'Checking', 'Printing', 'Completed'])],
                'is_hold' => 'nullable|boolean',
                'payment_status' => ['nullable', Rule::in(['Payment Due', 'Paid'])],
                'delivery_status' => ['nullable', Rule::in(['Delivery Due', 'Delivery Done'])],
                'result' => ['nullable', Rule::in(['Positive', 'Negative', 'Canceled', 'Return'])],
                'remarks' => 'nullable|string',
                'report_submit_date' => 'nullable|date',
                'assignee_surveyor' => 'nullable|integer|exists:users,id',
                'assignee_reporter' => 'nullable|integer|exists:users,id',
                'assignee_checker' => 'nullable|integer|exists:users,id',
                'assignee_delivery' => 'nullable|integer|exists:users,id',
                'actual_value' => 'nullable|numeric|min:0',
                'realised_value' => 'nullable|numeric|min:0',
                'fair_market_value' => 'nullable|numeric|min:0',
            ]);
    
            // Find Work Entry
            $work = Work::findOrFail($id);

            // If valuer changed, assign the next sequence ID for the new valuer
            if (!empty($validatedData['valuer']) && $validatedData['valuer'] !== $work->valuer) {
                $validatedData['custom_id'] = Work::generateNextCustomId($validatedData['valuer']);
            } elseif (empty($work->custom_id) && !empty($validatedData['valuer'])) {
                $validatedData['custom_id'] = Work::generateNextCustomId($validatedData['valuer']);
            } else {
                // Otherwise prevent manual modification of custom_id
                unset($validatedData['custom_id']);
            }

            if (!$canManageAdminFields) {
                unset(
                    $validatedData['result'],
                    $validatedData['status'],
                    $validatedData['is_hold'],
                    $validatedData['payment_status'],
                    $validatedData['delivery_status'],
                    $validatedData['assignee_surveyor'],
                    $validatedData['assignee_reporter'],
                    $validatedData['assignee_checker'],
                    $validatedData['assignee_delivery'],
                    $validatedData['report_submit_date']
                );
            } else {
                $validatedData['is_hold'] = $request->boolean('is_hold');
                if (empty($validatedData['status'])) {
                    $validatedData['status'] = $work->status ?? 'New File';
                }
                if (empty($validatedData['payment_status'])) {
                    $validatedData['payment_status'] = $work->payment_status ?? 'Payment Due';
                }
                if (empty($validatedData['delivery_status'])) {
                    $validatedData['delivery_status'] = $work->delivery_status ?? 'Delivery Due';
                }
            }

            if (empty($validatedData['work_type'])) {
                $validatedData['work_type'] = $work->work_type ?? 'Valuation';
            }

            // Handle PDF Upload
            if ($request->hasFile('pdf_1')) {
                $filePath = $request->file('pdf_1')->store('pdfs', 'public');
                $validatedData['pdf_1'] = $filePath;
            }
    
            // Update Work
            $work->update($validatedData);

            if (($validatedData['status'] ?? null) === 'Reporting') {
                $this->autoAssignRole($work, 'Reporter', 'Reporting', 'assignee_reporter');
            } elseif (($validatedData['status'] ?? null) === 'Checking') {
                $this->autoAssignRole($work, 'Checker', 'Checking', 'assignee_checker');
            }
            $work->save();
    
            return redirect()->route('works.myWorks')->with('success', 'Work updated successfully.');
        } catch (\Exception $e) {
            
            return back()->withInput()->withErrors(['error' => 'An error occurred: ' . $e->getMessage()]);
        }
    }


    public function destroy($id)
    {
        $work = Work::findOrFail($id);
        $work->delete();
        return redirect()->route('works.myWorks')->with('success', 'Work deleted successfully.');
    }

    public function get_work_by_status(Request $request)
        {
            $statuses = $request->input('status', []); // Get the status array from request
        
            // Ensure it's an array (in case a single value is passed)
            if (!is_array($statuses)) {
                $statuses = [$statuses];
            }
        
            $works = Work::whereIn('status', $statuses)->paginate(10);
            
            $usersByRole = $this->getUsersByRole();
            $statusCounts = $this->getStatusCounts();
            $valuers = Valuer::orderBy('code')->get();

            return view('works.index', compact('works','usersByRole', 'statusCounts', 'valuers'));
        }

    // public function get_work_by_status(Request $request)
    //     {
    //         $statuses = $request->input('status', []); // Get the status array from request
        
    //         // Ensure it's an array (in case a single value is passed)
    //         if (!is_array($statuses)) {
    //             $statuses = [$statuses];
    //         }
        
    //         $works = Work::whereIn('status', $statuses)->paginate(10);
            
    //         return view('works.index', compact('works'));
    //     }



    public function incomplete(Request $request)
    {
        // 1. Get the month (default current month)
        $month = $request->input('month', now()->format('Y-m'));
        $parts = explode('-', $month);
        $year = $parts[0] ?? now()->format('Y');
        $monthNum = $parts[1] ?? now()->format('m');

        // 2. Base query for incomplete works for the selected month
        $baseQuery = Work::with([
            'creator', 'surveyor', 'reporter', 'checker', 'deliveryPerson', 'bankBranch'
        ])
        ->where('status', '!=', 'Completed')
        ->whereYear('created_at', $year)
        ->whereMonth('created_at', $monthNum);

        // Apply search if provided
        if ($request->filled('search')) {
            $search = $request->input('search');
            $baseQuery->where(function ($q) use ($search) {
                $q->where('name_of_applicant', 'like', "%{$search}%")
                  ->orWhere('custom_id', 'like', "%{$search}%")
                  ->orWhere('source', 'like', "%{$search}%")
                  ->orWhereHas('bankBranch', function($qb) use ($search) {
                      $qb->where('name', 'like', "%{$search}%");
                  });
            });
        }

        // Filter by Bank Branch if provided
        if ($request->filled('bank_branch')) {
            $baseQuery->where('bank_branch', (int)$request->bank_branch);
        }

        // 3. Calculate Date Boundaries
        $fiveDaysAgo = now()->subDays(5);
        $tenDaysAgo = now()->subDays(10);

        // 4. Get counts for each tab using clones
        $recentCount = (clone $baseQuery)->where('created_at', '>=', $fiveDaysAgo)->count();
        $oldCount = (clone $baseQuery)->where('created_at', '<', $fiveDaysAgo)->where('created_at', '>=', $tenDaysAgo)->count();
        $veryOldCount = (clone $baseQuery)->where('created_at', '<', $tenDaysAgo)->count();

        // 5. Apply the active tab filter
        $tab = $request->input('tab', 'recent');
        if ($tab === 'recent') {
            $baseQuery->where('created_at', '>=', $fiveDaysAgo);
        } elseif ($tab === 'old') {
            $baseQuery->where('created_at', '<', $fiveDaysAgo)->where('created_at', '>=', $tenDaysAgo);
        } elseif ($tab === 'very_old') {
            $baseQuery->where('created_at', '<', $tenDaysAgo);
        }

        // 6. Get the paginated results
        $works = $baseQuery->orderBy('created_at', 'desc')->paginate(10)->withQueryString();

        $usersByRole = $this->getUsersByRole();

        return view('works.incomplete', compact('works', 'month', 'tab', 'recentCount', 'oldCount', 'veryOldCount', 'usersByRole'));
    }

    public function exportIncomplete(Request $request)
    {
        // 1. Get the month (default current month)
        $month = $request->input('month', now()->format('Y-m'));
        $parts = explode('-', $month);
        $year = $parts[0] ?? now()->format('Y');
        $monthNum = $parts[1] ?? now()->format('m');

        // 2. Base query for incomplete works for the selected month
        $query = Work::with([
            'creator', 'surveyor', 'reporter', 'checker', 'deliveryPerson', 'bankBranch', 'relatives', 'inspection', 'report'
        ])
        ->where('status', '!=', 'Completed')
        ->whereYear('created_at', $year)
        ->whereMonth('created_at', $monthNum);

        // Apply search if provided
        if ($request->filled('search')) {
            $search = $request->input('search');
            $query->where(function ($q) use ($search) {
                $q->where('name_of_applicant', 'like', "%{$search}%")
                  ->orWhere('custom_id', 'like', "%{$search}%")
                  ->orWhere('source', 'like', "%{$search}%")
                  ->orWhereHas('bankBranch', function($qb) use ($search) {
                      $qb->where('name', 'like', "%{$search}%");
                  });
            });
        }

        // Filter by Bank Branch if provided
        if ($request->filled('bank_branch')) {
            $query->where('bank_branch', (int)$request->bank_branch);
        }

        // Apply the active tab filter if provided
        $fiveDaysAgo = now()->subDays(5);
        $tenDaysAgo = now()->subDays(10);
        $tab = $request->input('tab', 'recent');
        if ($tab === 'recent') {
            $query->where('created_at', '>=', $fiveDaysAgo);
        } elseif ($tab === 'old') {
            $query->where('created_at', '<', $fiveDaysAgo)->where('created_at', '>=', $tenDaysAgo);
        } elseif ($tab === 'very_old') {
            $query->where('created_at', '<', $tenDaysAgo);
        }

        // cursor() streams the rows into the CSV instead of loading the whole
        // export into memory first.
        $works = $query->orderBy('created_at', 'desc')->cursor();

        return $this->downloadCsvResponse($works, 'incomplete_works_export.csv');
    }

    public function userIncomplete(Request $request)
    {
        $selectedRole = $request->input('role');
        $selectedUserId = $request->input('user_id');
        $selectedStatus = $request->input('status');
        $tab = $request->input('tab', 'all'); // 'all', 'very_old', 'old', 'recent'
        $sort = $request->input('sort', 'oldest_first'); // 'oldest_first' (recent at bottom) or 'newest_first'
        $month = $request->input('month');

        $roles = ['Surveyor', 'Reporter', 'Checker', 'In-Charge', 'Delivery Person', 'Bank Branch'];
        $availableStatuses = ['New File', 'Surveying', 'Reporting', 'Checking', 'Printing'];

        // One user fetch (was 6 per-role queries + 1 whereIn query). The view
        // renders $usersByRole through @json and calls .map() on each role in
        // JS, so each role maps to a plain array of {id, name} objects.
        $allUsers = User::whereHas('roles', function($q) use ($roles) {
            $q->whereIn('name', $roles);
        })->with('roles')->orderBy('name')->get();

        $allStaffUsersFormatted = $allUsers->map(function($u) {
            return [
                'id' => $u->id,
                'name' => $u->name,
                'roles' => $u->roles->pluck('name')->toArray(),
                'roles_text' => $u->roles->pluck('name')->implode(', '),
            ];
        });

        $usersByRole = collect($roles)->mapWithKeys(function ($r) use ($allUsers) {
            return [$r => $allUsers
                ->filter(fn($u) => $u->roles->contains('name', $r))
                ->map(fn($u) => ['id' => $u->id, 'name' => $u->name])
                ->values()
            ];
        });

        $selectedUser = $selectedUserId ? User::with('roles')->find($selectedUserId) : null;

        if ($selectedUser && !$selectedRole) {
            $userRoleNames = $selectedUser->roles->pluck('name')->toArray();
            foreach ($roles as $r) {
                if (in_array($r, $userRoleNames)) {
                    $selectedRole = $r;
                    break;
                }
            }
        }

        $userSummaryList = [];
        if (!$selectedUser) {
            $incompleteWorksRaw = Work::where('status', '!=', 'Completed')
                ->select(['id', 'created_by', 'assignee_surveyor', 'assignee_reporter', 'assignee_checker', 'assignee_delivery', 'bank_branch', 'created_at', 'status'])
                ->get();

            $fiveDaysAgo = now()->subDays(5);
            $tenDaysAgo = now()->subDays(10);

            $userStatsMap = [];
            foreach ($incompleteWorksRaw as $w) {
                $created = $w->created_at;
                $isCritical = $created < $tenDaysAgo;
                $isAging = $created >= $tenDaysAgo && $created < $fiveDaysAgo;
                $isRecent = $created >= $fiveDaysAgo;

                $rolesToUser = [
                    'In-Charge' => $w->created_by,
                    'Surveyor' => $w->assignee_surveyor,
                    'Reporter' => $w->assignee_reporter,
                    'Checker' => $w->assignee_checker,
                    'Delivery Person' => $w->assignee_delivery,
                    'Bank Branch' => $w->bank_branch,
                ];

                foreach ($rolesToUser as $rName => $uId) {
                    if ($uId) {
                        if (!isset($userStatsMap[$uId])) {
                            $userStatsMap[$uId] = [
                                'total' => 0,
                                'critical' => 0,
                                'aging' => 0,
                                'recent' => 0,
                                'roles' => [],
                            ];
                        }
                        $userStatsMap[$uId]['total']++;
                        if ($isCritical) $userStatsMap[$uId]['critical']++;
                        elseif ($isAging) $userStatsMap[$uId]['aging']++;
                        elseif ($isRecent) $userStatsMap[$uId]['recent']++;
                        if (!in_array($rName, $userStatsMap[$uId]['roles'])) {
                            $userStatsMap[$uId]['roles'][] = $rName;
                        }
                    }
                }
            }

            $userIds = array_keys($userStatsMap);
            $usersWithStats = User::whereIn('id', $userIds)->get()->keyBy('id');
            foreach ($userStatsMap as $uId => $stats) {
                if (isset($usersWithStats[$uId])) {
                    $uObj = $usersWithStats[$uId];
                    if (!$selectedRole || in_array($selectedRole, $stats['roles'])) {
                        $userSummaryList[] = [
                            'user' => $uObj,
                            'roles' => $stats['roles'],
                            'total' => $stats['total'],
                            'critical' => $stats['critical'],
                            'aging' => $stats['aging'],
                            'recent' => $stats['recent'],
                        ];
                    }
                }
            }

            usort($userSummaryList, function($a, $b) {
                if ($b['critical'] !== $a['critical']) {
                    return $b['critical'] <=> $a['critical'];
                }
                return $b['total'] <=> $a['total'];
            });
        }

        $baseQuery = Work::with([
            'creator', 'surveyor', 'reporter', 'checker', 'deliveryPerson', 'bankBranch'
        ])->where('status', '!=', 'Completed');

        if ($selectedUser) {
            $uId = $selectedUser->id;
            if ($selectedRole === 'Surveyor') {
                $baseQuery->where('assignee_surveyor', $uId);
            } elseif ($selectedRole === 'Reporter') {
                $baseQuery->where('assignee_reporter', $uId);
            } elseif ($selectedRole === 'Checker') {
                $baseQuery->where('assignee_checker', $uId);
            } elseif ($selectedRole === 'In-Charge') {
                $baseQuery->where('created_by', $uId);
            } elseif ($selectedRole === 'Delivery Person') {
                $baseQuery->where('assignee_delivery', $uId);
            } elseif ($selectedRole === 'Bank Branch') {
                $baseQuery->where('bank_branch', $uId);
            } else {
                $baseQuery->where(function($q) use ($uId) {
                    $q->where('assignee_surveyor', $uId)
                      ->orWhere('assignee_reporter', $uId)
                      ->orWhere('assignee_checker', $uId)
                      ->orWhere('assignee_delivery', $uId)
                      ->orWhere('created_by', $uId)
                      ->orWhere('bank_branch', $uId);
                });
            }
        } elseif ($selectedRole) {
            if ($selectedRole === 'Surveyor') {
                $baseQuery->whereNotNull('assignee_surveyor');
            } elseif ($selectedRole === 'Reporter') {
                $baseQuery->whereNotNull('assignee_reporter');
            } elseif ($selectedRole === 'Checker') {
                $baseQuery->whereNotNull('assignee_checker');
            } elseif ($selectedRole === 'In-Charge') {
                $baseQuery->whereNotNull('created_by');
            } elseif ($selectedRole === 'Delivery Person') {
                $baseQuery->whereNotNull('assignee_delivery');
            } elseif ($selectedRole === 'Bank Branch') {
                $baseQuery->whereNotNull('bank_branch');
            }
        }

        if ($month) {
            $parts = explode('-', $month);
            $year = $parts[0] ?? now()->format('Y');
            $monthNum = $parts[1] ?? now()->format('m');
            $baseQuery->whereYear('created_at', $year)->whereMonth('created_at', $monthNum);
        }

        if ($request->filled('search')) {
            $search = $request->input('search');
            $baseQuery->where(function ($q) use ($search) {
                $q->where('name_of_applicant', 'like', "%{$search}%")
                  ->orWhere('custom_id', 'like', "%{$search}%")
                  ->orWhere('source', 'like', "%{$search}%")
                  ->orWhere('project_name', 'like', "%{$search}%")
                  ->orWhere('remarks', 'like', "%{$search}%")
                  ->orWhereHas('bankBranch', function($qb) use ($search) {
                      $qb->where('name', 'like', "%{$search}%");
                  });
            });
        }

        if ($request->filled('status')) {
            $baseQuery->where('status', $request->status);
        }

        if ($request->filled('bank_branch')) {
            $baseQuery->where('bank_branch', (int)$request->bank_branch);
        }

        $fiveDaysAgo = now()->subDays(5);
        $tenDaysAgo = now()->subDays(10);

        $totalCount = (clone $baseQuery)->count();
        $veryOldCount = (clone $baseQuery)->where('created_at', '<', $tenDaysAgo)->count();
        $oldCount = (clone $baseQuery)->where('created_at', '<', $fiveDaysAgo)->where('created_at', '>=', $tenDaysAgo)->count();
        $recentCount = (clone $baseQuery)->where('created_at', '>=', $fiveDaysAgo)->count();
        $holdCount = (clone $baseQuery)->where('is_hold', 1)->count();

        $stageBreakdown = (clone $baseQuery)
            ->selectRaw('status, count(*) as count')
            ->groupBy('status')
            ->pluck('count', 'status')
            ->toArray();

        if ($tab === 'very_old') {
            $baseQuery->where('created_at', '<', $tenDaysAgo);
        } elseif ($tab === 'old') {
            $baseQuery->where('created_at', '<', $fiveDaysAgo)->where('created_at', '>=', $tenDaysAgo);
        } elseif ($tab === 'recent') {
            $baseQuery->where('created_at', '>=', $fiveDaysAgo);
        }

        // Sorting: default oldest_first (recent tasks at the bottom)
        if ($sort === 'newest_first') {
            $baseQuery->orderBy('created_at', 'desc');
        } else {
            $baseQuery->orderBy('created_at', 'asc');
        }

        $works = $baseQuery->paginate(15)->withQueryString();

        return view('works.user_incomplete', compact(
            'works',
            'roles',
            'usersByRole',
            'allUsers',
            'allStaffUsersFormatted',
            'selectedRole',
            'selectedUser',
            'selectedUserId',
            'selectedStatus',
            'availableStatuses',
            'userSummaryList',
            'tab',
            'sort',
            'month',
            'totalCount',
            'veryOldCount',
            'oldCount',
            'recentCount',
            'holdCount',
            'stageBreakdown'
        ));
    }

    public function exportUserIncomplete(Request $request)
    {
        $selectedRole = $request->input('role');
        $selectedUserId = $request->input('user_id');
        $selectedStatus = $request->input('status');
        $tab = $request->input('tab', 'all');
        $sort = $request->input('sort', 'oldest_first');
        $month = $request->input('month');

        $query = Work::with([
            'creator', 'surveyor', 'reporter', 'checker', 'deliveryPerson', 'bankBranch', 'relatives', 'inspection', 'report'
        ])->where('status', '!=', 'Completed');

        if ($selectedUserId) {
            $uId = (int)$selectedUserId;
            if ($selectedRole === 'Surveyor') {
                $query->where('assignee_surveyor', $uId);
            } elseif ($selectedRole === 'Reporter') {
                $query->where('assignee_reporter', $uId);
            } elseif ($selectedRole === 'Checker') {
                $query->where('assignee_checker', $uId);
            } elseif ($selectedRole === 'In-Charge') {
                $query->where('created_by', $uId);
            } elseif ($selectedRole === 'Delivery Person') {
                $query->where('assignee_delivery', $uId);
            } elseif ($selectedRole === 'Bank Branch') {
                $query->where('bank_branch', $uId);
            } else {
                $query->where(function($q) use ($uId) {
                    $q->where('assignee_surveyor', $uId)
                      ->orWhere('assignee_reporter', $uId)
                      ->orWhere('assignee_checker', $uId)
                      ->orWhere('assignee_delivery', $uId)
                      ->orWhere('created_by', $uId)
                      ->orWhere('bank_branch', $uId);
                });
            }
        } elseif ($selectedRole) {
            if ($selectedRole === 'Surveyor') $query->whereNotNull('assignee_surveyor');
            elseif ($selectedRole === 'Reporter') $query->whereNotNull('assignee_reporter');
            elseif ($selectedRole === 'Checker') $query->whereNotNull('assignee_checker');
            elseif ($selectedRole === 'In-Charge') $query->whereNotNull('created_by');
            elseif ($selectedRole === 'Delivery Person') $query->whereNotNull('assignee_delivery');
            elseif ($selectedRole === 'Bank Branch') $query->whereNotNull('bank_branch');
        }

        if ($request->filled('status')) {
            $query->where('status', $request->status);
        }

        if ($month) {
            $parts = explode('-', $month);
            $year = $parts[0] ?? now()->format('Y');
            $monthNum = $parts[1] ?? now()->format('m');
            $query->whereYear('created_at', $year)->whereMonth('created_at', $monthNum);
        }

        if ($request->filled('search')) {
            $search = $request->input('search');
            $query->where(function ($q) use ($search) {
                $q->where('name_of_applicant', 'like', "%{$search}%")
                  ->orWhere('custom_id', 'like', "%{$search}%")
                  ->orWhere('source', 'like', "%{$search}%")
                  ->orWhere('project_name', 'like', "%{$search}%")
                  ->orWhere('remarks', 'like', "%{$search}%")
                  ->orWhereHas('bankBranch', function($qb) use ($search) {
                      $qb->where('name', 'like', "%{$search}%");
                  });
            });
        }

        if ($request->filled('bank_branch')) {
            $query->where('bank_branch', (int)$request->bank_branch);
        }

        $fiveDaysAgo = now()->subDays(5);
        $tenDaysAgo = now()->subDays(10);

        if ($tab === 'very_old') {
            $query->where('created_at', '<', $tenDaysAgo);
        } elseif ($tab === 'old') {
            $query->where('created_at', '<', $fiveDaysAgo)->where('created_at', '>=', $tenDaysAgo);
        } elseif ($tab === 'recent') {
            $query->where('created_at', '>=', $fiveDaysAgo);
        }

        if ($sort === 'newest_first') {
            $query->orderBy('created_at', 'desc');
        } else {
            $query->orderBy('created_at', 'asc');
        }

        // cursor() streams the rows into the CSV instead of loading the whole
        // export into memory first.
        $works = $query->cursor();

        return $this->downloadCsvResponse($works, 'user_incomplete_works_export.csv');
    }

    public function documentUpload(Request $request, $id)
    {
        try {
            $user = auth()->user();
            // One Bank Branch rule for every work action, matching the four
            // toggle endpoints above: any user holding the Bank Branch role is
            // blocked, even when they hold other roles at the same time.
            if ($this->isBankBranchBlock()) {
                return back()->withInput()->withErrors(['error' => 'You do not have permission to upload reports.']);
            }

            // Validate the uploaded files
            $validatedData = $request->validate([
                'final_report_pdf' => 'nullable|file|mimes:pdf|max:51200',   // 5MB
                'final_report_word' => 'nullable|file|mimes:doc,docx|max:51200', // 5MB
            ]);
    
            // Find the work entry
            $work = Work::findOrFail($id);
    
            // Handle PDF upload
            if ($request->hasFile('final_report_pdf')) {
                $pdfPath = $request->file('final_report_pdf')->store('final_reports/pdf', 'public');
                $validatedData['final_report_pdf'] = $pdfPath;
            }
    
            // Handle Word upload
            if ($request->hasFile('final_report_word')) {
                $wordPath = $request->file('final_report_word')->store('final_reports/word', 'public');
                $validatedData['final_report_word'] = $wordPath;
            }
    
            // Role-based status update
            // NOTE: User has no singular `role` relation; check the many-to-many `roles` instead.
            $userRoleNames = $user->roles->pluck('name');

            if ($userRoleNames->contains('Reporter')) {
                $validatedData['status'] = 'Checking';
            } elseif ($userRoleNames->contains('Checker')) {
                $validatedData['status'] = 'On Delivery';
            }
    
            // Update the work record
            $work->update($validatedData);
    
            return back()->withInput()->with('success', 'Final report files uploaded successfully.');
        } catch (\Exception $e) {
            return back()->withInput()->withErrors(['error' => 'An error occurred: ' . $e->getMessage()]);
        }
    }

    /**
     * Parse storage/app/public/pin_codes.json once into a
     * pincode => [office names] index and keep it in the cache. The key is
     * derived from the file's mtime+size, so a replaced file re-warms itself
     * automatically; a TTL is a backstop. The JSON is re-read and re-parsed
     * per request only when the file actually changes.
     *
     * @return array<int, string[]>
     */
    private function pinCodeIndex(): array
    {
        $jsonPath = storage_path('app/public/pin_codes.json');
        if (!file_exists($jsonPath)) {
            return [];
        }

        $signature = filemtime($jsonPath) . ':' . filesize($jsonPath);
        $cacheKey = 'pin_codes_index:' . md5($signature);

        return Cache::remember($cacheKey, now()->addHour(), function () use ($jsonPath) {
            $content = file_get_contents($jsonPath);
            $index = [];
            foreach (explode("\n", $content) as $line) {
                $line = trim($line);
                if ($line === '') {
                    continue;
                }
                $data = json_decode($line, true);
                if ($data && isset($data['PINCODE'])) {
                    $index[(float) $data['PINCODE']][] = $data['OFFICE NAME'];
                }
            }
            return $index;
        });
    }

    public function getPostOfficeByPincode($pincode)
    {
        try {
            // Load the JSON file
            $jsonPath = storage_path('app/public/pin_codes.json');

            if (!file_exists($jsonPath)) {
                return response()->json(['error' => 'Pincode data not found'], 404);
            }

            // Look up in the parsed+cached index instead of re-reading and
            // re-parsing the whole JSON on every request. Matching, uniqueness
            // and the response shape are unchanged.
            $postOffices = $this->pinCodeIndex()[(float) $pincode] ?? [];

            if (empty($postOffices)) {
                return response()->json(['error' => 'No post office found for this pincode'], 404);
            }

            // Remove duplicates and return unique post offices
            $uniquePostOffices = array_unique($postOffices);

            return response()->json([
                'success' => true,
                'post_offices' => array_values($uniquePostOffices)
            ]);

        } catch (\Exception $e) {
            return response()->json(['error' => 'An error occurred while fetching post office data'], 500);
        }
    }
    




    

    public function updateStatus(Request $request, $id)
    {
        try {
            $work = Work::findOrFail($id);
            $user = auth()->user();
            
            // Check permissions
            $hasPermission = false;
            
            // Super Admin and KKDA Admin can update any work
            if ($user->roles->contains('name', 'Super Admin') || $user->roles->contains('name', 'KKDA Admin')) {
                $hasPermission = true;
            }
            // In-Charge can update works they created
            elseif ($user->roles->contains('name', 'In-Charge') && $work->created_by == $user->id) {
                $hasPermission = true;
            }
            // Reporter can update works assigned to them
            elseif ($user->roles->contains('name', 'Reporter') && $work->assignee_reporter == $user->id) {
                $hasPermission = true;
            }
            // Surveyor can update works assigned to them
            elseif ($user->roles->contains('name', 'Surveyor') && $work->assignee_surveyor == $user->id) {
                $hasPermission = true;
            }
            // Checker can update works assigned to them
            elseif ($user->roles->contains('name', 'Checker') && $work->assignee_checker == $user->id) {
                $hasPermission = true;
            }
            
            if (!$hasPermission) {
                return response()->json([
                    'success' => false,
                    'message' => 'You do not have permission to update the status of this work.'
                ], 403);
            }
            
            $validatedData = $request->validate([
                'status' => ['required', Rule::in(['New File', 'Surveying', 'Reporting', 'Checking', 'Printing', 'Completed'])],
            ]);

            $work->update($validatedData);

            if (($validatedData['status'] ?? null) === 'Reporting') {
                $this->autoAssignRole($work, 'Reporter', 'Reporting', 'assignee_reporter');
            } elseif (($validatedData['status'] ?? null) === 'Checking') {
                $this->autoAssignRole($work, 'Checker', 'Checking', 'assignee_checker');
            }
            $work->save();

            return response()->json([
                'success' => true,
                'message' => 'Status updated successfully',
                'status' => $work->status
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'An error occurred: ' . $e->getMessage()
            ], 500);
        }
    }

    public function advanceStatus(Request $request, $work)
    {
        try {
            $work = $work instanceof Work ? $work : Work::findOrFail($work);
            $user = auth()->user();

            // Same permission check as updateStatus
            $hasPermission = false;
            if ($user->roles->contains('name', 'Super Admin') || $user->roles->contains('name', 'KKDA Admin')) {
                $hasPermission = true;
            } elseif ($user->roles->contains('name', 'In-Charge') && $work->created_by == $user->id) {
                $hasPermission = true;
            } elseif ($user->roles->contains('name', 'Reporter') && $work->assignee_reporter == $user->id) {
                $hasPermission = true;
            } elseif ($user->roles->contains('name', 'Surveyor') && $work->assignee_surveyor == $user->id) {
                $hasPermission = true;
            } elseif ($user->roles->contains('name', 'Checker') && $work->assignee_checker == $user->id) {
                $hasPermission = true;
            }

            if (!$hasPermission) {
                return response()->json([
                    'success' => false,
                    'message' => 'You do not have permission to update the status of this work.'
                ], 403);
            }

            $nextStatus = match ($work->status) {
                'New File' => 'Surveying',
                'Surveying' => 'Reporting',
                'Reporting' => 'Checking',
                'Checking' => 'Printing',
                'Printing' => 'Completed',
                default => null,
            };

            if ($nextStatus === null) {
                return response()->json([
                    'success' => false,
                    'message' => 'Status cannot be advanced further.'
                ], 400);
            }

            $work->update(['status' => $nextStatus]);

            if ($nextStatus === 'Reporting') {
                $this->autoAssignRole($work, 'Reporter', 'Reporting', 'assignee_reporter');
            } elseif ($nextStatus === 'Checking') {
                $this->autoAssignRole($work, 'Checker', 'Checking', 'assignee_checker');
            }
            $work->save();

            return response()->json([
                'success' => true,
                'message' => 'Status advanced to ' . $nextStatus,
                'status' => $work->status
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'An error occurred: ' . $e->getMessage()
            ], 500);
        }
    }

    public function hasWorkPermission(Work $work): bool
    {
        $user = auth()->user();
        if ($user->roles->contains('name', 'Super Admin') || $user->roles->contains('name', 'KKDA Admin')) {
            return true;
        }
        if ($user->roles->contains('name', 'In-Charge') && $work->created_by == $user->id) {
            return true;
        }
        if ($user->roles->contains('name', 'Reporter') && $work->assignee_reporter == $user->id) {
            return true;
        }
        if ($user->roles->contains('name', 'Surveyor') && $work->assignee_surveyor == $user->id) {
            return true;
        }
        if ($user->roles->contains('name', 'Checker') && $work->assignee_checker == $user->id) {
            return true;
        }
        return false;
    }

    /**
     * Bank Branch users may not act on works (the toggle route group they sit
     * in is open, so the controller must check). One rule for all four toggle
     * endpoints: a user who HAS the Bank Branch role is blocked, even when
     * they hold other roles at the same time. The "sole role" variant used to
     * let a Bank Branch + Super Admin pair slip through; that is closed here.
     */
    private function isBankBranchBlock(): bool
    {
        return auth()->user()->roles->contains('name', 'Bank Branch');
    }

    public function startReporting(Work $work)
    {
        if (!$this->hasWorkPermission($work)) {
            return response()->json(['success' => false, 'message' => 'You do not have permission.'], 403);
        }
        if ($work->status !== 'Reporting') {
            return response()->json(['success' => false, 'message' => 'Work must be in Reporting status.'], 400);
        }
        if (!$work->assignee_reporter) {
            return response()->json(['success' => false, 'message' => 'Reporter must be assigned first.'], 400);
        }
        if ($work->reporting_started_at) {
            return response()->json(['success' => false, 'message' => 'Reporting already started.'], 400);
        }
        $work->update(['reporting_started_at' => now()]);
        return response()->json(['success' => true, 'message' => 'Reporting started.']);
    }

    public function endReporting(Work $work)
    {
        if (!$this->hasWorkPermission($work)) {
            return response()->json(['success' => false, 'message' => 'You do not have permission.'], 403);
        }
        if ($work->status !== 'Reporting') {
            return response()->json(['success' => false, 'message' => 'Work must be in Reporting status.'], 400);
        }
        if (!$work->reporting_started_at) {
            return response()->json(['success' => false, 'message' => 'Start Reporting first.'], 400);
        }
        $work->update([
            'reporting_ended_at' => now(),
            'status' => 'Checking',
        ]);
        return response()->json(['success' => true, 'message' => 'Reporting done. Status advanced to Checking.', 'status' => 'Checking']);
    }

    public function startChecking(Work $work)
    {
        if (!$this->hasWorkPermission($work)) {
            return response()->json(['success' => false, 'message' => 'You do not have permission.'], 403);
        }
        if ($work->status !== 'Checking') {
            return response()->json(['success' => false, 'message' => 'Work must be in Checking status.'], 400);
        }
        if (!$work->assignee_checker) {
            return response()->json(['success' => false, 'message' => 'Checker must be assigned first.'], 400);
        }
        if ($work->checking_started_at) {
            return response()->json(['success' => false, 'message' => 'Checking already started.'], 400);
        }
        $work->update(['checking_started_at' => now()]);
        return response()->json(['success' => true, 'message' => 'Checking started.']);
    }

    public function endChecking(Work $work)
    {
        if (!$this->hasWorkPermission($work)) {
            return response()->json(['success' => false, 'message' => 'You do not have permission.'], 403);
        }
        if ($work->status !== 'Checking') {
            return response()->json(['success' => false, 'message' => 'Work must be in Checking status.'], 400);
        }
        if (!$work->checking_started_at) {
            return response()->json(['success' => false, 'message' => 'Start Checking first.'], 400);
        }
        $work->update([
            'checking_ended_at' => now(),
            'status' => 'Printing',
        ]);
        return response()->json(['success' => true, 'message' => 'Checking done. Status advanced to Printing.', 'status' => 'Printing']);
    }

    public function endPrinting(Work $work)
    {
        if (!$this->hasWorkPermission($work)) {
            return response()->json(['success' => false, 'message' => 'You do not have permission.'], 403);
        }
        if ($work->status !== 'Printing') {
            return response()->json(['success' => false, 'message' => 'Work must be in Printing status.'], 400);
        }

        $work->update([
            'status' => 'Completed',
        ]);
        return response()->json(['success' => true, 'message' => 'Printing done. Status advanced to Completed.', 'status' => 'Completed']);
    }

    public function togglePrinted(Request $request, $id)
    {
        try {
            // Check if user is Bank Branch - deny access
            if ($this->isBankBranchBlock()) {
                return response()->json([
                    'success' => false,
                    'message' => 'You do not have permission to update print status.'
                ], 403);
            }
            
            $work = Work::findOrFail($id);
            
            $validatedData = $request->validate([
                'is_printed' => 'required|boolean',
            ]);

            // When print is checked, automatically set report_submit_date to today
            if ($validatedData['is_printed']) {
                $validatedData['report_submit_date'] = now()->toDateString();
            }

            $work->update($validatedData);

            return response()->json([
                'success' => true,
                'message' => 'Print status updated successfully',
                'is_printed' => $work->is_printed
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'An error occurred: ' . $e->getMessage()
            ], 500);
        }
    }

    public function toggleVdn(Request $request, $id)
    {
        try {
            // Check if user is Bank Branch - deny access
            if ($this->isBankBranchBlock()) {
                return response()->json([
                    'success' => false,
                    'message' => 'You do not have permission to update VDN status.'
                ], 403);
            }
            
            $work = Work::findOrFail($id);
            
            $validatedData = $request->validate([
                'is_vdn' => 'required|boolean',
            ]);

            $work->update($validatedData);

            return response()->json([
                'success' => true,
                'message' => 'VDN status updated successfully',
                'is_vdn' => $work->is_vdn
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'An error occurred: ' . $e->getMessage()
            ], 500);
        }
    }

    public function toggleResult(Request $request, Work $work)
    {
        try {
            if ($this->isBankBranchBlock()) {
                return response()->json([
                    'success' => false,
                    'message' => 'You do not have permission to update the result.'
                ], 403);
            }
            
            $validatedData = $request->validate([
                'result' => 'required|string|in:Hold,Negative,Positive,null',
                'remarks' => 'nullable|string'
            ]);

            $newResult = $validatedData['result'] === 'null' ? null : $validatedData['result'];
            
            $work->result = $newResult;
            if ($request->filled('remarks')) {
                $work->remarks = $validatedData['remarks'];
            }
            
            $work->save();

            return response()->json([
                'success' => true,
                'message' => 'Result updated successfully',
                'result' => $work->result
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'An error occurred: ' . $e->getMessage()
            ], 500);
        }
    }

    public function toggleHold(Request $request, Work $work)
    {
        try {
            if ($this->isBankBranchBlock()) {
                return response()->json([
                    'success' => false,
                    'message' => 'You do not have permission to update hold status.'
                ], 403);
            }
            
            $validatedData = $request->validate([
                'is_hold' => 'nullable|boolean',
                'remarks' => 'nullable|string'
            ]);

            $newHold = $request->has('is_hold') ? (bool)$validatedData['is_hold'] : !$work->is_hold;
            
            $work->is_hold = $newHold;
            if ($request->filled('remarks')) {
                $work->remarks = $validatedData['remarks'];
            }
            
            $work->save();

            return response()->json([
                'success' => true,
                'message' => $work->is_hold ? 'Work placed on Hold successfully' : 'Work released from Hold successfully',
                'is_hold' => (bool)$work->is_hold
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'An error occurred: ' . $e->getMessage()
            ], 500);
        }
    }

    public function holdWorks(Request $request)
    {
        $user = auth()->user();
        $userId = $user->id;
        $isSuperOrKkda = $user->roles->contains('name', 'Super Admin') || $user->roles->contains('name', 'KKDA Admin');

        $query = Work::with([
            'creator', 
            'surveyor', 
            'reporter', 
            'checker', 
            'deliveryPerson', 
            'bankBranch', 
            'relatives', 
            'inspection', 
            'report'
        ])->where('is_hold', 1)->orderBy('created_at', 'desc');

        // KKDA Admin and Super Admin can see all works there.
        // Other roles can see hold works where they are assigned.
        if (!$isSuperOrKkda) {
            if ($user->roles->contains('name', 'Bank Branch')) {
                $query->where('bank_branch', $userId);
            } else {
                $query->where(function($q) use ($userId) {
                    $q->where('created_by', $userId)
                      ->orWhere('assignee_surveyor', $userId)
                      ->orWhere('assignee_reporter', $userId)
                      ->orWhere('assignee_checker', $userId)
                      ->orWhere('assignee_delivery', $userId);
                });
            }
        }

        // Apply filters
        $query = $this->applyFilters($query, $request);

        $works = $query->paginate(10)->withQueryString();

        $usersByRole = $this->getUsersByRole();
        $statusCounts = $this->getStatusCounts();

        // Get result counts for navigation buttons
        $resultCountsQuery = Work::selectRaw('result, COUNT(*) as count')
            ->where('is_hold', 1)
            ->whereNotNull('result');
        if (!$isSuperOrKkda) {
            if ($user->roles->contains('name', 'Bank Branch')) {
                $resultCountsQuery->where('bank_branch', $userId);
            } else {
                $resultCountsQuery->where(function($q) use ($userId) {
                    $q->where('created_by', $userId)
                      ->orWhere('assignee_surveyor', $userId)
                      ->orWhere('assignee_reporter', $userId)
                      ->orWhere('assignee_checker', $userId)
                      ->orWhere('assignee_delivery', $userId);
                });
            }
        }
        $resultCounts = $resultCountsQuery->groupBy('result')->pluck('count', 'result')->toArray();

        $pendingPrintQuery = Work::where('is_hold', 1)->whereNotNull('checking_ended_at')->where('is_printed', 0);
        if (!$isSuperOrKkda) {
            if ($user->roles->contains('name', 'Bank Branch')) {
                $pendingPrintQuery->where('bank_branch', $userId);
            } else {
                $pendingPrintQuery->where(function($q) use ($userId) {
                    $q->where('created_by', $userId)
                      ->orWhere('assignee_surveyor', $userId)
                      ->orWhere('assignee_reporter', $userId)
                      ->orWhere('assignee_checker', $userId)
                      ->orWhere('assignee_delivery', $userId);
                });
            }
        }
        $pendingPrintCount = $pendingPrintQuery->count();

        $holdCount = $isSuperOrKkda
            ? Work::where('is_hold', 1)->count()
            : Work::where('is_hold', 1)->where(function($q) use ($userId, $user) {
                if ($user->roles->contains('name', 'Bank Branch')) {
                    $q->where('bank_branch', $userId);
                } else {
                    $q->where('created_by', $userId)
                      ->orWhere('assignee_surveyor', $userId)
                      ->orWhere('assignee_reporter', $userId)
                      ->orWhere('assignee_checker', $userId)
                      ->orWhere('assignee_delivery', $userId);
                }
            })->count();

        $pageTitle = $isSuperOrKkda ? 'All Hold Works' : 'My Assigned Hold Works';
        $valuers = Valuer::orderBy('code')->get();

        return view('works.index', compact('works', 'usersByRole', 'statusCounts', 'resultCounts', 'pendingPrintCount', 'holdCount', 'pageTitle', 'valuers'));
    }

    private function autoAssignRole($work, $roleName, $status, $assigneeColumn)
    {
        // Only assign if currently null
        if (!empty($work->{$assigneeColumn})) {
            return;
        }

        // Get all users with the given role who are allowed to login
        $users = User::whereHas('roles', function($q) use ($roleName) {
            $q->where('name', $roleName);
        })->whereHas('userRoleRelations', function($q) {
            $q->where('can_login', 1);
        })->get();

        if ($users->isEmpty()) {
            return; // No users found with this role
        }

        $minLoad = PHP_INT_MAX;
        $selectedUserId = null;

        foreach ($users as $user) {
            // Count active work items assigned to this user that are currently in this specific stage
            $load = Work::where($assigneeColumn, $user->id)
                        ->where('status', $status)
                        ->count();
                        
            if ($load < $minLoad) {
                $minLoad = $load;
                $selectedUserId = $user->id;
            }
        }

        if ($selectedUserId) {
            $work->{$assigneeColumn} = $selectedUserId;
        }
    }

    public function dashboard(Request $request)
    {
        $now = \Carbon\Carbon::now();
        
        // 1. Total Work Volume (This month vs Last month)
        $thisMonthCount = Work::whereMonth('assignment_date', $now->month)
                               ->whereYear('assignment_date', $now->year)->count();
        $lastMonthCount = Work::whereMonth('assignment_date', $now->copy()->subMonth()->month)
                               ->whereYear('assignment_date', $now->copy()->subMonth()->year)->count();
        
        $volumeTrend = $lastMonthCount > 0 
            ? round((($thisMonthCount - $lastMonthCount) / $lastMonthCount) * 100, 1) 
            : ($thisMonthCount > 0 ? 100 : 0);

        // 2. Financial Overview (This month)
        $invoicedThisMonth = Work::whereMonth('billing_done_at', $now->month)
                                 ->whereYear('billing_done_at', $now->year)
                                 ->sum('invoice_amount');
        
        $pendingPaymentCount = Work::where('payment_status', 'Pending')->count();

        // 3. Operational Efficiency
        // reporting/checking_duration_minutes are computed accessors, so the
        // average still runs in PHP; select only the timestamp columns they need
        // instead of hydrating every work row for the whole table.
        $avgReporting = Work::whereNotNull('reporting_started_at')
                            ->whereNotNull('reporting_ended_at')
                            ->select('reporting_started_at', 'reporting_ended_at')
                            ->get()
                            ->avg('reporting_duration_minutes') ?? 0;

        $avgChecking = Work::whereNotNull('checking_started_at')
                           ->whereNotNull('checking_ended_at')
                           ->select('checking_started_at', 'checking_ended_at')
                           ->get()
                           ->avg('checking_duration_minutes') ?? 0;
                           
        $avgTurnaroundHours = round(($avgReporting + $avgChecking) / 60, 1);

        // 4. Pending Deliverables
        // A deliverable is still outstanding if delivery is not yet done
        // (status 'Delivery Due') OR the report has not been printed. The OR is
        // grouped in a closure so it can't leak into other where clauses. (The
        // old code tested delivery_status = 'Pending', a value that does not
        // exist in the enum, so that branch was dead.)
        $pendingDeliverables = Work::where(function ($q) {
            $q->where('delivery_status', 'Delivery Due')
              ->orWhere('is_printed', false);
        })->count();

        // 5. Work Inflow Trend (Last 6 months)
        $months = [];
        $inflowData = [];
        for ($i = 5; $i >= 0; $i--) {
            $month = $now->copy()->subMonths($i);
            $months[] = $month->format('M Y');
            $inflowData[] = Work::whereMonth('assignment_date', $month->month)
                                ->whereYear('assignment_date', $month->year)
                                ->count();
        }

        // 6. Status Distribution
        $statusDistribution = Work::selectRaw('status, COUNT(*) as count')
                                  ->groupBy('status')
                                  ->pluck('count', 'status')
                                  ->toArray();

        // 7. Top Bank Branches
        $topBranchesRaw = Work::select('bank_branch', \Illuminate\Support\Facades\DB::raw('COUNT(*) as count'))
                           ->whereNotNull('bank_branch')
                           ->groupBy('bank_branch')
                           ->orderByDesc('count')
                           ->limit(5)
                           ->with('bankBranch')
                           ->get();
                           
        $topBranches = [];
        foreach ($topBranchesRaw as $item) {
            $name = $item->bankBranch ? $item->bankBranch->name : 'Unknown';
            $topBranches[$name] = $item->count;
        }

        // 8. Property Types Evaluated
        $propertyTypes = \App\Models\Inspection::select('property_type', \Illuminate\Support\Facades\DB::raw('COUNT(*) as count'))
                                              ->whereNotNull('property_type')
                                              ->groupBy('property_type')
                                              ->pluck('count', 'property_type')
                                              ->toArray();

        return view('works.dashboard', compact(
            'thisMonthCount',
            'volumeTrend',
            'invoicedThisMonth',
            'pendingPaymentCount',
            'avgTurnaroundHours',
            'pendingDeliverables',
            'months',
            'inflowData',
            'statusDistribution',
            'topBranches',
            'propertyTypes'
        ));
    }
}
