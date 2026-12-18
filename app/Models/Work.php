<?php

namespace App\Models;

use Carbon\CarbonInterface;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\QueryException;
use App\Models\User;
use App\Models\Relative;
use App\Models\Inspection;
use App\Models\Document;

class Work extends Model
{
    use HasFactory;

    protected $table = 'works';

    protected $fillable = [
        // Work Information
        'custom_id',
        'assignment_date',
        'rmls_number',
        
        // Applicant Information
        'created_by',
        'name_of_applicant',
        'number_of_applicants',

        // Bank Details
        'bank_name',
        'bank_branch',

        // Address Details
        'source',
        'address_line_1',
        'pin_code',
        'police_station',

        // Loan Details
        'project_name',
        'loan_amount_requested',
        'loan_type',

        // File Uploads
        'pdf_1',
        'final_report_pdf', // New column
        'final_report_word', // New column

        // Assigned Users
        'assignee_surveyor',
        'assignee_reporter',
        'assignee_checker',
        'assignee_delivery',

        // Status & Payment
        'status',
        'is_hold',
        'work_type',
        'valuer',
        'payment_status',
        'delivery_status',
        // Result & Remarks
        'result',
        'remarks',
        // Print Status
        'is_printed',
        'report_submit_date',
        // Reporting & Checking Time Tracking
        'reporting_started_at',
        'reporting_ended_at',
        'checking_started_at',
        'checking_ended_at',
        // VDN Status
        'is_vdn',
        // Billing
        'is_billing_done',
        'billing_done_at',
        'billing_done_by',
        'invoice_number',
        'invoice_date',
        'invoice_amount',
        'amount_without_gst',
        'gst_amount',
        'invoice_id',
        'actual_value',
        'realised_value',
        'fair_market_value',
    ];

    protected $casts = [
        'assignment_date' => 'date',
        'created_at' => 'datetime',
        'updated_at' => 'datetime',
        'is_printed' => 'boolean',
        'is_hold' => 'boolean',
        'is_vdn' => 'boolean',
        'is_billing_done' => 'boolean',
        'billing_done_at' => 'datetime',
        'invoice_date' => 'date',
        'actual_value' => 'decimal:2',
        'realised_value' => 'decimal:2',
        'fair_market_value' => 'decimal:2',
        'report_submit_date' => 'date',
        'reporting_started_at' => 'datetime',
        'reporting_ended_at' => 'datetime',
        'checking_started_at' => 'datetime',
        'checking_ended_at' => 'datetime',
        'invoice_amount' => 'decimal:2',
        'amount_without_gst' => 'decimal:2',
        'gst_amount' => 'decimal:2',
    ];

    public static function generateNextCustomId($valuer, ?CarbonInterface $now = null)
    {
        $now = $now ?? now();
        $prefix = strtoupper($now->format('M')); // e.g., NOV, DEC

        // Continue sequence across months within the active financial year (Apr 1 - Mar 31)
        // and reset only at the start of a new financial year in April.
        $fyStartYear = $now->month >= 4 ? $now->year : $now->year - 1;
        $fyStart = $now->copy()->setDate($fyStartYear, 4, 1)->startOfDay();
        $fyEnd = $fyStart->copy()->addYear();

        $customIds = static::where('valuer', $valuer)
            ->whereNotNull('custom_id')
            ->where('custom_id', 'like', '%-%')
            ->where('created_at', '>=', $fyStart)
            ->where('created_at', '<', $fyEnd)
            ->pluck('custom_id');

        $maxNumber = 0;
        foreach ($customIds as $customId) {
            if (preg_match('/^[A-Z]{3}-(\d+)$/', $customId, $matches)) {
                $num = (int) $matches[1];
                if ($num > $maxNumber) {
                    $maxNumber = $num;
                }
            }
        }

        $nextNumber = ($maxNumber > 0) ? ($maxNumber + 1) : 1;

        return $prefix . '-' . str_pad((string) $nextNumber, 2, '0', STR_PAD_LEFT);
    }

