<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class OfficialReceipt extends Model
{
    /**
     * The attributes that are mass assignable.
     *
     * @var list<string>
     */
    protected $fillable = [
        'or_no',
        'fund_cluster_id',
        'date',
        'payer_name',
        'payer_address',
        'mode',
        'check_details',
        'total_amount',
        'status',
        'collecting_officer_id',
        'deposit_id',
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
            'total_amount' => 'decimal:2',
        ];
    }

    public function fundCluster(): BelongsTo
    {
        return $this->belongsTo(FundCluster::class);
    }

    public function collectingOfficer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'collecting_officer_id');
    }

    public function deposit(): BelongsTo
    {
        return $this->belongsTo(Deposit::class);
    }

    public function journalEntryVoucher(): BelongsTo
    {
        return $this->belongsTo(JournalEntryVoucher::class);
    }

    public function lines(): HasMany
    {
        return $this->hasMany(OfficialReceiptLine::class)->orderBy('line_no');
    }
}
