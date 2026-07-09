<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class FundCluster extends Model
{
    use HasFactory;

    /**
     * The attributes that are mass assignable.
     *
     * @var list<string>
     */
    protected $fillable = [
        'code',
        'name',
        'is_active',
    ];

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'is_active' => 'boolean',
        ];
    }

    public function bankAccounts(): HasMany
    {
        return $this->hasMany(BankAccount::class);
    }

    public function documentSequences(): HasMany
    {
        return $this->hasMany(DocumentSequence::class);
    }

    public function journalEntryVouchers(): HasMany
    {
        return $this->hasMany(JournalEntryVoucher::class);
    }

    public function obligationRequests(): HasMany
    {
        return $this->hasMany(ObligationRequest::class);
    }

    public function disbursementVouchers(): HasMany
    {
        return $this->hasMany(DisbursementVoucher::class);
    }

    public function officialReceipts(): HasMany
    {
        return $this->hasMany(OfficialReceipt::class);
    }
}
