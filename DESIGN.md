# Kulintara — Unified Accounting System — Design Contract

Single-agency accounting system for BARMM Government Ministries, Offices and Agencies.
Each ministry/office/agency deploys its **own instance** (no multi-tenancy). Books follow
COA's **Government Accounting Manual (GAM) for NGAs**: Revised Chart of Accounts (UACS
object codes), fund-cluster bookkeeping, JEV-driven double entry, GAM journals and reports.

**Stack**: Laravel 12, Inertia v2, Vue 3 (`<script setup lang="ts">`), Tailwind v4,
shadcn-vue components (`resources/js/components/ui/*`), PostgreSQL (development,
tests, and production alike — see the README on why the suite does not run on SQLite).

This document is the **authoritative contract**. Implementation agents follow it exactly:
same table names, column names, enum values, routes, and file paths.

---

## 1. Domain model

### 1.1 Reference data

**`agency_profiles`** — single row, the deploying agency's identity. Resolved as the
first row rather than a pinned id, so a drifted sequence cannot duplicate the profile.
- `agency_name` string, `agency_code` string(20) nullable, `address` text nullable,
  `head_of_agency` string nullable, `head_position` string nullable,
  `chief_accountant` string nullable, `logo_path` string nullable, timestamps.

**`fund_clusters`** — GAM fund clusters; books are kept per fund cluster.
- `code` string(2) unique (01–07), `name` string, `is_active` bool default true.
- Seed all seven: 01 Regular Agency Fund, 02 Foreign-Assisted Projects Fund,
  03 Special Account–Locally Funded/Domestic Grants Fund, 04 Special Account–Foreign
  Assisted/Foreign Grants Fund, 05 Internally Generated Funds, 06 Business Related
  Funds, 07 Trust Receipts.

**`accounts`** — Revised Chart of Accounts (RCA/UACS object codes).
- `code` string(12) unique (8-digit RCA code, e.g. `10101010`), `title` string,
  `account_group` string enum-cast: `asset|liability|equity|income|expense`
  (derivable from first digit 1–5), `normal_balance` string: `debit|credit`,
  `is_contra` bool default false, `is_postable` bool default true,
  `is_active` bool default true, `description` text nullable, timestamps.

**`accounting_periods`**
- `year` unsignedSmallInteger, `month` unsignedTinyInteger (1–12),
  `status` string: `open|closed`, unique(`year`,`month`).
- Posting any JEV requires an **open** period row matching the JEV date.

**`bank_accounts`**
- `name` string, `bank_name` string, `account_no` string,
  `fund_cluster_id` FK, `account_id` FK→accounts (the GL cash-in-bank account this
  bank account maps to), `is_active` bool default true, timestamps.

**`payees`**
- `name` string, `tin` string nullable, `address` text nullable,
  `type` string: `supplier|employee|officer|other`, `is_active` bool default true.

**`document_sequences`** — atomic serial numbers per document type.
- `doc_type` string (`jev|ors|dv`), `fund_cluster_id` FK, `year` unsignedSmallInteger,
  `month` unsignedTinyInteger nullable (null for ORS which is per-year),
  `last_no` unsignedInteger default 0, unique(`doc_type`,`fund_cluster_id`,`year`,`month`).

### 1.2 General Ledger

**`journal_entry_vouchers`** (JEV)
- `jev_no` string unique — format `{FC}-{YYYY}-{MM}-{NNNN}` e.g. `01-2026-07-0001`.
- `fund_cluster_id` FK, `date` date, `particulars` text,
- `journal_type` string: `GJ|CRJ|CDJ|CkDJ` (General, Cash Receipts, Cash Disbursements,
  Check Disbursements),
- `reference_type`/`reference_id` nullable morphs → source document (DV, OR, Deposit),
- `status` string: `draft|posted|void`,
- `prepared_by` FK→users, `posted_by` FK→users nullable, `posted_at` datetime nullable,
- `reversal_of_id` self-FK nullable (set on a reversing JEV), timestamps.

**`journal_entry_lines`**
- `journal_entry_voucher_id` FK cascade, `account_id` FK,
- `debit` decimal(15,2) default 0, `credit` decimal(15,2) default 0,
- `particulars` string nullable, `line_no` unsignedSmallInteger.
- Invariant (service-enforced): per JEV, Σdebit = Σcredit > 0; each line has exactly
  one of debit/credit > 0; accounts must be `is_postable` and `is_active`.

### 1.3 Disbursements

**`obligation_requests`** (ORS — Obligation Request and Status)
- `ors_no` string unique — format `{FC}-{YYYY}-{NNNNN}` e.g. `01-2026-00001`,
- `fund_cluster_id` FK, `date` date, `payee_id` FK, `office` string nullable,
  `address` string nullable, `particulars` text,
