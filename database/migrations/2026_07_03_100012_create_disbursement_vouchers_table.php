<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('disbursement_vouchers', function (Blueprint $table) {
            $table->id();
            $table->string('dv_no')->unique(); // {FC}-{YYYY}-{MM}-{NNNN}
            $table->foreignId('fund_cluster_id')->constrained();
            $table->date('date');
            $table->foreignId('payee_id')->constrained();
            $table->foreignId('obligation_request_id')->nullable()->constrained();
            $table->text('particulars');
            $table->string('mode_of_payment'); // check|ada|cash
            $table->decimal('gross_amount', 15, 2);
            $table->decimal('total_deductions', 15, 2)->default(0);
            $table->decimal('net_amount', 15, 2);
            $table->string('status')->default('draft'); // draft|for_approval|approved|paid|cancelled
            $table->foreignId('certified_by')->nullable()->constrained('users');
            $table->foreignId('approved_by')->nullable()->constrained('users');
            $table->date('payment_date')->nullable();
            $table->string('payment_reference')->nullable();
            $table->foreignId('bank_account_id')->nullable()->constrained();
            $table->foreignId('journal_entry_voucher_id')->nullable()->constrained();
            $table->timestamps();

            $table->index('status');
            $table->index('date');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('disbursement_vouchers');
    }
};
