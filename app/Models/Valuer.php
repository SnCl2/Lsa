<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Valuer extends Model
{
    public const FORMAT_KKDA_TALLY = 'kkda_tally';
    public const FORMAT_KKDA_DETAILED = 'kkda_detailed';
    public const FORMAT_NABENDU_NON_GST = 'nabendu_non_gst';
    public const FORMAT_ARUN_GST_TABLE = 'arun_gst_table';

    public const FORMATS = [
        self::FORMAT_KKDA_TALLY => 'Format 1: KKDA Tally Tax Invoice (Sl/Qty + Tax Summary)',
        self::FORMAT_KKDA_DETAILED => 'Format 2: KKDA Detailed Tax Invoice (Bill Details, No Sl/Qty)',
        self::FORMAT_NABENDU_NON_GST => 'Format 3: Non-GST Invoice (Nabendu Dey Style)',
        self::FORMAT_ARUN_GST_TABLE => 'Format 4: GST Table Invoice (Arun Gangopadhyay Style)',
    ];

    public const NUMBER_FORMAT_FY = 'prefix_fy_seq';
    public const NUMBER_FORMAT_MONTH = 'prefix_month_seq';

    public const NUMBER_FORMATS = [
        self::NUMBER_FORMAT_FY => 'PREFIX/YY-YY/0001 (Financial Year, e.g. KKDA/26-27/0192)',
        self::NUMBER_FORMAT_MONTH => 'PREFIX/MON/0001 (Month, e.g. ND/DEC/0005)',
    ];

    protected $fillable = [
        'code',
        'name',
        'invoice_format',
        'invoice_number_format',
        'is_active',
        'company_name',
        'address_line',
        'gstin',
        'pan',
        'state_name',
        'state_code',
        'contact_numbers',
        'emails',
        'logo_path',
        'signature_path',
        'qr_image_path',
        'upi_id',
        'upi_payee_name',
        'bank_account_holder',
        'bank_name',
        'bank_account_number',
        'bank_branch_ifsc',
        'swift_or_vendor_id',
        'invoice_prefix',
        'invoice_padding',
        'default_sac_code',
        'default_gst_rate',
        'default_taxable_amount',
        'default_particulars_prefix',
        'jurisdiction_text',
        'footer_note',
        'terms_and_conditions',
    ];

    protected $casts = [
        'is_active' => 'boolean',
        'invoice_padding' => 'integer',
        'default_gst_rate' => 'decimal:2',
        'default_taxable_amount' => 'decimal:2',
    ];

    public function invoices()
    {
        return $this->hasMany(Invoice::class);
    }

    public static function findByCodeOrFirst(?string $code): self
    {
        if ($code !== null && $code !== '') {
            $found = static::where('code', strtolower(trim($code)))->first();
            if ($found) {
                return $found;
            }
        }

        return static::orderBy('id')->first() ?? static::create([
            'code' => 'a',
            'name' => 'Valuer A',
            'invoice_format' => self::FORMAT_KKDA_TALLY,
            'invoice_number_format' => self::NUMBER_FORMAT_FY,
            'is_active' => true,
            'company_name' => 'KOUSHIK KUMAR DAS',
            'state_name' => 'West Bengal',
            'state_code' => '19',
            'invoice_prefix' => 'KKDA',
            'invoice_padding' => 4,
            'default_sac_code' => '998331',
            'default_gst_rate' => 18.00,
            'default_taxable_amount' => 3000.00,
            'default_particulars_prefix' => 'VALUATION FEES',
            'jurisdiction_text' => 'SUBJECT TO KOLKATA JURISDICTION',
            'footer_note' => 'This is a Computer Generated Invoice',
        ]);
    }

    public function isNonGst(): bool
    {
        return $this->invoice_format === self::FORMAT_NABENDU_NON_GST;
    }
}
