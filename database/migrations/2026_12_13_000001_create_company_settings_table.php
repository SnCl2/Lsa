<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('company_settings', function (Blueprint $table) {
            $table->id();
            $table->string('company_name')->default('KOUSHIK KUMAR DAS');
            $table->text('address_line')->nullable();
            $table->string('gstin')->nullable();
            $table->string('pan')->nullable();
            $table->string('state_name')->nullable();
            $table->string('state_code', 10)->nullable();
            $table->string('contact_numbers')->nullable();
            $table->string('emails')->nullable();

            $table->string('logo_path')->nullable();
            $table->string('signature_path')->nullable();
            $table->string('qr_image_path')->nullable();
            $table->string('upi_id')->nullable();
            $table->string('upi_payee_name')->nullable();

            $table->string('bank_account_holder')->nullable();
            $table->string('bank_name')->nullable();
            $table->string('bank_account_number')->nullable();
            $table->string('bank_branch_ifsc')->nullable();
            $table->string('swift_or_vendor_id')->nullable();

            $table->string('invoice_prefix')->default('KKDA');
            $table->unsignedTinyInteger('invoice_padding')->default(4);
            $table->string('default_sac_code')->nullable()->default('998331');
            $table->decimal('default_gst_rate', 5, 2)->default(18.00);
            $table->string('default_particulars_prefix')->default('VALUATION FEES');
            $table->string('jurisdiction_text')->nullable()->default('SUBJECT TO KOLKATA JURISDICTION');
            $table->string('footer_note')->nullable()->default('This is a Computer Generated Invoice');
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('company_settings');
    }
};
