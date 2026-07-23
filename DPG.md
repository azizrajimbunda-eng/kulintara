# Digital Public Good — self-assessment

This document maps Kulintara against the nine indicators of the
[DPG Standard](https://github.com/DPGAlliance/DPG-Standard), maintained by the
[Digital Public Goods Alliance](https://www.digitalpublicgoods.net/). It exists
to support a submission to the DPG Registry and to state plainly what this
software is and is not.

**Contact for all attestations below:** Aziz Rajim Bunda,
azizrajimbunda@gmail.com — sole copyright holder and maintainer.

> **Status.** Kulintara is a demonstration prototype. It has not been security
> audited, and it has **not** been evaluated or approved by the Philippine
> Commission on Audit. Nothing here claims otherwise. See [NOTICE](NOTICE).

---

## 1. Relevance to the Sustainable Development Goals

**SDG 16 — Peace, Justice and Strong Institutions**, primarily targets 16.6
("develop effective, accountable and transparent institutions at all levels")
and 16.5 ("substantially reduce corruption and bribery in all their forms").

Public financial management is where accountability in government is either
created or lost. An agency that cannot produce a reliable trial balance cannot
be audited, and what cannot be audited cannot be held to account. Kulintara
implements the double-entry controls that make an agency's books auditable:

- Journal entry vouchers with an explicit draft → posted → void lifecycle, so
  posted records cannot be silently altered.
- Segregation of duties across five roles — admin, accountant, cashier, budget
  officer, viewer — enforced at the route level.
- Sequential, gapless document numbering per fund cluster and period, allocated
  under a database lock, so a missing voucher number is visible rather than
  invisible.
- Exact decimal arithmetic throughout. Money is never held in a float.
- Fund-cluster bookkeeping, which keeps grant, trust, and regular agency money
  separately accountable rather than commingled.

**SDG 17 — Partnerships**, target 17.1 ("strengthen domestic resource
mobilization"), secondarily: accurate collection and disbursement records are a
precondition for an agency accounting for the revenue it raises and receives.

The software models the framework used by Philippine public-sector agencies —
the Government Accounting Manual for National Government Agencies, the Unified
Accounts Code Structure, and standard Commission on Audit document flows. It is
aimed at agencies for which commercial accounting systems are unaffordable or
unsuited to government fund accounting.

## 2. Use of an approved open licence

**GNU Affero General Public License v3.0** — an
[OSI-approved licence](https://opensource.org/license/agpl-v3).

Evidence: [LICENSE](LICENSE) (verbatim AGPL-3.0 text), and the repository's
licence detection.

## 3. Clear ownership

Copyright is held solely by Aziz Rajim Bunda and is stated in
[NOTICE](NOTICE). The work is independent and was not produced under any
employment or contract, so no third party holds a competing claim.

Contributions are governed by [CLA.md](CLA.md), the Harmony Individual
Contributor License Agreement v1.0, which keeps ownership unambiguous as the
contributor base grows. "Kulintara" is claimed as an unregistered trademark;
the position is stated in [NOTICE](NOTICE).

## 4. Platform independence

Kulintara has **no closed-source dependencies**. Every runtime component is
open source and independently obtainable:

| Layer | Component | Licence |
|---|---|---|
| Language | PHP 8.2+ | PHP Licence |
| Framework | Laravel 12 | MIT |
| Server bridge | Inertia.js, Ziggy | MIT |
| Frontend | Vue 3, TypeScript, Tailwind CSS, Radix Vue, Lucide | MIT / ISC |
| Database | PostgreSQL | PostgreSQL Licence |
| Build | Vite | MIT |

It runs on any Linux server with PHP and PostgreSQL. There is no dependency on
a proprietary cloud service, no telemetry, and no phone-home. The database is
standard PostgreSQL, readable with any client.

## 5. Documentation

- [PRIVACY.md](PRIVACY.md) — personal data inventory, purpose and lawful
  basis, access matrix, retention and deletion rationale, security measures,
  and the deploying agency's controller obligations.
- [USER_GUIDE.md](USER_GUIDE.md) — functional documentation for end users:
  role permissions, administrator setup, the collections and disbursements
  workflows, posting and reversal, reading exported reports, and what each
  error message means.
- [README.md](README.md) — what it is, installation, running the test suite.
- [DESIGN.md](DESIGN.md) — the authoritative design contract: complete domain
  model, table and column definitions, enum values, routes, posting rules, and
  document-numbering scheme.
- [CONTRIBUTING.md](CONTRIBUTING.md) — development setup, tooling, house style.
- [SECURITY.md](SECURITY.md) — vulnerability disclosure process.
- Inline documentation throughout, with 226 automated tests serving as
  executable specification of the accounting behaviour.

## 6. Mechanism for extracting data

All three reports export to **CSV**, an openly specified, non-proprietary
format readable without this software or any commercial product:

| Report | Endpoint |
|---|---|
| Trial balance | `/reports/trial-balance/csv` |
| General ledger | `/reports/general-ledger/csv` |
| Journals (GJ, CRJ, CDJ, CkDJ) | `/reports/journals/csv` |

Exports honour the same filters as the on-screen report. Where the on-screen
report can render an empty placeholder — no account selected, or no active
fund cluster — the export instead returns 404 rather than a file of zeros
that would read as a genuine statement of no activity. Exports are UTF-8 encoded
with a byte order mark so spreadsheet software reads non-ASCII characters
correctly. Journal exports are flat — one row per journal entry line — so the
output can be pivoted and re-totalled independently.

Beyond the application, the underlying store is standard PostgreSQL: an
operator may take a full logical dump at any time with `pg_dump` and load it
elsewhere. Nothing is held in a proprietary or undocumented format.

Exported reports are aggregate financial records and contain no personally
identifiable information beyond the names of payees, which are themselves
public financial records under Philippine transparency rules.

## 7. Adherence to privacy and applicable laws

*Attested by Aziz Rajim Bunda, azizrajimbunda@gmail.com.*

Kulintara is designed for deployment inside a single agency and is intended to
be operated in compliance with the Philippine Data Privacy Act of 2012
(Republic Act No. 10173).

The personal data it holds is minimal and purpose-bound: staff user accounts
(name, email, role); payee records needed to make lawful disbursements, which
may include a Tax Identification Number and address; and the payer name and
optional address recorded on an official receipt. Payers may be members of
the public settling a fee, so the deploying agency's privacy notice must
cover them. The system holds no biometric or health data, and performs no
profiling or automated decision-making about any individual.

A full data inventory, retention rationale, and a checklist of the deploying
agency's obligations as Personal Information Controller are set out in
[PRIVACY.md](PRIVACY.md).

Passwords are stored using bcrypt and are never recoverable. There is no
telemetry and no transmission of data to the maintainer or any third party —
a deployment is wholly under the operating agency's control, which is also
where responsibility for its lawful operation rests.

## 8. Adherence to standards and best practices

*Attested by Aziz Rajim Bunda, azizrajimbunda@gmail.com.*

**Domain standards.** The Government Accounting Manual (GAM) for National
Government Agencies; the Unified Accounts Code Structure (UACS) revised chart
of accounts; Commission on Audit prescribed forms and document flows for
journal entry vouchers, obligation requests, disbursement vouchers, official
receipts, deposits, reports of collections and deposits, trial balances, and
the four GAM journals. These are documented in [DESIGN.md](DESIGN.md).

**Engineering practices.** Continuous integration runs the full test suite on
PostgreSQL — the same engine used in production — plus PHP, TypeScript, and
formatting checks on every push and pull request. Contributions require review.
Exact decimal arithmetic is used for all monetary values. Access control is
enforced server-side by role middleware rather than by hiding interface
elements.

## 9. Do no harm by design

### 9a. Data privacy and security

*Attested by Aziz Rajim Bunda, azizrajimbunda@gmail.com.*

Authentication is required for every route other than login and password
reset. Authorisation is enforced server-side per role. Passwords are hashed
with bcrypt. The framework provides CSRF protection, and all database access
goes through parameterised queries. Posted accounting documents are immutable
by design; corrections are made by reversing entries, which preserves the audit
trail rather than overwriting it.

A vulnerability disclosure process is published at [SECURITY.md](SECURITY.md).
The software has not undergone a formal third-party security audit, and this is
stated openly rather than implied otherwise.

### 9b. Inappropriate and illegal content

*Attested by Aziz Rajim Bunda, azizrajimbunda@gmail.com.*

Kulintara has no public-facing surface and hosts no user-generated content.
It is an internal accounting system: accounts are created by an administrator,
self-registration is disabled, and there is no upload, publishing, messaging,
or commenting capability through which illegal content could be distributed.
Free-text fields exist only for accounting particulars, are visible solely to
authenticated agency staff, and are subject to the operating agency's own
records policies.

### 9c. Protection from harassment

*Attested by Aziz Rajim Bunda, azizrajimbunda@gmail.com.*

The software contains no social features — no messaging, comments, profiles,
or any user-to-user interaction — so it presents no vector for harassment
between users. Its users are agency finance staff acting in an occupational
capacity; it is not intended for and not made available to minors, and
accounts exist only where an administrator creates one for an employee.

The project's community spaces are governed by a published
[Code of Conduct](CODE_OF_CONDUCT.md) — the Contributor Covenant v2.1 — which
sets out expected behaviour, a confidential reporting address, and graduated
enforcement from correction through to permanent ban. The maintainer is the
named enforcement contact and may additionally edit or remove abusive content,
lock threads and block accounts using GitHub's moderation tools. Participation
in those spaces is subject to GitHub's Terms of Service, which require users
to be at least 13.

---

*Last reviewed: 2026-07-22. DPG recognition is valid for one year, so this
self-assessment should be revisited annually.*
