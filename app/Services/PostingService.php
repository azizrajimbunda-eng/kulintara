<?php

namespace App\Services;

use App\Models\Account;
use App\Models\AccountingPeriod;
use App\Models\Deposit;
use App\Models\DisbursementVoucher;
use App\Models\JournalEntryVoucher;
use App\Models\OfficialReceipt;
use App\Models\User;
use Illuminate\Support\Facades\DB;

class PostingService
{
    /**
     * RCA code of the Cash - Collecting Officers account.
     */
    public const CASH_COLLECTING_OFFICERS_CODE = '10101010';

    public function __construct(
        private readonly DocumentNumberService $documentNumbers,
    ) {}

    /**
     * Post a draft JEV: validates balanced lines, an open accounting period for
     * the JEV date and postable/active accounts, then stamps posted_by/posted_at.
     *
     * @throws \DomainException on any violation.
     */
    public function post(JournalEntryVoucher $jev, User $user): void
    {
        if ($jev->status !== 'draft') {
            throw new \DomainException("Only draft JEVs can be posted. JEV {$jev->jev_no} is {$jev->status}.");
        }

        $lines = $jev->lines()->with('account')->get();

        if ($lines->isEmpty()) {
            throw new \DomainException("JEV {$jev->jev_no} has no lines.");
        }

        $totalDebit = '0.00';
        $totalCredit = '0.00';

        foreach ($lines as $line) {
            $debit = (string) $line->debit;
            $credit = (string) $line->credit;

            $debitPositive = bccomp($debit, '0', 2) === 1;
            $creditPositive = bccomp($credit, '0', 2) === 1;
            $debitNegative = bccomp($debit, '0', 2) === -1;
            $creditNegative = bccomp($credit, '0', 2) === -1;

            if ($debitNegative || $creditNegative) {
                throw new \DomainException("JEV {$jev->jev_no} line {$line->line_no} has a negative amount.");
            }

            if ($debitPositive === $creditPositive) {
                throw new \DomainException(
                    "JEV {$jev->jev_no} line {$line->line_no} must have exactly one of debit or credit greater than zero."
                );
            }

            $account = $line->account;

            if ($account === null || ! $account->is_postable || ! $account->is_active) {
                $code = $account?->code ?? "#{$line->account_id}";
                throw new \DomainException(
                    "Account {$code} on JEV {$jev->jev_no} line {$line->line_no} is not postable or not active."
                );
            }

            $totalDebit = bcadd($totalDebit, $debit, 2);
            $totalCredit = bcadd($totalCredit, $credit, 2);
        }

        if (bccomp($totalDebit, $totalCredit, 2) !== 0) {
            throw new \DomainException(
                "JEV {$jev->jev_no} is not balanced: total debit {$totalDebit} does not equal total credit {$totalCredit}."
            );
        }

        if (bccomp($totalDebit, '0', 2) !== 1) {
            throw new \DomainException("JEV {$jev->jev_no} totals must be greater than zero.");
        }

        $this->assertOpenPeriod($jev);

        DB::transaction(function () use ($jev, $user): void {
            $jev->forceFill([
                'status' => 'posted',
                'posted_by' => $user->id,
                'posted_at' => now(),
            ])->save();
        });
    }

    /**
     * Reverse a posted JEV: creates and posts a mirror-image JEV (debits and
     * credits swapped) dated today under the General Journal. The original
     * stays posted — the pair nets to zero in the ledger and both remain on
     * the books for the audit trail (mirror-only reversal, per GAM practice).
     *
     * @throws \DomainException when the JEV is not posted, was already
     *                          reversed, or belongs to a source document.
     */
    public function reverse(JournalEntryVoucher $jev, User $user, string $reason): JournalEntryVoucher
    {
        if ($jev->status !== 'posted') {
            throw new \DomainException("Only posted JEVs can be reversed. JEV {$jev->jev_no} is {$jev->status}.");
        }

        if ($jev->reference_type !== null) {
            throw new \DomainException(
                "JEV {$jev->jev_no} documents a source transaction and cannot be reversed directly. Manage it from its source document."
            );
        }

        return DB::transaction(function () use ($jev, $user, $reason): JournalEntryVoucher {
            $existing = JournalEntryVoucher::query()
                ->where('reversal_of_id', $jev->id)
                ->lockForUpdate()
                ->first();

            if ($existing !== null) {
                throw new \DomainException("JEV {$jev->jev_no} was already reversed by {$existing->jev_no}.");
            }

            $today = now();

            $reversal = JournalEntryVoucher::create([
                'jev_no' => $this->documentNumbers->next('jev', $jev->fund_cluster_id, $today),
                'fund_cluster_id' => $jev->fund_cluster_id,
                'date' => $today->toDateString(),
                'particulars' => "Reversal of {$jev->jev_no}: {$reason}",
                'journal_type' => 'GJ',
                'status' => 'draft',
                'prepared_by' => $user->id,
                'reversal_of_id' => $jev->id,
            ]);

            foreach ($jev->lines()->orderBy('line_no')->get() as $line) {
                $reversal->lines()->create([
                    'account_id' => $line->account_id,
                    'debit' => $line->credit,
                    'credit' => $line->debit,
                    'particulars' => $line->particulars,
                    'line_no' => $line->line_no,
                ]);
            }

            $this->post($reversal, $user);

            return $reversal->refresh()->load('lines');
        });
    }

