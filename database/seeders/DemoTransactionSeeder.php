<?php

namespace Database\Seeders;

use App\Models\Account;
use App\Models\BankAccount;
use App\Models\Deposit;
use App\Models\DisbursementVoucher;
use App\Models\FundCluster;
use App\Models\JournalEntryVoucher;
use App\Models\ObligationRequest;
use App\Models\OfficialReceipt;
use App\Models\Payee;
use App\Models\User;
use App\Services\DocumentNumberService;
use App\Services\PostingService;
use Carbon\Carbon;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

/**
 * Fictitious transactions so the demo has something to show.
 *
 * The masterfile seeders leave a working but empty system: no vouchers, no
 * receipts, and every report blank. That makes the prototype impossible to
 * evaluate without hand-entering data first.
 *
 * Everything here is created through the real services — DocumentNumberService
 * for numbering and PostingService for the journal entries — rather than by
 * inserting rows directly. Demo data that bypassed the posting rules could be
 * unbalanced or sit outside an open period, which would be worse than no demo
 * data at all: it would misrepresent what the system produces.
 *
 * All names, payers and figures are invented.
 */
class DemoTransactionSeeder extends Seeder
{
    private User $accountant;

    private User $cashier;

    private FundCluster $fundCluster;

    private BankAccount $bankAccount;

    public function run(): void
    {
        $this->accountant = User::where('role', 'accountant')->firstOrFail();
        $this->cashier = User::where('role', 'cashier')->firstOrFail();
        $this->fundCluster = FundCluster::where('code', '01')->firstOrFail();
        $this->bankAccount = BankAccount::where('fund_cluster_id', $this->fundCluster->id)->firstOrFail();

        $this->funding();
        $this->collections();
        $this->disbursements();
        $this->adjustingEntry();

        $this->command?->info(sprintf(
            'Demo data: %d JEVs (%d posted), %d receipts, %d obligation requests, %d vouchers.',
            JournalEntryVoucher::count(),
            JournalEntryVoucher::where('status', 'posted')->count(),
            OfficialReceipt::count(),
            ObligationRequest::count(),
            DisbursementVoucher::count(),
        ));
    }

    /**
     * The agency is funded before it can disburse.
     *
     * Without this the demo shows a bank account paying out more than it ever
     * received — an overdrawn government account, which is precisely the sort
     * of implausible figure that would undermine confidence in the rest of the
     * data.
     */
    private function funding(): void
    {
        DB::transaction(function (): void {
            $jev = JournalEntryVoucher::create([
                'jev_no' => app(DocumentNumberService::class)->next('jev', $this->fundCluster->id, Carbon::parse('2026-06-01')),
                'fund_cluster_id' => $this->fundCluster->id,
                'date' => '2026-06-01',
                'particulars' => 'Receipt of subsidy from the national government for the first semester',
                'journal_type' => 'GJ',
                'status' => 'draft',
                'prepared_by' => $this->accountant->id,
            ]);

            $jev->lines()->createMany([
                ['account_id' => $this->account('10102020')->id, 'debit' => '250000.00', 'credit' => '0.00', 'line_no' => 1],
                ['account_id' => $this->account('40301010')->id, 'debit' => '0.00', 'credit' => '250000.00', 'line_no' => 2],
            ]);

            $this->post($jev);
        });
    }

