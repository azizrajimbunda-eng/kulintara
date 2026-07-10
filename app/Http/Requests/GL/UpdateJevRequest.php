<?php

namespace App\Http\Requests\GL;

/**
 * Updating a draft JEV accepts the same payload as creating one, except the
 * fund cluster is immutable after numbering (jev_no encodes it) — the status
 * guard lives in the controller.
 */
class UpdateJevRequest extends StoreJevRequest
{
    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        $rules = parent::rules();

        unset($rules['fund_cluster_id']);

        return $rules;
    }
}