- `status` string: `draft|obligated|cancelled`, `total_amount` decimal(15,2),
- `requested_by` FK→users, timestamps.

**`obligation_request_lines`**
- `obligation_request_id` FK cascade, `account_id` FK (RCA expense/asset object code),
  `amount` decimal(15,2), `line_no`.

**`disbursement_vouchers`** (DV)
- `dv_no` string unique — format `{FC}-{YYYY}-{MM}-{NNNN}`,
- `fund_cluster_id` FK, `date` date, `payee_id` FK,
  `obligation_request_id` FK nullable, `particulars` text,
- `mode_of_payment` string: `check|ada|cash`,
- `gross_amount` decimal(15,2), `total_deductions` decimal(15,2) default 0,
  `net_amount` decimal(15,2),
- `status` string: `draft|for_approval|approved|paid|cancelled`,
- `certified_by` FK→users nullable (accountant: cash available),
  `approved_by` FK→users nullable (agency head/authorized official),
- payment fields (set when paid): `payment_date` date nullable,
  `payment_reference` string nullable (check no. / ADA no. / OR of cash payment),
  `bank_account_id` FK nullable,
- `journal_entry_voucher_id` FK nullable (JEV drafted at payment), timestamps.

**`disbursement_voucher_lines`** — the debit side (charges).
- `disbursement_voucher_id` FK cascade, `account_id` FK, `amount` decimal(15,2), `line_no`.

**`disbursement_voucher_deductions`** — withholding taxes etc. (credited to liability accounts).
- `disbursement_voucher_id` FK cascade, `account_id` FK (e.g. Due to BIR),
  `description` string, `amount` decimal(15,2), `line_no`.
- `net_amount = gross_amount − total_deductions` (service-enforced).

### 1.4 Collections & Deposits

**`official_receipts`** (OR)
- `or_no` string unique — **manually entered** (pre-printed accountable forms),
- `fund_cluster_id` FK, `date` date, `payer_name` string, `payer_address` string nullable,
- `mode` string: `cash|check`, `check_details` string nullable,
- `total_amount` decimal(15,2), `status` string: `issued|cancelled`,
- `collecting_officer_id` FK→users, `deposit_id` FK nullable (set when deposited),
- `journal_entry_voucher_id` FK nullable, timestamps.

**`official_receipt_lines`** — nature of collection (credit side).
- `official_receipt_id` FK cascade, `account_id` FK (income/liability RCA code),
  `amount` decimal(15,2), `line_no`.

**`deposits`**
- `deposit_no` string unique — format `DEP-{YYYY}-{MM}-{NNNN}` (use DocumentNumberService
  with doc_type `dep`, fund cluster of the bank account),
- `date` date, `bank_account_id` FK, `reference` string nullable (deposit slip no.),
- `total_amount` decimal(15,2) (Σ of attached ORs), `status` string: `draft|deposited`,
- `journal_entry_voucher_id` FK nullable, `prepared_by` FK→users, timestamps.
- ORs attach via `official_receipts.deposit_id`; only `issued`, undeposited ORs attachable.

### 1.5 Users & roles

- Add `role` string column to `users`, default `viewer`.
- `app/Enums/UserRole.php`: `admin`, `accountant`, `cashier`, `budget_officer`, `viewer`.
- Middleware `app/Http/Middleware/EnsureRole.php`, alias `role`, usage
  `->middleware('role:admin,accountant')`. Admin passes every check.
- **Self-registration disabled** (admin creates users). Keep login/password reset.

Access matrix (route-group level):
| Area | Roles |
|---|---|
| Dashboard, Reports (read) | all authenticated |
| GL (JEV create/post) | admin, accountant |
| ORS | admin, accountant, budget_officer |
| DV lifecycle | admin, accountant (create/certify/approve); payment recording: admin, accountant, cashier |
| Collections (OR, deposits) | admin, cashier, accountant |
| Admin module | admin |

---

## 2. Accounting flows (PostingService)

`app/Services/PostingService.php` — all JEV creation/posting funnels through here.

