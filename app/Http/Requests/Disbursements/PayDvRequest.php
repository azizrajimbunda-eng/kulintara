<?php

namespace App\Http\Requests\Disbursements;

use App\Models\DisbursementVoucher;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class PayDvRequest extends FormRequest
{
    /**
     * Only approved DVs may be paid. Role checks are enforced by middleware.
     */
    public function authorize(): bool
    {
        $dv = $this->route('dv');

        return $dv instanceof DisbursementVoucher && $dv->status === 'approved';
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        /** @var DisbursementVoucher $dv */
        $dv = $this->route('dv');

        return [
            'payment_date' => ['required', 'date'],
            'payment_reference' => ['required', 'string', 'max:255'],
            'bank_account_id' => [
                $dv->mode_of_payment === 'cash' ? 'nullable' : 'required',
                Rule::exists('bank_accounts', 'id')->where('fund_cluster_id', $dv->fund_cluster_id),
            ],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return [
            'payment_date' => 'payment date',
            'payment_reference' => 'payment reference',
            'bank_account_id' => 'bank account',
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'bank_account_id.exists' => 'The selected bank account must belong to the same fund cluster as the DV.',
        ];
    }
}
