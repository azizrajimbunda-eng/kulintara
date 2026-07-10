<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Account extends Model
{
    use HasFactory;

    /**
     * The attributes that are mass assignable.
     *
     * @var list<string>
     */
    protected $fillable = [
        'code',
        'title',
        'account_group',
        'normal_balance',
        'is_contra',
        'is_postable',
        'is_active',
        'description',
    ];

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'is_contra' => 'boolean',
            'is_postable' => 'boolean',
            'is_active' => 'boolean',
        ];
    }

    /**
     * Active, postable accounts ordered by code — the set eligible to be
     * charged on a JEV/ORS/DV/OR line.
     */
    public function scopePostable(Builder $query): Builder
    {
        return $query->where('is_active', true)->where('is_postable', true)->orderBy('code');
    }

    public function journalEntryLines(): HasMany
    {
        return $this->hasMany(JournalEntryLine::class);
    }

    public function bankAccounts(): HasMany
    {
        return $this->hasMany(BankAccount::class);
    }

    public function obligationRequestLines(): HasMany
    {
        return $this->hasMany(ObligationRequestLine::class);
    }

    public function disbursementVoucherLines(): HasMany
    {
        return $this->hasMany(DisbursementVoucherLine::class);
    }

    public function disbursementVoucherDeductions(): HasMany
    {
        return $this->hasMany(DisbursementVoucherDeduction::class);
    }

    public function officialReceiptLines(): HasMany
    {
        return $this->hasMany(OfficialReceiptLine::class);
    }
}
