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
        Schema::create('official_receipts', function (Blueprint $table) {
            $table->id();
            $table->string('or_no')->unique(); // manually entered (pre-printed accountable forms)
            $table->foreignId('fund_cluster_id')->constrained();
            $table->date('date');
            $table->string('payer_name');
            $table->string('payer_address')->nullable();
            $table->string('mode'); // cash|check
            $table->string('check_details')->nullable();
            $table->decimal('total_amount', 15, 2);
            $table->string('status')->default('issued'); // issued|cancelled
            $table->foreignId('collecting_officer_id')->constrained('users');
            $table->foreignId('deposit_id')->nullable()->constrained();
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
        Schema::dropIfExists('official_receipts');
    }
};
