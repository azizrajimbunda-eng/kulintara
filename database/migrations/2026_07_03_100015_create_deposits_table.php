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
        Schema::create('deposits', function (Blueprint $table) {
            $table->id();
            $table->string('deposit_no')->unique(); // DEP-{YYYY}-{MM}-{NNNN}
            $table->date('date');
            $table->foreignId('bank_account_id')->constrained();
            $table->string('reference')->nullable(); // deposit slip no.
            $table->decimal('total_amount', 15, 2);
            $table->string('status')->default('draft'); // draft|deposited
            $table->foreignId('journal_entry_voucher_id')->nullable()->constrained();
            $table->foreignId('prepared_by')->constrained('users');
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
        Schema::dropIfExists('deposits');
    }
};