```php
public function post(JournalEntryVoucher $jev, User $user): void;
// draft→posted: validates balanced lines, open accounting period for $jev->date,
// postable+active accounts; sets posted_by/posted_at. Throws DomainException otherwise.

public function reverse(JournalEntryVoucher $jev, User $user, string $reason): JournalEntryVoucher;
// posted→void: creates + posts a mirror-image JEV (debits↔credits) dated today,
// journal_type GJ, reversal_of_id set, particulars "Reversal of {jev_no}: {reason}";
// marks original status=void.

public function draftFromDisbursement(DisbursementVoucher $dv, User $user): JournalEntryVoucher;
// On payment. journal_type: check→CkDJ, ada|cash→CDJ.
// Dr: each DV line (account, amount). Cr: each deduction (account, amount);
// Cr: bank_account->account_id (or Cash-Collecting Officers 10101010 for cash mode)
// for net_amount. reference = the DV. Status left 'draft' for accountant review.

public function draftFromCollection(OfficialReceipt $or, User $user): JournalEntryVoucher;
// journal_type CRJ. Dr Cash-Collecting Officers (10101010) total; Cr each OR line.

public function draftFromDeposit(Deposit $deposit, User $user): JournalEntryVoucher;
// journal_type CRJ. Dr bank_account->account_id total; Cr Cash-Collecting Officers.
```

`app/Services/DocumentNumberService.php`:
```php
public function next(string $docType, int $fundClusterId, \Carbon\CarbonInterface $date): string;
// Locks/increments document_sequences row inside a transaction (lockForUpdate),
// returns formatted number per §1 formats. jev/dv/dep are per-month; ors per-year.
```

Document lifecycles:
- **ORS**: draft → obligated (budget officer certifies allotment available) → cancelled.
- **DV**: draft → for_approval (accountant certifies, sets certified_by)
  → approved (approved_by) → paid (payment fields set; auto-draft JEV) → cancelled
  (only if not paid).
- **OR**: issued on create (auto-draft JEV immediately); cancellable only if not deposited
  (cancelling an OR with a draft JEV deletes the draft; posted JEV → must reverse).
