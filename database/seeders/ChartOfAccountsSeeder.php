<?php

namespace Database\Seeders;

use App\Models\Account;
use Illuminate\Database\Seeder;

/**
 * Revised Chart of Accounts (RCA) seeder — GAM for NGAs, 8-digit UACS object codes.
 *
 * IMPORTANT: This is a WORKING SUBSET of the COA Revised Chart of Accounts
 * (COA Circular No. 2013-002, as amended). Codes and titles here are a practical
 * starting set for BARMM ministries/offices/agencies and MUST be verified against
 * the latest COA RCA issuances/updates before production use. Additional accounts
 * can be added through the Admin > Chart of Accounts module.
 *
 * Row format: [code, title] or [code, title, true] where the third element marks
 * a contra account (e.g. Accumulated Depreciation, Allowance for Impairment).
 * account_group is derived from the first digit (1 asset, 2 liability, 3 equity,
 * 4 income, 5 expense); normal_balance follows the group (asset/expense = debit,
 * liability/equity/income = credit) and is flipped for contra accounts.
 */
class ChartOfAccountsSeeder extends Seeder
{
    public function run(): void
    {
        $groups = [
            '1' => 'asset',
            '2' => 'liability',
            '3' => 'equity',
            '4' => 'income',
            '5' => 'expense',
        ];

        $rows = [];

        foreach ($this->accounts() as $account) {
            [$code, $title] = $account;
            $isContra = $account[2] ?? false;

            $group = $groups[substr($code, 0, 1)];
            $normalBalance = in_array($group, ['asset', 'expense'], true) ? 'debit' : 'credit';

            if ($isContra) {
                $normalBalance = $normalBalance === 'debit' ? 'credit' : 'debit';
            }

            $rows[] = [
                'code' => $code,
                'title' => $title,
                'account_group' => $group,
                'normal_balance' => $normalBalance,
                'is_contra' => $isContra,
                'is_postable' => true,
                'is_active' => true,
            ];
        }

        foreach (array_chunk($rows, 100) as $chunk) {
            Account::upsert(
                $chunk,
                ['code'],
                ['title', 'account_group', 'normal_balance', 'is_contra', 'is_postable', 'is_active'],
            );
        }
    }

