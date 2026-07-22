<?php

namespace App\Http\Requests\Admin;

use App\Models\Account;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateAccountRequest extends FormRequest
{
    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'code' => [
                'required',
                'string',
                'regex:/^[1-5][0-9]{7}$/',
                Rule::unique(Account::class)->ignore($this->route('account')),
            ],
            'title' => ['required', 'string', 'max:255'],
            'normal_balance' => ['required', 'string', Rule::in(['debit', 'credit'])],
            'is_contra' => ['boolean'],
            'is_postable' => ['boolean'],
            'is_active' => ['boolean'],
            'description' => ['nullable', 'string', 'max:1000'],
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
            'code.regex' => 'The code must be an 8-digit RCA code starting with 1–5.',
        ];
    }
}
