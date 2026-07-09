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
        Schema::create('obligation_requests', function (Blueprint $table) {
            $table->id();
            $table->string('ors_no')->unique(); // {FC}-{YYYY}-{NNNNN}
            $table->foreignId('fund_cluster_id')->constrained();
            $table->date('date');
            $table->foreignId('payee_id')->constrained();
            $table->string('office')->nullable();
            $table->string('address')->nullable();
            $table->text('particulars');
            $table->string('status')->default('draft'); // draft|obligated|cancelled
            $table->decimal('total_amount', 15, 2);
            $table->foreignId('requested_by')->constrained('users');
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
        Schema::dropIfExists('obligation_requests');
    }
};
