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
        Schema::create('document_sequences', function (Blueprint $table) {
            $table->id();
            $table->string('doc_type'); // jev|ors|dv|dep
            $table->foreignId('fund_cluster_id')->constrained();
            $table->unsignedSmallInteger('year');
            $table->unsignedTinyInteger('month')->nullable(); // null for per-year sequences (ors)
            $table->unsignedInteger('last_no')->default(0);
            $table->timestamps();

            $table->unique(['doc_type', 'fund_cluster_id', 'year', 'month']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('document_sequences');
    }
};