    /**
     * Draft the payment JEV for a disbursement voucher.
     *
     * Dr each DV charge line; Cr each deduction; Cr the paying cash account
     * (bank account's GL account, or Cash - Collecting Officers for cash mode)
     * for the net amount. The JEV is left in draft for accountant review.
     *
     * @throws \DomainException on inconsistent amounts or missing accounts.
     */
    public function draftFromDisbursement(DisbursementVoucher $dv, User $user): JournalEntryVoucher
    {
        if ($dv->journal_entry_voucher_id !== null) {
            throw new \DomainException("DV {$dv->dv_no} already has a journal entry voucher.");
        }

        $lines = $dv->lines()->get();
        $deductions = $dv->deductions()->get();

        if ($lines->isEmpty()) {
            throw new \DomainException("DV {$dv->dv_no} has no charge lines.");
        }

        $journalType = match ($dv->mode_of_payment) {
            'check' => 'CkDJ',
            'ada', 'cash' => 'CDJ',
            default => throw new \DomainException("Unknown mode of payment [{$dv->mode_of_payment}] on DV {$dv->dv_no}."),
        };

        $linesTotal = $lines->reduce(fn (string $carry, $line) => bcadd($carry, (string) $line->amount, 2), '0.00');
        $deductionsTotal = $deductions->reduce(fn (string $carry, $line) => bcadd($carry, (string) $line->amount, 2), '0.00');

        if (bccomp($linesTotal, (string) $dv->gross_amount, 2) !== 0) {
            throw new \DomainException("DV {$dv->dv_no} charge lines ({$linesTotal}) do not equal the gross amount ({$dv->gross_amount}).");
        }

        if (bccomp($deductionsTotal, (string) $dv->total_deductions, 2) !== 0) {
            throw new \DomainException("DV {$dv->dv_no} deductions ({$deductionsTotal}) do not equal the total deductions ({$dv->total_deductions}).");
        }

        if (bccomp(bcsub((string) $dv->gross_amount, (string) $dv->total_deductions, 2), (string) $dv->net_amount, 2) !== 0) {
            throw new \DomainException("DV {$dv->dv_no} net amount must equal gross amount minus total deductions.");
        }

        if ($dv->mode_of_payment === 'cash') {
            $cashAccountId = $this->cashCollectingOfficersAccount()->id;
        } else {
            $bankAccount = $dv->bankAccount;

            if ($bankAccount === null) {
                throw new \DomainException("DV {$dv->dv_no} requires a bank account for {$dv->mode_of_payment} payment.");
            }

            $cashAccountId = $bankAccount->account_id;
        }

        $date = $dv->payment_date ?? now();

        return DB::transaction(function () use ($dv, $user, $journalType, $lines, $deductions, $cashAccountId, $date): JournalEntryVoucher {
            $jev = JournalEntryVoucher::create([
                'jev_no' => $this->documentNumbers->next('jev', $dv->fund_cluster_id, $date),
                'fund_cluster_id' => $dv->fund_cluster_id,
                'date' => $date->toDateString(),
                'particulars' => "Payment of DV {$dv->dv_no} - {$dv->particulars}",
                'journal_type' => $journalType,
                'reference_type' => $dv->getMorphClass(),
                'reference_id' => $dv->id,
                'status' => 'draft',
                'prepared_by' => $user->id,
            ]);

            $lineNo = 1;

            foreach ($lines as $line) {
                $jev->lines()->create([
                    'account_id' => $line->account_id,
                    'debit' => $line->amount,
                    'credit' => '0.00',
                    'line_no' => $lineNo++,
                ]);
            }

            foreach ($deductions as $deduction) {
                $jev->lines()->create([
                    'account_id' => $deduction->account_id,
                    'debit' => '0.00',
                    'credit' => $deduction->amount,
                    'particulars' => $deduction->description,
                    'line_no' => $lineNo++,
                ]);
            }

            $jev->lines()->create([
                'account_id' => $cashAccountId,
                'debit' => '0.00',
                'credit' => $dv->net_amount,
                'line_no' => $lineNo,
            ]);

            $dv->forceFill(['journal_entry_voucher_id' => $jev->id])->save();

            return $jev->load('lines');
        });
    }