- **Deposit**: draft → deposited (auto-draft JEV; stamps ORs' deposit_id).
- **JEV**: draft → posted → void (via reversal). Draft JEVs are editable/deletable.

Money: decimal(15,2) columns; PHP strings + `bcadd/bcsub/bccomp` (or integer-centavo
arithmetic) in services — never float arithmetic on amounts. Display ₱#,##0.00.

---

## 3. Routes & file map

`routes/web.php` requires (after auth routes): `routes/modules/gl.php`,
`disbursements.php`, `collections.php`, `reports.php`, `admin.php`.
All module routes wrapped in `auth` + `verified` middleware and named as below.

### 3.1 GL — `routes/modules/gl.php` — prefix `/gl`, names `gl.*`
| Route | Controller@action | Page (Inertia) |
|---|---|---|
| GET /gl/jevs | JevController@index (filters: fund cluster, status, journal_type, date range, search) | `gl/jevs/Index` |
| GET /gl/jevs/create | @create | `gl/jevs/Create` |
| POST /gl/jevs | @store | — |
| GET /gl/jevs/{jev} | @show | `gl/jevs/Show` |
| GET /gl/jevs/{jev}/edit | @edit (draft only) | `gl/jevs/Edit` |
| PUT /gl/jevs/{jev} | @update (draft only) | — |
| DELETE /gl/jevs/{jev} | @destroy (draft only) | — |
| POST /gl/jevs/{jev}/post | @post | — |
| POST /gl/jevs/{jev}/reverse | @reverse (reason required) | — |
| GET /gl/jevs/{jev}/print | @print → Blade `print.jev` | — |

Controllers in `app/Http/Controllers/GL/`; FormRequests in `app/Http/Requests/GL/`.

### 3.2 Disbursements — `routes/modules/disbursements.php` — prefix `/disbursements`
- ORS resource: `disbursements.ors.*` → `OrsController` (+ `POST {ors}/obligate`,
  `POST {ors}/cancel`, `GET {ors}/print` → Blade `print.ors`), pages `disbursements/ors/*`.
- DV resource: `disbursements.dvs.*` → `DvController` (+ `POST {dv}/submit`,
  `POST {dv}/approve`, `POST {dv}/pay` (payment fields; calls draftFromDisbursement),
  `POST {dv}/cancel`, `GET {dv}/print` → Blade `print.dv`), pages `disbursements/dvs/*`.
- Controllers `app/Http/Controllers/Disbursements/`, requests `app/Http/Requests/Disbursements/`.

### 3.3 Collections — `routes/modules/collections.php` — prefix `/collections`
- OR resource: `collections.ors.*` → `OfficialReceiptController` (+ `POST {or}/cancel`,
  `GET {or}/print` → Blade `print.or`), pages `collections/receipts/*`.
- Deposits: `collections.deposits.*` → `DepositController` (+ `POST {deposit}/finalize`,
  `GET {deposit}/print`), pages `collections/deposits/*`.
- RCD (Report of Collections and Deposits): `GET /collections/rcd` → `RcdController@index`,
  page `collections/Rcd`, + `GET /collections/rcd/print` (params: date range, fund cluster).

### 3.4 Reports — `routes/modules/reports.php` — prefix `/reports`
- `GET /reports/trial-balance` → `TrialBalanceController@index`, page `reports/TrialBalance`
  (params: fund_cluster_id, as_of year+month; columns: account code/title, debit, credit;
  totals row; only posted JEVs; + `/print` Blade `print.trial-balance`, + `/csv`).
- `GET /reports/journals` → `JournalController@index`, page `reports/Journals`
  (params: journal_type GJ|CRJ|CDJ|CkDJ, fund cluster, month — chronological posted JEVs
  with lines; + `/print`, + `/csv`).
- `GET /reports/general-ledger` → `LedgerController@index`, page `reports/GeneralLedger`
  (params: account_id, fund cluster, date range — running-balance ledger of posted lines;
  + `/print`, + `/csv`; `/csv` 404s without an `account_id` rather than returning a
  ledger of zeros).
- **CSV exports** (`reports.*.csv`, `@csv` actions) reuse the same filter and build
  helpers as `index`/`print` and stream through `App\Support\Csv`. Every export begins
  with a **`Row Type`** column (`detail`, `total`, and `beginning`/`ending` for the
  ledger) so a spreadsheet can filter to detail rows before summing — without it a
  `SUM` over an amount column counts the totals row and reports double. Free-text
  fields are neutralised against spreadsheet formula injection in `Csv`; do not bypass
  it by writing CSV directly from a controller.

### 3.5 Admin — `routes/modules/admin.php` — prefix `/admin`, role:admin
- `admin.agency` GET/PUT agency profile page `admin/Agency`.
- `admin.users.*` resource (create with role; deactivate = soft delete or `is_active`—use
  soft delete) page `admin/users/*`.
- `admin.accounts.*` resource (CoA browser: searchable table, create/edit/deactivate)
  pages `admin/accounts/*`.
- `admin.bank-accounts.*`, `admin.payees.*` resources, pages `admin/bank-accounts/*`,
  `admin/payees/*`.
- `admin.periods` GET/POST toggle open/close months, page `admin/Periods`.

### 3.6 Dashboard
`DashboardController@index` replaces the closure route; page `Dashboard.vue` (rewrite):
stat tiles (this-month collections, this-month disbursements, cash position = Σ posted
balances of accounts with code starting `101`, pending DVs count), recent DVs/ORs tables,
links into modules. Use existing `Card` UI components; no chart libraries.

---

## 4. Shared conventions (all agents)

- **Blade print views** live in `resources/views/print/` — self-contained printable HTML
  (inline CSS, agency header from `AgencyProfile::first()`, document fields, signature
  blocks, `window.print()` button hidden on print). No Inertia/Vite assets.
- **Vue pages**: `<script setup lang="ts">`, use `AppLayout` with `breadcrumbs` prop like
  the existing `Dashboard.vue`; shadcn-vue components from `@/components/ui/*`;
  icons `lucide-vue-next`; forms via `useForm` from `@inertiajs/vue3`; **literal URL
  strings** (`/gl/jevs`) or Ziggy `route()` — do **not** import wayfinder route helpers.
- Define page-local TS interfaces in the page file. Do not edit `resources/js/types/`
  **except** for `SharedData`, which must match what `HandleInertiaRequests::share()`
  actually sends — a prop added there without its type here fails `vue-tsc`.
- Index pages: server-side pagination (`->paginate(15)->withQueryString()`), filter
  controls, empty states. Currency formatting: import the shared
  `peso()` from `@/lib/utils` — do not redefine it per page.
- Cross-cutting helpers live in `app/Support/` (`Decimal` for normalising SQL
  aggregates before bcmath, `Csv` for streamed exports). Reach for one of these before
  writing arithmetic or file-format code inline in a controller.
- Controllers: FormRequest validation; transactions around multi-table writes;
  `abort_unless` for status guards; flash `->with('success', …)`.
- Models: `app/Models/`, `$fillable`, casts (`date`, `decimal:2`), relationships both ways.
- Tests: Pest feature tests in `tests/Feature/{Module}/` (factories in `database/factories/`
  where needed). Run only `php artisan test --filter=YourSuite`.
- **Never run**: `php artisan migrate/serve`, `npm install/run`, `composer`. Never edit
  files outside your assigned set. `php -l` every PHP file you write.

## 5. Explicitly out of scope (MVP)

Budget module (appropriations/allotments/RAOD), FAR/BAR reports, financial statements
(SFPo/SFPe/SCF), bank reconciliation, attachments, audit trail, PDF engines (browser
print only), API, notifications. The RCA seed is a working subset — agencies must verify
against the latest COA RCA updates before production use.
