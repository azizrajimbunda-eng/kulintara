<?php

namespace App\Http\Requests\Collections;

use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreOfficialReceiptRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        return true;
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'or_no' => ['required', 'string', 'max:50', 'unique:official_receipts,or_no'],
            'fund_cluster_id' => ['required', Rule::exists('fund_clusters', 'id')],
            'date' => ['required', 'date'],
            'payer_name' => ['required', 'string', 'max:255'],
            'payer_address' => ['nullable', 'string', 'max:255'],
            'mode' => ['required', Rule::in(['cash', 'check'])],
            'check_details' => ['nullable', 'required_if:mode,check', 'string', 'max:255'],
            'lines' => ['required', 'array', 'min:1'],
            'lines.*.account_id' => [
                'required',
                Rule::exists('accounts', 'id')->where('is_postable', true)->where('is_active', true),
            ],
            'lines.*.amount' => ['required', 'numeric', 'gt:0', 'regex:/^\d+(\.\d{1,2})?$/'],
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
            'lines.required' => 'At least one nature-of-collection line is required.',
            'lines.*.account_id.required' => 'Each line requires an account.',
            'lines.*.account_id.exists' => 'Each line requires an active, postable account.',
            'lines.*.amount.required' => 'Each line requires an amount.',
            'lines.*.amount.gt' => 'Line amounts must be greater than zero.',
            'lines.*.amount.regex' => 'Line amounts may have at most two decimal places.',
            'check_details.required_if' => 'Check details are required for check collections.',
        ];
    }
}
