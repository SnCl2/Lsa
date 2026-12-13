<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up()
    {
        // Bank names lookup (works.project_name, project_names bank_name are plain strings matched to this table)
        Schema::create('bank_names', function (Blueprint $table) {
            $table->id();
            $table->string('name')->unique();
            $table->timestamps();
        });

        // Loan types lookup
        Schema::create('loan_types', function (Blueprint $table) {
            $table->id();
            $table->string('name')->unique();
            $table->timestamps();
        });

        // Sources lookup (e.g. referrer / channel of the file)
        Schema::create('sources', function (Blueprint $table) {
            $table->id();
            $table->string('name')->unique();
            $table->timestamps();
        });

        // Project names lookup (linked to a bank)
        Schema::create('project_names', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->string('project_type')->nullable(); // Normal | Approved | Screen
            $table->decimal('project_rate', 10, 2)->nullable();
            $table->string('bank_name')->nullable();
            $table->unsignedBigInteger('bank_id')->nullable();
            $table->unsignedBigInteger('bank_branch')->nullable(); // users.id with role "Bank Branch"
            $table->timestamps();

            $table->foreign('bank_id')->references('id')->on('bank_names')->onDelete('set null');
            $table->foreign('bank_branch')->references('id')->on('users')->onDelete('set null');
        });
    }

    public function down()
    {
        Schema::dropIfExists('project_names');
        Schema::dropIfExists('sources');
        Schema::dropIfExists('loan_types');
        Schema::dropIfExists('bank_names');
    }
};
