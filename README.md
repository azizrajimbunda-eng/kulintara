# Kulintara™ — Unified Accounting System

[![tests](https://github.com/azizrajimbunda-eng/kulintara/actions/workflows/tests.yml/badge.svg)](https://github.com/azizrajimbunda-eng/kulintara/actions/workflows/tests.yml)
[![linter](https://github.com/azizrajimbunda-eng/kulintara/actions/workflows/lint.yml/badge.svg)](https://github.com/azizrajimbunda-eng/kulintara/actions/workflows/lint.yml)
[![License: AGPL v3](https://img.shields.io/badge/License-AGPL_v3-blue.svg)](LICENSE)

A demonstration prototype of a unified government accounting system designed
around the accounting framework used by Philippine public-sector agencies:
the Government Accounting Manual (GAM) for National Government Agencies, the
Unified Accounts Code Structure (UACS), and standard COA document flows
(JEV, ORS, DV, OR, deposits, trial balance, and journals).

> ## ⚠️ Important disclaimer
>
> **This software is an independent demonstration prototype.**
>
> - It is **not** an official system of, endorsed by, commissioned by, or
>   approved by the Bangsamoro Government (BARMM), the Commission on Audit
>   (COA), or any other government agency or instrumentality.
> - It has **not** undergone COA evaluation or approval and **must not be
>   used to keep the official books of accounts** of any government agency.
>   Under Philippine regulations, a government agency adopting a
>   computerized accounting system must first secure the appropriate
>   evaluation and approval from the Commission on Audit.
> - It is **not a substitute for eNGAS** or any officially prescribed system.
> - All names, accounts, transactions, payees, and figures in this demo are
>   **fictitious** and seeded for demonstration purposes only. Any
>   resemblance to real transactions or persons is coincidental.
> - References to "BARMM," "COA," GAM, UACS, and related terms are used
>   solely to describe the accounting framework the prototype models, and do
>   not imply any affiliation or endorsement.
>
> The software is provided **"as is," without warranty of any kind**. The
> AGPL grants broad freedom to run and modify this software; it does not
> and cannot grant regulatory clearance. Securing COA evaluation and
> approval rests entirely with the party deploying it. See [NOTICE](NOTICE)
> for the full regulatory and non-affiliation statement.

## What it does

- Role-based access: admin, accountant, cashier, budget officer, viewer
- General ledger: journal entry vouchers with draft → posted → void lifecycle
- Disbursements: obligation requests (ORS) and disbursement vouchers (DV)
  with deductions and payment
- Collections: official receipts, deposits, and report of collections
- Reports: trial balance, general ledger, and the four GAM journals — each
  viewable, printable, and exportable to CSV
- Masterfiles: chart of accounts, fund clusters, accounting periods, payees,
  bank accounts, document sequences

## How it is built

Some notes on the parts that were harder than they look, for anyone reading
the source rather than running it.

**Money is never a float.** All monetary values are `decimal` columns handled
with bcmath. Aggregates coming back from SQL pass through a single
`App\Support\Decimal` helper rather than being cast to float on the way to
arithmetic, because at scale a cent lost in a rounding step is a cent that has
to be explained to an auditor.

**Document numbers are gapless and race-safe.** `DocumentNumberService`
allocates per fund cluster and period under `SELECT … FOR UPDATE`, preceded by
an `insertOrIgnore` so a cold start cannot abort the surrounding transaction.
Verified under 8 × 25 concurrent allocations: 200 of 200 unique and contiguous.
In a gapless series, a missing number is evidence; a duplicate is a defect.

**Tests run on the production database engine.** The suite runs on PostgreSQL,
not SQLite, because the two do not store dates the same way — SQLite has no
real `DATE` type, so a `date`-cast column round-trips as `"Y-m-d 00:00:00"` and
date-range filters silently drop same-day boundary rows. Testing on the real
engine keeps that class of bug from hiding behind a green suite.

**Authorisation is server-side.** Roles are enforced by route middleware, and
the sidebar filters itself to match. Hiding a link is presentation; the
middleware is the control.

**Posted records are immutable.** Corrections are made by reversing entries
rather than editing history, so the audit trail is append-only. Fund cluster
and date are frozen once a document number encoding them has been issued.

226 tests cover the accounting behaviour. CI runs them on PostgreSQL along
with Pint, Prettier, and ESLint on every push and pull request.

See [USER_GUIDE.md](USER_GUIDE.md) if you are here to *use* the system —
it walks through each module by role, from issuing a receipt to posting and
reversing a journal entry. See [DESIGN.md](DESIGN.md) for the full domain
model and posting rules.

## Running the demo locally

Requires PHP 8.2+ with the `bcmath` and `pdo_pgsql` extensions, Node, and
PostgreSQL (any recent version). `composer install` refuses to proceed
without those extensions — money is handled with bcmath, never floats.

```bash
composer install && npm install
cp .env.example .env && php artisan key:generate
createdb barmm_uas   # then set DB_USERNAME in .env to your Postgres role
php artisan migrate:fresh --seed
composer run dev
```

On a Homebrew Postgres install the role is your macOS username; on most
Linux/packaged installs it is `postgres` (the `.env.example` default).

Use PostgreSQL even for a throwaway look. Nothing is tested against anything
else — the suite refuses to run on another driver — so SQLite is unexercised
territory rather than a supported fallback. The concrete hazard is that SQLite
has no real `DATE` type, so `date`-cast columns round-trip as
`"Y-m-d 00:00:00"`. The report controllers work around this with `whereDate()`
and so return correct figures today, but any new query written with a plain
`where()` comparison would silently drop same-day boundary rows on SQLite
while behaving correctly on Postgres.

Then open http://127.0.0.1:8000 and log in with one of the seeded demo
accounts (password is `password` for all):

| Email | Role |
|---|---|
| admin@barmm.gov.ph | Admin |
| accountant@barmm.gov.ph | Accountant |
| cashier@barmm.gov.ph | Cashier |
| budget@barmm.gov.ph | Budget Officer |
| viewer@barmm.gov.ph | Viewer |

(The demo email addresses are fictitious placeholders and are not real
government mailboxes.)

## Running the tests

The suite runs on PostgreSQL, the same driver as production, so a running
Postgres is required. The `barmm_uas_test` database is created automatically
on the first run.

```bash
php artisan test
```

Host and credentials come from `.env`; `phpunit.xml` overrides only the
connection and database name. Do not point the suite at SQLite — it has no
real `DATE` type, so `date`-cast columns round-trip as `"Y-m-d 00:00:00"`
and date-range filters silently drop same-day boundary rows. That is why
the report and index controllers use `whereDate()` rather than a plain
`where()` comparison.

## Tech stack

Laravel 12, Inertia.js, Vue 3, TypeScript, Tailwind CSS, PostgreSQL. Every
dependency is open source; there are no closed components, no telemetry, and
no phone-home. See [DPG.md](DPG.md) for the full assessment against the
Digital Public Goods Standard.

## Contributing

Contributions are welcome — see [CONTRIBUTING.md](CONTRIBUTING.md) for
setup, house style, and what makes a good pull request. All code
contributions require a signed [CLA](CLA.md), which is what allows the
project to be offered under both the AGPL and separate commercial terms.

Participation in the project's spaces is governed by our
[Code of Conduct](CODE_OF_CONDUCT.md).

Handling personal data? [PRIVACY.md](PRIVACY.md) sets out exactly what the
system stores, why, who can see it, and what the deploying agency is
responsible for.

Found a security issue? Please report it privately — see
[SECURITY.md](SECURITY.md).

## License

Copyright (c) 2026 Aziz Rajim Bunda.

Free software under the **[GNU Affero General Public License v3](LICENSE)**.
You may run, study, modify, and redistribute it. Two obligations come with
that: if you distribute it you must pass on the source, and if you run a
**modified** version as a network service you must offer your users that
version's source. See [NOTICE](NOTICE) for copyright, trademark, and
regulatory notices.

If the AGPL's terms do not suit your use — typically vendors building
proprietary products on the codebase, or organisations whose procurement
policy prohibits copyleft — separate commercial terms, along with support,
hosting, and implementation services, are described in
[COMMERCIAL.md](COMMERCIAL.md).
