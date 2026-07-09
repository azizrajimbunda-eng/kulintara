<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Database\Eloquent\Relations\MorphTo;

class JournalEntryVoucher extends Model
{
    /**
     * The attributes that are mass assignable.
     *
     * @var list<string>
     */
    protected $fillable = [
        'jev_no',
        'fund_cluster_id',
        'date',
        'particulars',
        'journal_type',
        'reference_type',
        'reference_id',
        'status',
        'prepared_by',
        'posted_by',
        'posted_at',
        'reversal_of_id',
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
            'posted_at' => 'datetime',
        ];
    }

    public function fundCluster(): BelongsTo
    {
        return $this->belongsTo(FundCluster::class);
    }

    public function lines(): HasMany
    {
        return $this->hasMany(JournalEntryLine::class)->orderBy('line_no');
    }

    /**
     * The source document this JEV was drafted from (DV, OR or Deposit).
     */
    public function reference(): MorphTo
    {
        return $this->morphTo();
    }

    public function preparedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'prepared_by');
    }

    public function postedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'posted_by');
    }

    /**
     * The posted JEV that this JEV reverses.
     */
    public function reversalOf(): BelongsTo
    {
        return $this->belongsTo(self::class, 'reversal_of_id');
    }

    /**
     * The reversing JEV that voided this one.
     */
    public function reversal(): HasOne
    {
        return $this->hasOne(self::class, 'reversal_of_id');
    }

    public function disbursementVoucher(): HasOne
    {
        return $this->hasOne(DisbursementVoucher::class);
    }

    public function officialReceipt(): HasOne
    {
        return $this->hasOne(OfficialReceipt::class);
    }

    public function deposit(): HasOne
    {
        return $this->hasOne(Deposit::class);
    }
}
