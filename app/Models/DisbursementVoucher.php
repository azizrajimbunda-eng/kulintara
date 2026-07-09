<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class DisbursementVoucher extends Model
{
    /**
     * The attributes that are mass assignable.
     *
     * @var list<string>
     */
    protected $fillable = [
        'dv_no',
        'fund_cluster_id',
        'date',
        'payee_id',
        'obligation_request_id',
        'particulars',
        'mode_of_payment',
        'gross_amount',
        'total_deductions',
        'net_amount',
        'status',
        'certified_by',
        'approved_by',
        'payment_date',
        'payment_reference',
        'bank_account_id',
        'journal_entry_voucher_id',
    ];

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'date' => 'date',
            'payment_date' => 'date',
            'gross_amount' => 'decimal:2',
            'total_deductions' => 'decimal:2',
            'net_amount' => 'decimal:2',
        ];
    }

    public function fundCluster(): BelongsTo
    {
        return $this->belongsTo(FundCluster::class);
    }

    public function payee(): BelongsTo
    {
        return $this->belongsTo(Payee::class);
    }

    public function obligationRequest(): BelongsTo
    {
        return $this->belongsTo(ObligationRequest::class);
    }

    public function certifiedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'certified_by');
    }

    public function approvedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'approved_by');
    }

    public function bankAccount(): BelongsTo
    {
        return $this->belongsTo(BankAccount::class);
    }

    public function journalEntryVoucher(): BelongsTo
    {
        return $this->belongsTo(JournalEntryVoucher::class);
    }

    public function lines(): HasMany
    {
        return $this->hasMany(DisbursementVoucherLine::class)->orderBy('line_no');
    }

    public function deductions(): HasMany
    {
        return $this->hasMany(DisbursementVoucherDeduction::class)->orderBy('line_no');
    }
}