    /**
     * Official receipts, then a deposit bundling them.
     */
    private function collections(): void
    {
        $permitFees = $this->account('40201010');
        $posting = app(PostingService::class);

        $receipts = [
            ['OR-2026-0001', '2026-06-18', 'Sittie Aisha Mangudadatu', 'Barangay Rosary Heights VII, Cotabato City', '4500.00'],
            ['OR-2026-0002', '2026-07-03', 'Datu Odin Trading', 'Datu Odin Sinsuat, Maguindanao del Norte', '12750.00'],
            ['OR-2026-0003', '2026-07-09', 'Marawi Agri-Ventures Cooperative', 'Marawi City, Lanao del Sur', '8200.00'],
            ['OR-2026-0004', '2026-07-16', 'Nasser B. Pangandaman', 'Parang, Maguindanao del Norte', '3150.00'],
        ];

        $issued = [];

        foreach ($receipts as [$no, $date, $payer, $address, $amount]) {
            $issued[] = DB::transaction(function () use ($no, $date, $payer, $address, $amount, $permitFees, $posting): OfficialReceipt {
                $or = OfficialReceipt::create([
                    'or_no' => $no,
                    'fund_cluster_id' => $this->fundCluster->id,
                    'date' => $date,
                    'payer_name' => $payer,
                    'payer_address' => $address,
                    'mode' => 'cash',
                    'total_amount' => $amount,
                    'status' => 'issued',
                    'collecting_officer_id' => $this->cashier->id,
                ]);

                $or->lines()->create([
                    'account_id' => $permitFees->id,
                    'amount' => $amount,
                    'line_no' => 1,
                ]);

                $this->post($posting->draftFromCollection($or, $this->cashier));

                return $or;
            });
        }

        // Deposit the three July receipts; the June one is left undeposited so
        // the deposit screen has something selectable.
        $toDeposit = collect($issued)->filter(fn (OfficialReceipt $or): bool => $or->date->month === 7);

        DB::transaction(function () use ($toDeposit, $posting): void {
            $total = $toDeposit->reduce(fn (string $carry, OfficialReceipt $or): string => bcadd($carry, (string) $or->total_amount, 2), '0.00');

            $deposit = Deposit::create([
                'deposit_no' => app(DocumentNumberService::class)->next('dep', $this->fundCluster->id, Carbon::parse('2026-07-20')),
                'date' => '2026-07-20',
                'bank_account_id' => $this->bankAccount->id,
                'reference' => 'LBP deposit slip 884210',
                'total_amount' => $total,
                'status' => 'draft',
                'prepared_by' => $this->cashier->id,
            ]);

            OfficialReceipt::whereIn('id', $toDeposit->pluck('id'))->update(['deposit_id' => $deposit->id]);

            $this->post($posting->draftFromDeposit($deposit->fresh(), $this->cashier));

            $deposit->forceFill(['status' => 'deposited'])->save();
        });
    }

