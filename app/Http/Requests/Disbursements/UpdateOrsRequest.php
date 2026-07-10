<?php

namespace App\Http\Requests\Disbursements;

class UpdateOrsRequest extends StoreOrsRequest
{
    /**
     * Determine if the user is authorized to make this request.
     * Role checks are handled by the route middleware; the draft-only
     * status guard lives in the controller.
     */
    public function authorize(): bool
    {
        return true;
    }

    /**
     * Same as store, except the fund cluster is immutable after numbering
     * (ors_no encodes it).
     *
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        $rules = parent::rules();

        unset($rules['fund_cluster_id']);

        return $rules;
    }
}
