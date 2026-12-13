<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('valuers', function (Blueprint $table) {
            $table->id();
            $table->string('code', 50)->unique();
            $table->string('name');
            $table->string('invoice_format', 50)->default('kkda_tally');
            $table->string('invoice_number_format', 50)->default('prefix_fy_seq');
            $table->boolean('is_active')->default(true);

            // Supplier / Valuer Profile
            $table->string('company_name');
            $table->text('address_line')->nullable();
            $table->string('gstin', 30)->nullable();
            $table->string('pan', 20)->nullable();
            $table->string('state_name', 100)->nullable();
            $table->string('state_code', 10)->nullable();
            $table->string('contact_numbers')->nullable();
            $table->string('emails')->nullable();

            // Branding & QR
            $table->string('logo_path')->nullable();
            $table->string('signature_path')->nullable();
            $table->string('qr_image_path')->nullable();
            $table->string('upi_id', 150)->nullable();
            $table->string('upi_payee_name', 150)->nullable();

            // Bank Details
            $table->string('bank_account_holder')->nullable();
            $table->string('bank_name')->nullable();
            $table->string('bank_account_number', 100)->nullable();
            $table->string('bank_branch_ifsc')->nullable();
            $table->string('swift_or_vendor_id')->nullable();

            // Invoice Defaults
            $table->string('invoice_prefix', 30)->default('KKDA');
            $table->unsignedTinyInteger('invoice_padding')->default(4);
            $table->string('default_sac_code', 30)->nullable()->default('998331');
            $table->decimal('default_gst_rate', 5, 2)->default(18.00);
            $table->decimal('default_taxable_amount', 12, 2)->default(3000.00);
            $table->string('default_particulars_prefix')->default('VALUATION FEES');
            $table->string('jurisdiction_text')->nullable()->default('SUBJECT TO KOLKATA JURISDICTION');
            $table->string('footer_note')->nullable()->default('This is a Computer Generated Invoice');
            $table->text('terms_and_conditions')->nullable();
            $table->timestamps();
        });

        // Seed default valuers A-D, migrating existing company_settings into Valuer A
        $existing = Schema::hasTable('company_settings')
            ? DB::table('company_settings')->first()
            : null;

        $now = now();
        DB::table('valuers')->insert([
            [
                'code' => 'a',
                'name' => 'Valuer A (KKDA)',
                'invoice_format' => 'kkda_tally',
                'invoice_number_format' => 'prefix_fy_seq',
                'is_active' => true,
                'company_name' => $existing->company_name ?? 'KOUSHIK KUMAR DAS',
                'address_line' => $existing->address_line ?? "20/1, CHETLA HAT ROAD\nALIPORE, KOLKATA",
                'gstin' => $existing->gstin ?? null,
                'pan' => $existing->pan ?? null,
                'state_name' => $existing->state_name ?? 'West Bengal',
                'state_code' => $existing->state_code ?? '19',
                'contact_numbers' => $existing->contact_numbers ?? null,
                'emails' => $existing->emails ?? null,
                'logo_path' => $existing->logo_path ?? null,
                'signature_path' => $existing->signature_path ?? null,
                'qr_image_path' => $existing->qr_image_path ?? null,
                'upi_id' => $existing->upi_id ?? null,
                'upi_payee_name' => $existing->upi_payee_name ?? null,
                'bank_account_holder' => $existing->bank_account_holder ?? null,
                'bank_name' => $existing->bank_name ?? null,
                'bank_account_number' => $existing->bank_account_number ?? null,
                'bank_branch_ifsc' => $existing->bank_branch_ifsc ?? null,
                'swift_or_vendor_id' => $existing->swift_or_vendor_id ?? null,
                'invoice_prefix' => $existing->invoice_prefix ?? 'KKDA',
                'invoice_padding' => $existing->invoice_padding ?? 4,
                'default_sac_code' => $existing->default_sac_code ?? '998331',
                'default_gst_rate' => $existing->default_gst_rate ?? 18.00,
                'default_taxable_amount' => 3000.00,
                'default_particulars_prefix' => $existing->default_particulars_prefix ?? 'VALUATION FEES',
                'jurisdiction_text' => $existing->jurisdiction_text ?? 'SUBJECT TO KOLKATA JURISDICTION',
                'footer_note' => $existing->footer_note ?? 'This is a Computer Generated Invoice',
                'terms_and_conditions' => null,
                'created_at' => $now,
                'updated_at' => $now,
            ],
            [
                'code' => 'b',
                'name' => 'Valuer B (Nabendu Dey)',
                'invoice_format' => 'nabendu_non_gst',
                'invoice_number_format' => 'prefix_month_seq',
                'is_active' => true,
                'company_name' => 'NABENDU DEY',
                'address_line' => '73, ASHUTOSH MUKHERJEE ROAD, COLLEGE PARA, SILIGURI-1',
                'gstin' => null,
                'pan' => 'ADRPD7213N',
                'state_name' => 'West Bengal',
                'state_code' => '19',
                'contact_numbers' => '9832011433',
                'emails' => 'nabendudey12@gmail.com',
                'logo_path' => null,
                'signature_path' => null,
                'qr_image_path' => null,
                'upi_id' => null,
                'upi_payee_name' => null,
                'bank_account_holder' => 'NABENDU DEY',
                'bank_name' => 'STATE BANK OF INDIA',
                'bank_account_number' => '42283576192',
                'bank_branch_ifsc' => 'COURT BRANCH, SILIGURI | SBIN0007206',
                'swift_or_vendor_id' => 'NABE6771125',
                'invoice_prefix' => 'ND',
                'invoice_padding' => 4,
                'default_sac_code' => '998331',
                'default_gst_rate' => 0.00,
                'default_taxable_amount' => 3000.00,
                'default_particulars_prefix' => 'Property Valuation Fees of',
                'jurisdiction_text' => 'Subject to our home Jurisdiction.',
                'footer_note' => null,
                'terms_and_conditions' => "Subject to our home Jurisdiction.\nOur Responsibility Ceases as soon as goods leaves our Premises. Goods once sold will not taken back.\nDelivery Ex-Premises.",
                'created_at' => $now,
                'updated_at' => $now,
            ],
            [
                'code' => 'c',
                'name' => 'Valuer C (Arun Kumar Gangopadhyay)',
                'invoice_format' => 'arun_gst_table',
                'invoice_number_format' => 'prefix_fy_seq',
                'is_active' => true,
                'company_name' => 'ARUN KUMAR GANGOPADHYAY',
                'address_line' => null,
                'gstin' => '19AGWPG5157G1ZW',
                'pan' => 'AGWPG5157G',
                'state_name' => 'West Bengal',
                'state_code' => '19',
                'contact_numbers' => null,
                'emails' => null,
                'logo_path' => null,
                'signature_path' => null,
                'qr_image_path' => null,
                'upi_id' => null,
                'upi_payee_name' => null,
                'bank_account_holder' => 'ARUN KUMAR GANGOPADHYAY',
                'bank_name' => 'STATE BANK OF INDIA',
                'bank_account_number' => '43355965375',
                'bank_branch_ifsc' => 'SHYAMNAGAR(GARULIA) | SBIN0016920',
                'swift_or_vendor_id' => 'ARUN9254734',
                'invoice_prefix' => 'AKG',
                'invoice_padding' => 3,
                'default_sac_code' => '998331',
                'default_gst_rate' => 18.00,
                'default_taxable_amount' => 3000.00,
                'default_particulars_prefix' => 'Property Valuation Fees of',
                'jurisdiction_text' => 'Subject to our home Jurisdiction.',
                'footer_note' => null,
                'terms_and_conditions' => "Subject to our home Jurisdiction.\nOur Responsibility Ceases as soon as goods leaves our Premises. Goods once sold will not taken back.\nDelivery Ex-Premises.",
                'created_at' => $now,
                'updated_at' => $now,
            ],
            [
                'code' => 'd',
                'name' => 'Valuer D',
                'invoice_format' => 'kkda_tally',
                'invoice_number_format' => 'prefix_fy_seq',
                'is_active' => true,
                'company_name' => 'VALUER D',
                'address_line' => null,
                'gstin' => null,
                'pan' => null,
                'state_name' => 'West Bengal',
                'state_code' => '19',
                'contact_numbers' => null,
                'emails' => null,
                'logo_path' => null,
                'signature_path' => null,
                'qr_image_path' => null,
                'upi_id' => null,
                'upi_payee_name' => null,
                'bank_account_holder' => null,
                'bank_name' => null,
                'bank_account_number' => null,
                'bank_branch_ifsc' => null,
                'swift_or_vendor_id' => null,
                'invoice_prefix' => 'VALD',
                'invoice_padding' => 4,
                'default_sac_code' => '998331',
                'default_gst_rate' => 18.00,
                'default_taxable_amount' => 3000.00,
                'default_particulars_prefix' => 'VALUATION FEES',
                'jurisdiction_text' => 'SUBJECT TO KOLKATA JURISDICTION',
                'footer_note' => 'This is a Computer Generated Invoice',
                'terms_and_conditions' => null,
                'created_at' => $now,
                'updated_at' => $now,
            ],
        ]);
    }

    public function down(): void
    {
        Schema::dropIfExists('valuers');
    }
};
