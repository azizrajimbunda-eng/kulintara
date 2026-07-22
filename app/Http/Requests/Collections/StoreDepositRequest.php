<?php

namespace App\Http\Requests\Collections;

use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreDepositRequest extends FormRequest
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
            'bank_account_id' => [
                'required',
                Rule::exists('bank_accounts', 'id')->where('is_active', true),
            ],
            'date' => ['required', 'date'],
            'reference' => ['nullable', 'string', 'max:255'],
            'official_receipt_ids' => ['required', 'array', 'min:1'],
            'official_receipt_ids.*' => ['required', 'integer', Rule::exists('official_receipts', 'id')],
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
            'bank_account_id.exists' => 'Select an active bank account.',
            'official_receipt_ids.required' => 'Select at least one official receipt to deposit.',
            'official_receipt_ids.min' => 'Select at least one official receipt to deposit.',
        ];
    }
}
