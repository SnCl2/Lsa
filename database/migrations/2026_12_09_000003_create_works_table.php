<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up()
    {
        Schema::create('works', function (Blueprint $table) {
            $table->id();

            // Work Information
            $table->string('custom_id')->nullable()->index(); // e.g. NOV-01 (auto-generated per valuer)
            $table->date('assignment_date')->nullable();
            $table->string('rmls_number')->nullable();

            // Applicant Information
            $table->unsignedBigInteger('created_by')->nullable();
            $table->string('name_of_applicant');
            $table->decimal('number_of_applicants', 12)->nullable();

            // Bank Details
            $table->string('bank_name')->nullable();
            $table->unsignedBigInteger('bank_branch')->nullable(); // users.id with role "Bank Branch"

            // Address Details
            $table->string('source')->nullable();
            $table->string('address_line_1')->nullable();
            $table->string('address_line_2')->nullable();
            $table->string('state')->nullable();
            $table->string('district')->nullable();
            $table->string('pin_code')->nullable();
            $table->string('post_office')->nullable();
            $table->string('police_station')->nullable();

            // Loan Details
            $table->string('project_name')->nullable();
            $table->string('loan_amount_requested')->nullable();
            $table->string('loan_type')->nullable();

            // File Uploads
            $table->string('pdf_1')->nullable();
            $table->string('final_report_pdf')->nullable();
            $table->string('final_report_word')->nullable();

            // Assigned Users
            $table->unsignedBigInteger('assignee_surveyor')->nullable();
            $table->unsignedBigInteger('assignee_reporter')->nullable();
            $table->unsignedBigInteger('assignee_checker')->nullable();
            $table->unsignedBigInteger('assignee_delivery')->nullable();

            // Status & Payment
            $table->enum('status', ['New File', 'Surveying', 'Reporting', 'Checking', 'Printing', 'Completed', 'Hold', 'Canceled', 'On Delivery'])
                ->default('New File');
            $table->boolean('is_hold')->default(false);
            $table->string('work_type')->default('valuation');
            $table->enum('valuer', ['a', 'b', 'c', 'd'])->nullable();
            $table->enum('payment_status', ['Payment Due', 'Paid'])->default('Payment Due');
            $table->enum('delivery_status', ['Delivery Due', 'Delivery Done'])->default('Delivery Due');

            // Result & Remarks (string to allow +ve/-ve, Positive/Negative, Hold, Canceled, Return)
            $table->string('result')->nullable();
            $table->text('remarks')->nullable();

            // Print Status
            $table->boolean('is_printed')->default(false);
            $table->date('report_submit_date')->nullable();

            // Reporting & Checking Time Tracking
            $table->timestamp('reporting_started_at')->nullable();
            $table->timestamp('reporting_ended_at')->nullable();
            $table->timestamp('checking_started_at')->nullable();
            $table->timestamp('checking_ended_at')->nullable();

            // VDN Status
            $table->boolean('is_vdn')->default(false);

            // Billing
            $table->boolean('is_billing_done')->default(false);
            $table->timestamp('billing_done_at')->nullable();
            $table->unsignedBigInteger('billing_done_by')->nullable();
            $table->string('invoice_number')->nullable();
            $table->date('invoice_date')->nullable();
            $table->decimal('invoice_amount', 12, 2)->nullable();
            $table->decimal('amount_without_gst', 12, 2)->nullable();
            $table->decimal('gst_amount', 12, 2)->nullable();

            // Valuation Values
            $table->decimal('actual_value', 12, 2)->nullable();
            $table->decimal('realised_value', 12, 2)->nullable();
            $table->decimal('fair_market_value', 12, 2)->nullable();

            // Foreign Keys
            $table->foreign('assignee_surveyor')->references('id')->on('users')->onDelete('set null');
            $table->foreign('assignee_reporter')->references('id')->on('users')->onDelete('set null');
            $table->foreign('assignee_checker')->references('id')->on('users')->onDelete('set null');
            $table->foreign('assignee_delivery')->references('id')->on('users')->onDelete('set null');
            $table->foreign('bank_branch')->references('id')->on('users')->onDelete('set null');
            $table->foreign('created_by')->references('id')->on('users')->onDelete('set null');
            $table->foreign('billing_done_by')->references('id')->on('users')->onDelete('set null');

            $table->timestamps();
        });
    }

    public function down()
    {
        Schema::dropIfExists('works');
    }
};
