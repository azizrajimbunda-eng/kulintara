<?php

namespace App\Http\Requests\Disbursements;

use App\Models\DisbursementVoucher;
use App\Models\ObligationRequest;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

class StoreDvRequest extends FormRequest
{
    /**
     * Role checks are enforced by route middleware.
     */
    public function authorize(): bool
    {
        return true;
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'fund_cluster_id' => ['required', Rule::exists('fund_clusters', 'id')],
            'date' => ['required', 'date'],
            'payee_id' => ['required', Rule::exists('payees', 'id')],
            'obligation_request_id' => [
                'nullable',
                Rule::exists('obligation_requests', 'id')
                    ->where('status', 'obligated')
                    ->where('fund_cluster_id', (int) $this->input('fund_cluster_id')),
            ],
            'particulars' => ['required', 'string'],
            'mode_of_payment' => ['required', Rule::in(['check', 'ada', 'cash'])],
            'lines' => ['required', 'array', 'min:1'],
            'lines.*.account_id' => ['required', Rule::exists('accounts', 'id')],
            'lines.*.amount' => ['required', 'numeric', 'decimal:0,2', 'gt:0'],
            'deductions' => ['nullable', 'array'],
            'deductions.*.account_id' => ['required', Rule::exists('accounts', 'id')],
            'deductions.*.description' => ['required', 'string', 'max:255'],
            'deductions.*.amount' => ['required', 'numeric', 'decimal:0,2', 'gt:0'],
        ];
    }

    /**
     * Ensure the net amount (gross - deductions) is greater than zero.
     *
     * @return array<int, callable(Validator): void>
     */
    public function after(): array
    {
        return [
            function (Validator $validator): void {
                if ($validator->errors()->isNotEmpty()) {
                    return;
                }

                $gross = '0.00';

                foreach ((array) $this->input('lines', []) as $line) {
                    $gross = bcadd($gross, (string) ($line['amount'] ?? '0'), 2);
                }

                $deductions = '0.00';

                foreach ((array) $this->input('deductions', []) as $deduction) {
                    $deductions = bcadd($deductions, (string) ($deduction['amount'] ?? '0'), 2);
                }

                if (bccomp(bcsub($gross, $deductions, 2), '0', 2) !== 1) {
                    $validator->errors()->add(
                        'deductions',
                        'The net amount (gross amount less deductions) must be greater than zero.'
                    );

                    return;
                }

                $this->checkObligationBalance($validator, $gross);
            },
        ];
    }

    /**
     * The DV's gross amount may not exceed what is left of the obligation:
     * the ORS total less the gross of every other non-cancelled DV charged
     * against it.
     */
    private function checkObligationBalance(Validator $validator, string $gross): void
    {
        $orsId = $this->input('obligation_request_id');

        if ($orsId === null || $orsId === '') {
            return;
        }

        $ors = ObligationRequest::find($orsId);

        if ($ors === null) {
            return; // the exists rule already flags this
        }

        $charged = (string) DisbursementVoucher::query()
            ->where('obligation_request_id', $ors->id)
            ->where('status', '!=', 'cancelled')
            ->when($this->currentDvId(), fn ($query, $id) => $query->whereKeyNot($id))
            ->sum('gross_amount');

        $remaining = bcsub((string) $ors->total_amount, $charged, 2);

        if (bccomp($gross, $remaining, 2) === 1) {
            $validator->errors()->add(
                'obligation_request_id',
                "The gross amount ({$gross}) exceeds the remaining balance ({$remaining}) of obligation request {$ors->ors_no}."
            );
        }
    }

    /**
     * The DV being edited, so its own gross is not counted against the
     * obligation. Null on create.
     */
    protected function currentDvId(): ?int
    {
        return null;
    }

    /**
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return [
            'fund_cluster_id' => 'fund cluster',
            'payee_id' => 'payee',
            'obligation_request_id' => 'obligation request',
            'mode_of_payment' => 'mode of payment',
            'lines.*.account_id' => 'account',
            'lines.*.amount' => 'amount',
            'deductions.*.account_id' => 'account',
            'deductions.*.description' => 'description',
            'deductions.*.amount' => 'amount',
        ];
    }
}
