<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use App\Models\Work;

class Report extends Model
{
    use HasFactory;

    protected $table = 'reports';

    protected $fillable = [
        'work_id',
        'data',
    ];

    // `data` holds the report as a raw JSON string (see ReportController store/
    // update: `$report->data = $validatedData['report_data']`, and the views,
    // which JSON.parse `$report->data`). Keep it a plain string attribute — no
    // cast. (The old `report_data => array` cast pointed at a column that does
    // not exist.)

    /**
     * Define relationship with Work model.
     */
    public function work()
    {
        return $this->belongsTo(Work::class);
    }
}
