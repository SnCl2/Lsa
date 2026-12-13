<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('works', function (Blueprint $table) {
            $table->string('valuer', 50)->nullable()->change();
        });

        Schema::table('invoices', function (Blueprint $table) {
            $table->foreignId('valuer_id')->nullable()->after('id')->constrained('valuers')->nullOnDelete();
            $table->string('valuer_code', 50)->nullable()->after('valuer_id');
            $table->string('invoice_format', 50)->default('kkda_tally')->after('valuer_code');
            $table->string('buyer_pan', 20)->nullable()->after('buyer_gstin');
            $table->string('buyer_phone', 50)->nullable()->after('buyer_address');
        });
    }

    public function down(): void
    {
        Schema::table('invoices', function (Blueprint $table) {
            $table->dropForeign(['valuer_id']);
            $table->dropColumn(['valuer_id', 'valuer_code', 'invoice_format', 'buyer_pan', 'buyer_phone']);
        });
    }
};
