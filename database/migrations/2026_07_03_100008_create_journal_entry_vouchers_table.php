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
        Schema::create('journal_entry_vouchers', function (Blueprint $table) {
            $table->id();
            $table->string('jev_no')->unique(); // {FC}-{YYYY}-{MM}-{NNNN}
            $table->foreignId('fund_cluster_id')->constrained();
            $table->date('date');
            $table->text('particulars');
            $table->string('journal_type'); // GJ|CRJ|CDJ|CkDJ
            $table->nullableMorphs('reference'); // source document (DV, OR, Deposit)
            $table->string('status')->default('draft'); // draft|posted|void
            $table->foreignId('prepared_by')->constrained('users');
            $table->foreignId('posted_by')->nullable()->constrained('users');
            $table->dateTime('posted_at')->nullable();
            $table->foreignId('reversal_of_id')->nullable()->constrained('journal_entry_vouchers');
            $table->timestamps();

            $table->index('status');
            $table->index('date');
            $table->index('journal_type');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('journal_entry_vouchers');
    }
};
