<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\TogglePeriodRequest;
use App\Models\AccountingPeriod;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\DB;
use Inertia\Inertia;
use Inertia\Response;

class PeriodController extends Controller
{
    /**
     * List accounting periods grouped by year (newest year first).
     */
    public function index(): Response
    {
        $periods = AccountingPeriod::query()
            ->orderByDesc('year')
            ->orderBy('month')
            ->get(['id', 'year', 'month', 'status']);

        return Inertia::render('admin/Periods', [
            'periods' => $periods,
        ]);
    }

    /**
     * Toggle a period: create it open when missing, otherwise flip open/closed.
     */
    public function toggle(TogglePeriodRequest $request): RedirectResponse
    {
        $data = $request->validated();

        $message = DB::transaction(function () use ($data) {
            $period = AccountingPeriod::query()
                ->where('year', $data['year'])
                ->where('month', $data['month'])
                ->lockForUpdate()
                ->first();

            if ($period === null) {
                AccountingPeriod::create([
                    'year' => $data['year'],
                    'month' => $data['month'],
                    'status' => 'open',
                ]);
            } else {
                $period->update(['status' => $period->isOpen() ? 'closed' : 'open']);
            }

            $status = $period === null ? 'open' : $period->status;

            return sprintf('Period %04d-%02d is now %s.', $data['year'], $data['month'], $status);
        });

        return redirect()
            ->route('admin.periods')
            ->with('success', $message);
    }
}
