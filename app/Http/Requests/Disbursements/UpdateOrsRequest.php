<?php

namespace App\Http\Requests\Disbursements;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateOrsRequest extends FormRequest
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
     * Get the validation rules that apply to the request.
     *
     * @return array<string, \Illuminate\Contracts\Validation\ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'fund_cluster_id' => [
                'required',
                Rule::exists('fund_clusters', 'id')->where('is_active', true),
            ],
            'date' => ['required', 'date'],
            'payee_id' => [
                'required',
                Rule::exists('payees', 'id')->where('is_active', true),
            ],
            'office' => ['nullable', 'string', 'max:255'],
            'address' => ['nullable', 'string', 'max:255'],
            'particulars' => ['required', 'string'],
            'lines' => ['required', 'array', 'min:1'],
            'lines.*.account_id' => [
                'required',
                Rule::exists('accounts', 'id')->where('is_active', true)->where('is_postable', true),
            ],
            'lines.*.amount' => ['required', 'numeric', 'decimal:0,2', 'gt:0'],
        ];
    }

    /**
     * Get custom messages for validator errors.
     *
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'lines.required' => 'At least one line item is required.',
            'lines.min' => 'At least one line item is required.',
            'lines.*.account_id.required' => 'Select an account for each line.',
            'lines.*.account_id.exists' => 'The selected account must be active and postable.',
            'lines.*.amount.required' => 'Enter an amount for each line.',
            'lines.*.amount.gt' => 'Line amounts must be greater than zero.',
        ];
    }
}