    /**
     * Obligation requests, then disbursement vouchers drawn against them and
     * carried through to payment.
     */
    private function disbursements(): void
    {
        $numbers = app(DocumentNumberService::class);
        $posting = app(PostingService::class);

        $supplies = $this->account('50203010');
        $travel = $this->account('50201010');
        $dueBir = $this->account('20201010');

        $plans = [
            [
                'payee' => 'Cotabato Office Solutions, Inc.',
                'date' => '2026-07-06',
                'particulars' => 'Procurement of office supplies for the second semester',
                'account' => $supplies,
                'gross' => '48000.00',
                'withholding' => '480.00',
                'reference' => 'LBP Check 0091774',
                'paid' => '2026-07-14',
            ],
            [
                'payee' => 'Amina P. Macarambon',
                'date' => '2026-07-10',
                'particulars' => 'Reimbursement of local travelling expenses, Cotabato to Marawi',
                'account' => $travel,
                'gross' => '9800.00',
                'withholding' => '0.00',
                'reference' => 'LBP Check 0091802',
                'paid' => '2026-07-21',
            ],
            [
                'payee' => 'Bangsamoro Printing Press',
                'date' => '2026-07-15',
                'particulars' => 'Printing of accountable forms and official receipts',
                'account' => $supplies,
                'gross' => '26500.00',
                'withholding' => '265.00',
                'reference' => null,
                'paid' => null,
            ],
        ];

        foreach ($plans as $plan) {
            $payee = Payee::where('name', $plan['payee'])->firstOrFail();

            DB::transaction(function () use ($plan, $payee, $numbers, $posting, $dueBir): void {
                $ors = ObligationRequest::create([
                    'ors_no' => $numbers->next('ors', $this->fundCluster->id, Carbon::parse($plan['date'])),
                    'fund_cluster_id' => $this->fundCluster->id,
                    'date' => $plan['date'],
                    'payee_id' => $payee->id,
                    'office' => 'Finance and Budget Division',
                    'particulars' => $plan['particulars'],
                    'status' => 'draft',
                    'total_amount' => $plan['gross'],
                    'requested_by' => $this->accountant->id,
                ]);

                $ors->lines()->create([
                    'account_id' => $plan['account']->id,
                    'amount' => $plan['gross'],
                    'line_no' => 1,
                ]);

                $ors->forceFill(['status' => 'obligated'])->save();

                $net = bcsub($plan['gross'], $plan['withholding'], 2);

                $dv = DisbursementVoucher::create([
                    'dv_no' => $numbers->next('dv', $this->fundCluster->id, Carbon::parse($plan['date'])),
                    'fund_cluster_id' => $this->fundCluster->id,
                    'date' => $plan['date'],
                    'payee_id' => $payee->id,
                    'obligation_request_id' => $ors->id,
                    'particulars' => $plan['particulars'],
                    'mode_of_payment' => 'check',
                    'gross_amount' => $plan['gross'],
                    'total_deductions' => $plan['withholding'],
                    'net_amount' => $net,
                    'status' => 'draft',
                ]);

                $dv->lines()->create([
                    'account_id' => $plan['account']->id,
                    'amount' => $plan['gross'],
                    'line_no' => 1,
                ]);

                if (bccomp($plan['withholding'], '0.00', 2) === 1) {
                    $dv->deductions()->create([
                        'account_id' => $dueBir->id,
                        'description' => 'Withholding tax on purchases (1%)',
                        'amount' => $plan['withholding'],
                        'line_no' => 1,
                    ]);
                }

                // The third voucher is deliberately left awaiting approval so
                // the disbursement screens show more than one state.
                if ($plan['paid'] === null) {
                    $dv->forceFill([
                        'status' => 'for_approval',
                        'certified_by' => $this->accountant->id,
                    ])->save();

                    return;
                }

                $dv->forceFill([
                    'status' => 'paid',
                    'certified_by' => $this->accountant->id,
                    'approved_by' => $this->accountant->id,
                    'payment_date' => $plan['paid'],
                    'payment_reference' => $plan['reference'],
                    'bank_account_id' => $this->bankAccount->id,
                ])->save();

                $this->post($posting->draftFromDisbursement($dv->fresh(), $this->accountant));
            });
        }
    }

    /**
     * A directly-entered adjusting entry, left as a draft so the general
     * ledger module shows both states.
     */
    private function adjustingEntry(): void
    {
        DB::transaction(function (): void {
            $jev = JournalEntryVoucher::create([
                'jev_no' => app(DocumentNumberService::class)->next('jev', $this->fundCluster->id, Carbon::parse('2026-07-31')),
                'fund_cluster_id' => $this->fundCluster->id,
                'date' => '2026-07-31',
                'particulars' => 'Set up petty cash fund for the Finance and Budget Division',
                'journal_type' => 'GJ',
                'status' => 'draft',
                'prepared_by' => $this->accountant->id,
            ]);

            $jev->lines()->createMany([
                ['account_id' => $this->account('10101020')->id, 'debit' => '5000.00', 'credit' => '0.00', 'line_no' => 1],
                ['account_id' => $this->account('10101010')->id, 'debit' => '0.00', 'credit' => '5000.00', 'line_no' => 2],
            ]);
        });
    }

    private function post(JournalEntryVoucher $jev): void
    {
        app(PostingService::class)->post($jev->fresh(), $this->accountant);
    }

    private function account(string $code): Account
    {
        return Account::where('code', $code)->firstOrFail();
    }
}