    /**
     * Persist the work, retrying if a concurrent write claims the same (valuer, custom_id).
     */
    public function saveWithUniqueCustomId(int $maxAttempts = 5): bool
    {
        $originalCustomId = $this->exists ? $this->getOriginal('custom_id') : null;
        $shouldRetryCustomId = !empty($this->valuer) && ($this->isDirty('valuer') || empty($originalCustomId));

        for ($attempt = 1; $attempt <= $maxAttempts; $attempt++) {
            try {
                return $this->save();
            } catch (QueryException $e) {
                $isUniqueViolation = str_contains($e->getMessage(), 'works_valuer_custom_id_unique')
                    || str_contains($e->getMessage(), 'UNIQUE constraint failed: works.valuer, works.custom_id')
                    || ($e->errorInfo[1] ?? null) === 1062;

                if (!$shouldRetryCustomId || !$isUniqueViolation || $attempt === $maxAttempts) {
                    throw $e;
                }

                // Reset custom_id so the creating/updating hook computes the next available ID.
                $this->custom_id = $originalCustomId;
            }
        }

        return false;
    }

    /**
     * Boot function from Laravel.
     */
    protected static function boot()
    {
        parent::boot();

        static::creating(function ($work) {
            if (empty($work->custom_id) && !empty($work->valuer)) {
                $work->custom_id = static::generateNextCustomId($work->valuer);
            }
        });

        static::updating(function ($work) {
            if ($work->isDirty('valuer') && !empty($work->valuer) && !$work->isDirty('custom_id')) {
                $work->custom_id = static::generateNextCustomId($work->valuer);
            } elseif (empty($work->custom_id) && !empty($work->valuer) && !$work->isDirty('custom_id')) {
                $work->custom_id = static::generateNextCustomId($work->valuer);
            }
        });
    }

    /**
     * Relationships with User Model
     */
    public function surveyor()
    {
        return $this->belongsTo(User::class, 'assignee_surveyor');
    }

    public function reporter()
    {
        return $this->belongsTo(User::class, 'assignee_reporter');
    }

    public function checker()
    {
        return $this->belongsTo(User::class, 'assignee_checker');
    }

    public function deliveryPerson()
    {
        return $this->belongsTo(User::class, 'assignee_delivery');
    }

    public function bankBranch()
    {
        return $this->belongsTo(User::class, 'bank_branch');
    }

    public function creator()
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function billingDoneBy()
    {
        return $this->belongsTo(User::class, 'billing_done_by');
    }

    public function invoice()
    {
        return $this->belongsTo(Invoice::class);
    }

    public function relatives()
    {
        return $this->hasMany(Relative::class);
    }

    public function inspection()
    {
        return $this->hasOne(Inspection::class);
    }
    public function report()
    {
        return $this->hasOne(Report::class);
    }

    public function documents()
    {
        return $this->hasMany(Document::class);
    }

    public function project()
    {
        return $this->belongsTo(ProjectName::class, 'project_name', 'name');
    }

    public function bank()
    {
        return $this->belongsTo(BankName::class, 'bank_name', 'name');
    }

    public function sourceModel()
    {
        return $this->belongsTo(Source::class, 'source', 'name');
    }


    /**
     * Get reporting duration in minutes (null if incomplete).
     */
    public function getReportingDurationMinutesAttribute(): ?int
    {
        if ($this->reporting_started_at && $this->reporting_ended_at) {
            return (int) $this->reporting_started_at->diffInMinutes($this->reporting_ended_at);
        }
        return null;
    }

    /**
     * Get checking duration in minutes (null if incomplete).
     */
    public function getCheckingDurationMinutesAttribute(): ?int
    {
        if ($this->checking_started_at && $this->checking_ended_at) {
            return (int) $this->checking_started_at->diffInMinutes($this->checking_ended_at);
        }
        return null;
    }
}