    /**
     * Draft the collection JEV for an official receipt.
     *
     * Dr Cash - Collecting Officers for the total; Cr each OR line.
     *
     * @throws \DomainException on inconsistent amounts or missing accounts.
     */
    public function draftFromCollection(OfficialReceipt $or, User $user): JournalEntryVoucher
    {
        if ($or->journal_entry_voucher_id !== null) {
            throw new \DomainException("OR {$or->or_no} already has a journal entry voucher.");
        }

        $lines = $or->lines()->get();

        if ($lines->isEmpty()) {
            throw new \DomainException("OR {$or->or_no} has no collection lines.");
        }

        $linesTotal = $lines->reduce(fn (string $carry, $line) => bcadd($carry, (string) $line->amount, 2), '0.00');

        if (bccomp($linesTotal, (string) $or->total_amount, 2) !== 0) {
            throw new \DomainException("OR {$or->or_no} lines ({$linesTotal}) do not equal the total amount ({$or->total_amount}).");
        }

        $cashAccount = $this->cashCollectingOfficersAccount();

        return DB::transaction(function () use ($or, $user, $lines, $cashAccount): JournalEntryVoucher {
            $jev = JournalEntryVoucher::create([
                'jev_no' => $this->documentNumbers->next('jev', $or->fund_cluster_id, $or->date),
                'fund_cluster_id' => $or->fund_cluster_id,
                'date' => $or->date->toDateString(),
                'particulars' => "Collection per OR {$or->or_no} from {$or->payer_name}",
                'journal_type' => 'CRJ',
                'reference_type' => $or->getMorphClass(),
                'reference_id' => $or->id,
                'status' => 'draft',
                'prepared_by' => $user->id,
            ]);

            $jev->lines()->create([
                'account_id' => $cashAccount->id,
                'debit' => $or->total_amount,
                'credit' => '0.00',
                'line_no' => 1,
            ]);

            $lineNo = 2;

            foreach ($lines as $line) {
                $jev->lines()->create([
                    'account_id' => $line->account_id,
                    'debit' => '0.00',
                    'credit' => $line->amount,
                    'line_no' => $lineNo++,
                ]);
            }

            $or->forceFill(['journal_entry_voucher_id' => $jev->id])->save();

            return $jev->load('lines');
        });
    }

    /**
     * Draft the deposit JEV: Dr the bank account's GL account for the total;
     * Cr Cash - Collecting Officers.
     *
     * @throws \DomainException on missing accounts.
     */
    public function draftFromDeposit(Deposit $deposit, User $user): JournalEntryVoucher
    {
        if ($deposit->journal_entry_voucher_id !== null) {
            throw new \DomainException("Deposit {$deposit->deposit_no} already has a journal entry voucher.");
        }

        $bankAccount = $deposit->bankAccount;

        if ($bankAccount === null) {
            throw new \DomainException("Deposit {$deposit->deposit_no} has no bank account.");
        }

        if (bccomp((string) $deposit->total_amount, '0', 2) !== 1) {
            throw new \DomainException("Deposit {$deposit->deposit_no} total amount must be greater than zero.");
        }

        $cashAccount = $this->cashCollectingOfficersAccount();

        return DB::transaction(function () use ($deposit, $user, $bankAccount, $cashAccount): JournalEntryVoucher {
            $jev = JournalEntryVoucher::create([
                'jev_no' => $this->documentNumbers->next('jev', $bankAccount->fund_cluster_id, $deposit->date),
                'fund_cluster_id' => $bankAccount->fund_cluster_id,
                'date' => $deposit->date->toDateString(),
                'particulars' => "Deposit of collections per {$deposit->deposit_no} to {$bankAccount->name}",
                'journal_type' => 'CRJ',
                'reference_type' => $deposit->getMorphClass(),
                'reference_id' => $deposit->id,
                'status' => 'draft',
                'prepared_by' => $user->id,
            ]);

            $jev->lines()->create([
                'account_id' => $bankAccount->account_id,
                'debit' => $deposit->total_amount,
                'credit' => '0.00',
                'line_no' => 1,
            ]);

            $jev->lines()->create([
                'account_id' => $cashAccount->id,
                'debit' => '0.00',
                'credit' => $deposit->total_amount,
                'line_no' => 2,
            ]);

            $deposit->forceFill(['journal_entry_voucher_id' => $jev->id])->save();

            return $jev->load('lines');
        });
    }

    /**
     * @throws \DomainException when no open accounting period covers the JEV date.
     */
    private function assertOpenPeriod(JournalEntryVoucher $jev): void
    {
        $period = AccountingPeriod::query()
            ->where('year', $jev->date->year)
            ->where('month', $jev->date->month)
            ->first();

        if ($period === null || ! $period->isOpen()) {
            $label = $jev->date->format('F Y');
            throw new \DomainException("Accounting period {$label} is not open for posting.");
        }
    }

    /**
     * @throws \DomainException when the account is missing from the chart of accounts.
     */
    private function cashCollectingOfficersAccount(): Account
    {
        $account = Account::query()->where('code', self::CASH_COLLECTING_OFFICERS_CODE)->first();

        if ($account === null) {
            throw new \DomainException(
                'Cash - Collecting Officers account (code '.self::CASH_COLLECTING_OFFICERS_CODE.') was not found in the chart of accounts.'
            );
        }

        return $account;
    }
}
