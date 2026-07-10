<?php

namespace App\Http\Requests\Disbursements;

use App\Models\DisbursementVoucher;
use Illuminate\Validation\Rule;

class UpdateDvRequest extends StoreDvRequest
{
    /**
     * Only draft DVs may be updated. Role checks are enforced by middleware.
     */
    public function authorize(): bool
    {
        $dv = $this->route('dv');

        return $dv instanceof DisbursementVoucher && $dv->status === 'draft';
    }

    /**
     * Same as store, except the fund cluster is immutable after numbering, so
     * the obligation request is checked against the DV's own fund cluster.
     *
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        /** @var DisbursementVoucher $dv */
        $dv = $this->route('dv');

        $rules = parent::rules();

        unset($rules['fund_cluster_id']);

        $rules['obligation_request_id'] = [
            'nullable',
            Rule::exists('obligation_requests', 'id')
                ->where('status', 'obligated')
                ->where('fund_cluster_id', $dv->fund_cluster_id),
        ];

        return $rules;
    }

    protected function currentDvId(): ?int
    {
        $dv = $this->route('dv');

        return $dv instanceof DisbursementVoucher ? $dv->id : null;
    }
}