    /**
     * @return array<int, array{0: string, 1: string, 2?: bool}>
     */
    private function accounts(): array
    {
        return [
            // ---------------------------------------------------------------
            // ASSETS (1)
            // ---------------------------------------------------------------
            // Cash and Cash Equivalents
            ['10101010', 'Cash - Collecting Officers'],
            ['10101020', 'Petty Cash'],
            ['10102010', 'Cash in Bank - Local Currency, Bangko Sentral ng Pilipinas'],
            ['10102020', 'Cash in Bank - Local Currency, Current Account'],
            ['10102030', 'Cash in Bank - Local Currency, Savings Account'],
            ['10103010', 'Cash in Bank - Foreign Currency, Current Account'],
            ['10103020', 'Cash in Bank - Foreign Currency, Savings Account'],
            ['10104010', 'Cash - Treasury/Agency Deposit, Regular'],
            ['10104020', 'Cash - Treasury/Agency Deposit, Special Account'],
            ['10104030', 'Cash - Treasury/Agency Deposit, Trust'],
            ['10104040', 'Cash - Modified Disbursement System (MDS), Regular'],
            ['10104050', 'Cash - Modified Disbursement System (MDS), Special Account'],
            ['10104060', 'Cash - Modified Disbursement System (MDS), Trust'],
            ['10104070', 'Cash - Tax Remittance Advice'],
            ['10105010', 'Time Deposits - Local Currency'],

            // Receivables
            ['10301010', 'Accounts Receivable'],
            ['10301011', 'Allowance for Impairment - Accounts Receivable', true],
            ['10301020', 'Notes Receivable'],
            ['10301050', 'Interests Receivable'],
            ['10301070', 'Loans Receivable - Others'],
            // Inter-Agency Receivables
            ['10303010', 'Due from National Government Agencies'],
            ['10303020', 'Due from Government-Owned and/or Controlled Corporations'],
            ['10303030', 'Due from Local Government Units'],
            // Intra-Agency Receivables
            ['10304010', 'Due from Central Office'],
            ['10304020', 'Due from Bureaus'],
            ['10304030', 'Due from Regional Offices'],
            ['10304040', 'Due from Operating Units'],
            // Other Receivables
            ['10305010', 'Receivables - Disallowances/Charges'],
            ['10305020', 'Due from Officers and Employees'],
            ['10305030', 'Due from Non-Government Organizations/People\'s Organizations'],
            ['10305990', 'Other Receivables'],

            // Inventories
            ['10404010', 'Office Supplies Inventory'],
            ['10404020', 'Accountable Forms, Plates and Stickers Inventory'],
            ['10404030', 'Non-Accountable Forms Inventory'],
            ['10404050', 'Food Supplies Inventory'],
            ['10404060', 'Drugs and Medicines Inventory'],
            ['10404070', 'Medical, Dental and Laboratory Supplies Inventory'],
            ['10404080', 'Fuel, Oil and Lubricants Inventory'],
            ['10404110', 'Textbooks and Instructional Materials Inventory'],
            ['10404990', 'Other Supplies and Materials Inventory'],
            ['10405010', 'Semi-Expendable Machinery'],
            ['10405020', 'Semi-Expendable Office Equipment'],
            ['10405030', 'Semi-Expendable Information and Communications Technology Equipment'],
            ['10406010', 'Semi-Expendable Furniture and Fixtures'],

            // Property, Plant and Equipment (with Accumulated Depreciation contras)
            ['10601010', 'Land'],
            ['10603010', 'Road Networks'],
            ['10603011', 'Accumulated Depreciation - Road Networks', true],
            ['10604010', 'Buildings'],
            ['10604011', 'Accumulated Depreciation - Buildings', true],
            ['10604990', 'Other Structures'],
            ['10604991', 'Accumulated Depreciation - Other Structures', true],
            ['10605010', 'Machinery'],
            ['10605011', 'Accumulated Depreciation - Machinery', true],
            ['10605020', 'Office Equipment'],
            ['10605021', 'Accumulated Depreciation - Office Equipment', true],
            ['10605030', 'Information and Communication Technology Equipment'],
            ['10605031', 'Accumulated Depreciation - Information and Communication Technology Equipment', true],
            ['10605070', 'Communication Equipment'],
            ['10605071', 'Accumulated Depreciation - Communication Equipment', true],
            ['10605110', 'Medical Equipment'],
            ['10605111', 'Accumulated Depreciation - Medical Equipment', true],
            ['10605990', 'Other Machinery and Equipment'],
            ['10605991', 'Accumulated Depreciation - Other Machinery and Equipment', true],
            ['10606010', 'Motor Vehicles'],
            ['10606011', 'Accumulated Depreciation - Motor Vehicles', true],
            ['10607010', 'Furniture and Fixtures'],
            ['10607011', 'Accumulated Depreciation - Furniture and Fixtures', true],
            ['10607020', 'Books'],
            ['10607021', 'Accumulated Depreciation - Books', true],
            ['10610020', 'Construction in Progress - Infrastructure Assets'],
            ['10610030', 'Construction in Progress - Buildings and Other Structures'],

            // Intangible Assets
            ['10801020', 'Computer Software'],
            ['10801021', 'Accumulated Amortization - Computer Software', true],

            // Advances, Prepayments and Other Assets
            ['19901010', 'Advances for Operating Expenses'],
            ['19901020', 'Advances for Payroll'],
            ['19901030', 'Advances to Special Disbursing Officer'],
            ['19901040', 'Advances to Officers and Employees'],
            ['19902010', 'Advances to Contractors'],
            ['19902020', 'Prepaid Rent'],
            ['19902050', 'Prepaid Insurance'],
            ['19902990', 'Other Prepayments'],
            ['19903010', 'Deposit on Letters of Credit'],
            ['19903020', 'Guaranty Deposits'],
            ['19999990', 'Other Assets'],

            // ---------------------------------------------------------------
            // LIABILITIES (2)
            // ---------------------------------------------------------------
            ['20101010', 'Accounts Payable'],
            ['20101020', 'Due to Officers and Employees'],
            ['20102030', 'Loans Payable - Domestic'],
            // Inter-Agency Payables
            ['20201010', 'Due to BIR'],
            ['20201020', 'Due to GSIS'],
            ['20201030', 'Due to Pag-IBIG'],
            ['20201040', 'Due to PhilHealth'],
            ['20201050', 'Due to NGAs'],
            ['20201060', 'Due to GOCCs'],
            ['20201070', 'Due to LGUs'],
            // Intra-Agency Payables
            ['20301010', 'Due to Central Office'],
            ['20301020', 'Due to Bureaus'],
            ['20301030', 'Due to Regional Offices'],
            ['20301040', 'Due to Operating Units'],
            // Trust Liabilities
            ['20401010', 'Trust Liabilities'],
            ['20401040', 'Guaranty/Security Deposits Payable'],
            // Deferred Credits / Other Payables
            ['20501990', 'Other Deferred Credits'],
            ['29999990', 'Other Payables'],

            // ---------------------------------------------------------------
            // EQUITY (3)
            // ---------------------------------------------------------------
            ['30101010', 'Government Equity'],
            ['30301010', 'Revenue and Expense Summary'],

            // ---------------------------------------------------------------
            // INCOME (4)
            // ---------------------------------------------------------------
            // Tax Revenue
            ['40101010', 'Income Tax'],
            ['40103010', 'Import Duties'],
            ['40103020', 'Excise Tax'],
            ['40104990', 'Other Taxes'],
            // Service Income
            ['40201010', 'Permit Fees'],
            ['40201020', 'Registration Fees'],
            ['40201030', 'Registration Plates, Tags and Stickers Fees'],
            ['40201040', 'Clearance and Certification Fees'],
            ['40201050', 'Franchising Fees'],
            ['40201060', 'Licensing Fees'],
            ['40201070', 'Supervision and Regulation Enforcement Fees'],
            ['40201090', 'Legal Fees'],
            ['40201100', 'Inspection Fees'],
            ['40201110', 'Verification and Authentication Fees'],
            ['40201130', 'Processing Fees'],
            ['40201140', 'Fines and Penalties - Service Income'],
            ['40201990', 'Other Service Income'],
            // Business Income
            ['40202010', 'School Fees'],
            ['40202020', 'Affiliation Fees'],
            ['40202030', 'Examination Fees'],
            ['40202040', 'Seminar/Training Fees'],
            ['40202050', 'Rent/Lease Income'],
            ['40202160', 'Sales Revenue'],
            ['40202210', 'Interest Income'],
            ['40202990', 'Other Business Income'],
            // Assistance and Subsidy
            ['40301010', 'Subsidy from National Government'],
            ['40301020', 'Subsidy from Central Office'],
            ['40301030', 'Subsidy from Regional Office/Staff Bureaus'],
            // Shares, Grants and Donations
            ['40402010', 'Income from Grants and Donations in Cash'],
            ['40402020', 'Income from Grants and Donations in Kind'],
            // Miscellaneous Income
            ['40603990', 'Miscellaneous Income'],

            // ---------------------------------------------------------------
            // EXPENSES (5)
            // ---------------------------------------------------------------
            // Personnel Services - Salaries and Wages
            ['50101010', 'Salaries and Wages - Regular'],
            ['50101020', 'Salaries and Wages - Casual/Contractual'],
            // Personnel Services - Other Compensation
            ['50102010', 'Personal Economic Relief Allowance (PERA)'],
            ['50102020', 'Representation Allowance (RA)'],
            ['50102030', 'Transportation Allowance (TA)'],
            ['50102040', 'Clothing/Uniform Allowance'],
            ['50102100', 'Honoraria'],
            ['50102110', 'Hazard Pay'],
            ['50102120', 'Longevity Pay'],
            ['50102130', 'Overtime and Night Pay'],
            ['50102140', 'Year End Bonus'],
            ['50102150', 'Cash Gift'],
            ['50102990', 'Other Bonuses and Allowances'],
            // Personnel Services - Personnel Benefit Contributions
            ['50103010', 'Retirement and Life Insurance Premiums'],
            ['50103020', 'Pag-IBIG Contributions'],
            ['50103030', 'PhilHealth Contributions'],
            ['50103040', 'Employees Compensation Insurance Premiums'],
            // Personnel Services - Other Personnel Benefits
            ['50104030', 'Terminal Leave Benefits'],
            ['50104990', 'Other Personnel Benefits'],
            // MOOE - Traveling Expenses
            ['50201010', 'Traveling Expenses - Local'],
            ['50201020', 'Traveling Expenses - Foreign'],
            // MOOE - Training and Scholarship Expenses
            ['50202010', 'Training Expenses'],
            ['50202020', 'Scholarship Grants/Expenses'],
            // MOOE - Supplies and Materials Expenses
            ['50203010', 'Office Supplies Expenses'],
            ['50203020', 'Accountable Forms Expenses'],
            ['50203050', 'Food Supplies Expenses'],
            ['50203070', 'Drugs and Medicines Expenses'],
            ['50203080', 'Medical, Dental and Laboratory Supplies Expenses'],
            ['50203090', 'Fuel, Oil and Lubricants Expenses'],
            ['50203210', 'Semi-Expendable Machinery and Equipment Expenses'],
            ['50203220', 'Semi-Expendable Furniture, Fixtures and Books Expenses'],
            ['50203990', 'Other Supplies and Materials Expenses'],
            // MOOE - Utility Expenses
            ['50204010', 'Water Expenses'],
            ['50204020', 'Electricity Expenses'],
            // MOOE - Communication Expenses
            ['50205010', 'Postage and Courier Services'],
            ['50205020', 'Telephone Expenses'],
            ['50205030', 'Internet Subscription Expenses'],
            ['50205040', 'Cable, Satellite, Telegraph and Radio Expenses'],
            // MOOE - Awards/Rewards, Extraordinary and Miscellaneous
            ['50206010', 'Awards/Rewards Expenses'],
            ['50210030', 'Extraordinary and Miscellaneous Expenses'],
            // MOOE - Professional Services
            ['50211010', 'Legal Services'],
            ['50211020', 'Auditing Services'],
            ['50211030', 'Consultancy Services'],
            ['50211990', 'Other Professional Services'],
            // MOOE - General Services
            ['50212020', 'Janitorial Services'],
            ['50212030', 'Security Services'],
            ['50212990', 'Other General Services'],
            // MOOE - Repairs and Maintenance
            ['50213040', 'Repairs and Maintenance - Buildings and Other Structures'],
            ['50213050', 'Repairs and Maintenance - Machinery and Equipment'],
            ['50213060', 'Repairs and Maintenance - Transportation Equipment'],
            ['50213070', 'Repairs and Maintenance - Furniture and Fixtures'],
            // MOOE - Taxes, Insurance Premiums and Other Fees
            ['50215010', 'Taxes, Duties and Licenses'],
            ['50215020', 'Fidelity Bond Premiums'],
            ['50215030', 'Insurance Expenses'],
            // MOOE - Other Maintenance and Operating Expenses
            ['50299010', 'Advertising Expenses'],
            ['50299020', 'Printing and Publication Expenses'],
            ['50299030', 'Representation Expenses'],
            ['50299040', 'Transportation and Delivery Expenses'],
            ['50299050', 'Rent/Lease Expenses'],
            ['50299060', 'Membership Dues and Contributions to Organizations'],
            ['50299070', 'Subscription Expenses'],
            ['50299990', 'Other Maintenance and Operating Expenses'],
            // Financial Expenses
            ['50301020', 'Interest Expenses'],
            ['50301040', 'Bank Charges'],
            ['50301990', 'Other Financial Charges'],
            // Non-Cash Expenses - Depreciation and Amortization
            ['50501030', 'Depreciation - Infrastructure Assets'],
            ['50501040', 'Depreciation - Buildings and Other Structures'],
            ['50501050', 'Depreciation - Machinery and Equipment'],
            ['50501060', 'Depreciation - Transportation Equipment'],
            ['50501070', 'Depreciation - Furniture, Fixtures and Books'],
            ['50502010', 'Amortization - Intangible Assets'],
        ];
    }
}
