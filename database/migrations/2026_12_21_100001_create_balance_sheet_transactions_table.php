<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('balance_sheet_transactions', function (Blueprint $table) {
            $table->id();
            $table->date('transaction_date')->index();
            $table->enum('type', ['INCOME', 'EXPENSE', 'TRANSFER'])->index();
            $table->string('category', 100)->index();
            $table->string('description', 255);
            $table->decimal('amount', 14, 2);
            $table->enum('book_type', ['CASH', 'BANK'])->default('CASH')->index();
            $table->enum('transfer_direction', ['CASH_TO_BANK', 'BANK_TO_CASH'])->nullable();
            $table->string('payment_method', 50)->nullable();
            $table->string('reference_number', 150)->nullable();
            $table->string('party_name', 150)->nullable();
            $table->boolean('is_app_payment')->default(false)->index();
            $table->boolean('is_manual')->default(false);
            $table->string('source_type', 60)->nullable();
            $table->unsignedBigInteger('source_id')->nullable();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->text('notes')->nullable();
            $table->timestamps();

            $table->unique(['source_type', 'source_id'], 'bs_txn_source_unique');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('balance_sheet_transactions');
    }
};
