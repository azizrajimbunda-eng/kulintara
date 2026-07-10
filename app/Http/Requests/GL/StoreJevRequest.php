<?php

namespace App\Http\Requests\GL;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

class StoreJevRequest extends FormRequest
{
    /**
     * Role checks are handled by the route middleware.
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
            'fund_cluster_id' => ['required', 'integer', Rule::exists('fund_clusters', 'id')],
            'date' => ['required', 'date'],
            'journal_type' => ['required', Rule::in(['GJ', 'CRJ', 'CDJ', 'CkDJ'])],
            'particulars' => ['required', 'string', 'max:2000'],
            'lines' => ['required', 'array', 'min:2'],
            'lines.*.account_id' => [
                'required',
                'integer',
                Rule::exists('accounts', 'id')->where('is_active', true)->where('is_postable', true),
            ],
            'lines.*.debit' => ['nullable', 'numeric', 'decimal:0,2', 'min:0', 'max:9999999999999.99'],
            'lines.*.credit' => ['nullable', 'numeric', 'decimal:0,2', 'min:0', 'max:9999999999999.99'],
            'lines.*.particulars' => ['nullable', 'string', 'max:255'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'lines.min' => 'A journal entry needs at least two lines.',
            'lines.*.account_id.required' => 'Every line needs an account.',
            'lines.*.account_id.exists' => 'The selected account is not an active, postable account.',
        ];
    }

    /**
     * Cross-field checks: each line carries exactly one of debit/credit > 0
     * and the voucher balances (Σdebit == Σcredit), using bcmath.
     *
     * @return array<int, callable(Validator): void>
     */
    public function after(): array
    {
        return [
            function (Validator $validator): void {
                $lines = $this->input('lines');

                if (! is_array($lines) || count($lines) < 2) {
                    return; // base rules already flag this
                }

                $totalDebit = '0.00';
                $totalCredit = '0.00';
                $linesUsable = true;

                foreach (array_values($lines) as $index => $line) {
                    $debit = self::normalizeAmount(is_array($line) ? ($line['debit'] ?? null) : null);
                    $credit = self::normalizeAmount(is_array($line) ? ($line['credit'] ?? null) : null);

                    if ($debit === null || $credit === null) {
                        // The decimal rule normally rejects these first, but
                        // never let an unrepresentable amount pass silently —
                        // lines() would coerce it to 0.00.
                        $validator->errors()->add(
                            'lines.'.$index.'.'.($debit === null ? 'debit' : 'credit'),
                            'Amounts must be plain decimal numbers with up to two decimal places.'
                        );
                        $linesUsable = false;

                        continue;
                    }

                    $debitPositive = bccomp($debit, '0', 2) === 1;
                    $creditPositive = bccomp($credit, '0', 2) === 1;

                    if ($debitPositive === $creditPositive) {
                        $validator->errors()->add(
                            "lines.{$index}",
                            'Each line must have exactly one of debit or credit greater than zero.'
                        );
                        $linesUsable = false;

                        continue;
                    }

                    $totalDebit = bcadd($totalDebit, $debit, 2);
                    $totalCredit = bcadd($totalCredit, $credit, 2);
                }

                if ($linesUsable && bccomp($totalDebit, $totalCredit, 2) !== 0) {
                    $validator->errors()->add(
                        'lines',
                        "The entry is not balanced: total debit ({$totalDebit}) does not equal total credit ({$totalCredit})."
                    );
                }
            },
        ];
    }

    /**
     * The validated lines with debit/credit normalized to scale-2 decimal strings.
     *
     * @return list<array{account_id: int, debit: string, credit: string, particulars: string|null}>
     */
    public function lines(): array
    {
        return array_values(array_map(
            fn (array $line): array => [
                'account_id' => (int) $line['account_id'],
                'debit' => self::normalizeAmount($line['debit'] ?? null) ?? '0.00',
                'credit' => self::normalizeAmount($line['credit'] ?? null) ?? '0.00',
                'particulars' => $line['particulars'] ?? null,
            ],
            $this->validated()['lines']
        ));
    }

    /**
     * Coerce an incoming amount into a plain, bcmath-safe scale-2 decimal
     * string. Returns null when the value cannot be represented as one.
     */
    private static function normalizeAmount(mixed $value): ?string
    {
        if ($value === null || $value === '') {
            return '0.00';
        }

        if (is_int($value)) {
            $value = (string) $value;
        } elseif (is_float($value)) {
            $value = number_format($value, 2, '.', '');
        } elseif (! is_string($value)) {
            return null;
        }

        if (preg_match('/^\d{1,13}(\.\d{1,2})?$/', $value) !== 1) {
            return null;
        }

        return bcadd($value, '0', 2);
    }
}
