<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class CompanySetting extends Model
{
    protected $fillable = [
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
        'default_particulars_prefix',
        'jurisdiction_text',
        'footer_note',
    ];

    protected $casts = [
        'invoice_padding' => 'integer',
        'default_gst_rate' => 'decimal:2',
    ];

    /**
     * Return the active company settings row, creating a default row if none exists.
     */
    public static function current(): self
    {
        return static::first() ?? static::create([
            'company_name' => 'KOUSHIK KUMAR DAS',
            'state_name' => 'West Bengal',
            'state_code' => '19',
            'invoice_prefix' => 'KKDA',
            'invoice_padding' => 4,
            'default_sac_code' => '998331',
            'default_gst_rate' => 18.00,
            'default_particulars_prefix' => 'VALUATION FEES',
            'jurisdiction_text' => 'SUBJECT TO KOLKATA JURISDICTION',
            'footer_note' => 'This is a Computer Generated Invoice',
        ]);
    }
}
