<?php

namespace App\Http\Controllers;

use App\Models\DisbursementVoucher;
use App\Models\OfficialReceipt;
use App\Support\Decimal;
use Illuminate\Support\Facades\DB;
use Inertia\Inertia;
use Inertia\Response;

class DashboardController extends Controller
{
    /**
     * Render the dashboard with this-month stats and recent documents.
     */
    public function __invoke(): Response
    {
        $startOfMonth = now()->startOfMonth();
        $endOfMonth = now()->endOfMonth();

        $collectionsThisMonth = OfficialReceipt::query()
            ->where('status', 'issued')
            ->whereBetween('date', [$startOfMonth, $endOfMonth])
            ->pluck('total_amount')
            ->reduce(fn (string $carry, $amount): string => bcadd($carry, (string) $amount, 2), '0.00');

        $disbursementsThisMonth = DisbursementVoucher::query()
            ->where('status', 'paid')
            ->whereBetween('payment_date', [$startOfMonth, $endOfMonth])
            ->pluck('net_amount')
            ->reduce(fn (string $carry, $amount): string => bcadd($carry, (string) $amount, 2), '0.00');

        $cashTotals = DB::table('journal_entry_lines')
            ->join('journal_entry_vouchers', 'journal_entry_vouchers.id', '=', 'journal_entry_lines.journal_entry_voucher_id')
            ->join('accounts', 'accounts.id', '=', 'journal_entry_lines.account_id')
            ->where('journal_entry_vouchers.status', 'posted')
            ->where('accounts.code', 'like', '101%')
            ->selectRaw('COALESCE(SUM(journal_entry_lines.debit), 0) as total_debit, COALESCE(SUM(journal_entry_lines.credit), 0) as total_credit')
            ->first();

        $cashPosition = bcsub(
            Decimal::fromAggregate($cashTotals->total_debit),
            Decimal::fromAggregate($cashTotals->total_credit),
            2
        );

        $pendingDvs = DisbursementVoucher::query()
            ->whereIn('status', ['draft', 'for_approval', 'approved'])
            ->count();

        $recentDvs = DisbursementVoucher::query()
            ->with('payee:id,name')
            ->orderByDesc('created_at')
            ->orderByDesc('id')
            ->take(5)
            ->get()
            ->map(fn (DisbursementVoucher $dv): array => [
                'id' => $dv->id,
                'dv_no' => $dv->dv_no,
                'date' => $dv->date->toDateString(),
                'payee' => $dv->payee?->name,
                'net_amount' => $dv->net_amount,
                'status' => $dv->status,
            ]);

        $recentOrs = OfficialReceipt::query()
            ->orderByDesc('created_at')
            ->orderByDesc('id')
            ->take(5)
            ->get()
            ->map(fn (OfficialReceipt $or): array => [
                'id' => $or->id,
                'or_no' => $or->or_no,
                'date' => $or->date->toDateString(),
                'payer_name' => $or->payer_name,
                'total_amount' => $or->total_amount,
                'status' => $or->status,
            ]);

        return Inertia::render('Dashboard', [
            'stats' => [
                'collections_this_month' => $collectionsThisMonth,
                'disbursements_this_month' => $disbursementsThisMonth,
                'cash_position' => $cashPosition,
                'pending_dvs' => $pendingDvs,
            ],
            'recent_dvs' => $recentDvs,
            'recent_ors' => $recentOrs,
        ]);
    }
}
