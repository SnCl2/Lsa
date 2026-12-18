<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class InvoiceItem extends Model
{
    protected $fillable = [
        'invoice_id',
        'work_id',
        'work_type',
        'particulars_heading',
        'sl_no',
        'particulars',
        'hsn_sac',
        'gst_rate',
        'quantity',
        'rate',
        'per',
        'taxable_amount',
        'cgst_amount',
        'sgst_amount',
        'igst_amount',
        'total_amount',
    ];

    protected $casts = [
        'sl_no' => 'integer',
        'gst_rate' => 'decimal:2',
        'rate' => 'decimal:2',
        'taxable_amount' => 'decimal:2',
        'cgst_amount' => 'decimal:2',
        'sgst_amount' => 'decimal:2',
        'igst_amount' => 'decimal:2',
        'total_amount' => 'decimal:2',
    ];

    public function invoice()
    {
        return $this->belongsTo(Invoice::class);
    }

    public function work()
    {
        return $this->belongsTo(Work::class);
    }
}
