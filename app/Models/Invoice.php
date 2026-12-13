<?php

namespace App\Models;

use Carbon\Carbon;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;

class Invoice extends Model
{
    protected $fillable = [
        'valuer_id',
        'valuer_code',
        'invoice_format',
        'invoice_number',
        'invoice_date',
        'reference_no_date',
        'other_references',
        'buyers_order_no',
        'buyers_order_date',
        'buyer_name',
        'buyer_address',
        'buyer_phone',
        'buyer_gstin',
        'buyer_pan',
        'buyer_state_name',
        'buyer_state_code',
        'taxable_value',
        'gst_rate',
        'cgst_rate',
        'cgst_amount',
        'sgst_rate',
        'sgst_amount',
        'igst_rate',
        'igst_amount',
        'total_tax_amount',
        'total_amount',
        'payment_status',
        'company_snapshot',
        'created_by',
    ];

    protected $casts = [
        'invoice_date' => 'date',
        'buyers_order_date' => 'date',
        'taxable_value' => 'decimal:2',
        'gst_rate' => 'decimal:2',
        'cgst_rate' => 'decimal:2',
        'cgst_amount' => 'decimal:2',
        'sgst_rate' => 'decimal:2',
        'sgst_amount' => 'decimal:2',
        'igst_rate' => 'decimal:2',
        'igst_amount' => 'decimal:2',
        'total_tax_amount' => 'decimal:2',
        'total_amount' => 'decimal:2',
        'company_snapshot' => 'array',
    ];

    public function valuer()
    {
        return $this->belongsTo(Valuer::class);
    }

    public function items()
    {
        return $this->hasMany(InvoiceItem::class)->orderBy('sl_no');
    }

    public function works()
    {
        return $this->hasMany(Work::class);
    }

    public function creator()
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    /**
     * Generate next sequential invoice number using the Valuer's (or CompanySetting's)
     * prefix, numbering pattern (FY or Month), and zero padding across `invoices` & `works`.
     */
    public static function generateNextNumber($setting = null, ?Carbon $date = null): string
    {
        $setting = $setting ?: Valuer::findByCodeOrFirst(null);
        $date = $date ?: now();

        $prefix = trim((string) ($setting->invoice_prefix ?: 'KKDA'));
        $padding = max(1, (int) ($setting->invoice_padding ?: 4));
        $numberFormat = $setting->invoice_number_format ?? Valuer::NUMBER_FORMAT_FY;

        if ($numberFormat === Valuer::NUMBER_FORMAT_MONTH) {
            $period = strtoupper($date->format('M'));
        } else {
            $fyStartYear = $date->month >= 4 ? $date->year : $date->year - 1;
            $period = substr((string) $fyStartYear, -2) . '-' . substr((string) ($fyStartYear + 1), -2);
        }

        $seriesPrefix = $prefix . '/' . $period . '/';

        $fromInvoices = DB::table('invoices')
            ->where('invoice_number', 'like', $seriesPrefix . '%')
            ->pluck('invoice_number');

        $fromWorks = DB::table('works')
            ->where('invoice_number', 'like', $seriesPrefix . '%')
            ->pluck('invoice_number');

        $maxSeq = 0;
        foreach ($fromInvoices->concat($fromWorks) as $num) {
            $suffix = substr($num, strlen($seriesPrefix));
            if ($suffix !== '' && ctype_digit($suffix)) {
                $val = (int) $suffix;
                if ($val > $maxSeq) {
                    $maxSeq = $val;
                }
            }
        }

        return $seriesPrefix . str_pad((string) ($maxSeq + 1), $padding, '0', STR_PAD_LEFT);
    }
}
