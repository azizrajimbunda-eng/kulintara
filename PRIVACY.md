# Privacy and Personal Data

What personal data Kulintara holds, why, who can see it, and how long it
stays. Written for the agency deploying the software and for anyone
assessing it.

> **This is not legal advice.** It is a factual description of the software,
> written from the database schema, to help a deploying agency meet its own
> obligations. The agency should have it reviewed against its circumstances
> by a Data Protection Officer or counsel.

---

## 1. Who is responsible for what

Kulintara is **self-hosted**. It performs no outbound transmission of any
kind — no telemetry, no analytics, no third-party integrations, and nothing
is ever sent to the software's maintainer.

Consequently, under the **Data Privacy Act of 2012 (Republic Act No.
10173)**:

- The **deploying agency is the Personal Information Controller**. It
  decides what is collected, holds the data on its own infrastructure, and
  is responsible for registration with the National Privacy Commission,
  issuing a privacy notice, and handling data subject requests.
- The **maintainer of Kulintara is neither controller nor processor** of any
  agency's data. The maintainer never receives it and has no access to it.

This document supports the agency's privacy notice. It does not replace it.

---

## 2. What personal data the software holds

### 2.1 Staff user accounts

| Field | Notes |
|---|---|
| Name | Displayed in the interface and on audit attribution |
| Email address | Used as the login identifier and for password reset |
| Password | Stored as a **bcrypt hash**; never recoverable, never logged |
| Role | admin, accountant, cashier, budget officer, or viewer |
| Deletion timestamp | Set when an account is deactivated; see §5 |

Accounts are created by an administrator. There is **no self-registration**
and no public sign-up.

### 2.2 Payees

Recorded on obligation requests and disbursement vouchers.

| Field | Notes |
|---|---|
| Name | Required |
| Tax Identification Number (TIN) | Optional — see the caution below |
| Address | Optional |
| Type | supplier, employee, officer, or other |

Payees of type **employee** or **officer** are individuals. Suppliers may be
individuals or organisations.

> **Caution — TIN.** A TIN is a government-issued identifier peculiar to an
> individual. Depending on how it is characterised, it may fall within
> **sensitive personal information** under Section 3(l) of RA 10173, which
> carries stricter processing conditions under Section 13. An agency
> deploying Kulintara should confirm this with its Data Protection Officer
> and record the TIN only where genuinely required for withholding tax and
> BIR reporting. The field is nullable precisely so it can be left empty.

### 2.3 Payers on official receipts

**This is the one category that may involve members of the public.** When a
citizen or an organisation pays a fee, the receipt records:

| Field | Notes |
|---|---|
| Payer name | **Required** |
| Payer address | Optional |
| Check details | Optional; may include bank and cheque number |

An agency issuing receipts to the public is collecting personal data from
data subjects who are not its staff, and its privacy notice must cover them.

### 2.4 Agency officials

The agency profile stores the names and positions of the head of agency and
the chief accountant, plus the agency address. These print on vouchers and
reports as signatories.

### 2.5 Audit attribution

Accounting records store **which user** prepared, posted, approved, or
collected against each document. This is an audit requirement, not
incidental metadata — see §5 on why it cannot simply be erased.

### 2.6 What the software does **not** hold

No biometric data. No health data. No government identifiers other than the
optional payee TIN. No location data. No behavioural tracking, profiling, or
automated decision-making about any individual. No cookies beyond the
session cookie required to keep a user logged in.

---

## 3. Why each category is collected

| Category | Purpose |
|---|---|
| Staff accounts | Authentication, role-based access control, and attributing entries in the audit trail |
| Payees | Producing valid COA-prescribed disbursement vouchers; TIN supports withholding tax computation and BIR reporting |
| Payers | Producing valid official receipts, which are accountable forms |
| Agency officials | Printing signatories on prescribed forms |
| Audit attribution | Demonstrating segregation of duties and supporting audit |

Every field exists because a prescribed government accounting form or an
access-control decision requires it. Optional fields are nullable so they
can be left empty where not needed.

**Lawful basis** is for the deploying agency to determine. In most cases it
will rest on RA 10173 Section 12(c) — processing necessary for compliance
with a legal obligation — and Section 12(e), processing necessary to fulfil
the functions of a public authority. Government accounting and audit
record-keeping are statutory obligations.

---

## 4. Who can see what

Access is enforced **server-side** by role middleware on every request.
Hiding a menu item is presentation; the middleware is the actual control.

| Data | Who can reach it |
|---|---|
| Staff accounts | Administrators only |
| Payee master file | Administrators maintain; accountants and budget officers select; cashiers view when recording payment |
| Payer details on receipts | Administrators, accountants, cashiers |
| Agency profile | Administrators maintain; printed on reports visible to all roles |
| Reports and CSV exports | All roles including viewers — these contain **no staff account data**; payee and payer names appear as part of the transaction record |

---

## 5. Retention and deletion

**Staff accounts are deactivated, not erased.** The record is retained with
a deletion timestamp and can no longer authenticate.

**Payees are deactivated**, not deleted, once referenced by a document.

This is deliberate, and it is a real tension worth stating plainly:

> An accounting record must show who prepared and posted it. Erasing a user
> or payee referenced by a posted voucher would break the audit trail that
> makes the books auditable — the very property the system exists to
> provide. Kulintara therefore resolves the tension in favour of retention
> **at the application layer**.

The agency retains complete control of the underlying PostgreSQL database
and can perform erasure directly where it determines it is legally required
and where audit obligations permit. Deciding that balance is the agency's
call as controller, and it should be documented in its retention schedule.

Note that Philippine government accounting records are themselves subject to
statutory retention requirements, which will often override a general
erasure request.

---

## 6. Security measures

- Passwords hashed with **bcrypt**; never stored in plaintext, never logged,
  not recoverable even by an administrator.
- Authentication required on every route except login and password reset.
- Authorisation enforced server-side per role.
- CSRF protection on all state-changing requests.
- Parameterised database access throughout.
- Posted accounting records are immutable; corrections are made by reversal,
  producing an append-only audit trail.
- CSV exports neutralise spreadsheet formula injection in free-text fields.
- **No outbound transmission** — no telemetry, no third-party services.

**Not claimed:** the software has not undergone a formal third-party
security audit. Vulnerability reports are welcome — see
[SECURITY.md](SECURITY.md).

Transport security (HTTPS), server hardening, database encryption at rest,
backup security, and access to the underlying host are the deploying
agency's responsibility.

---

## 7. For the deploying agency: a checklist

1. Issue a privacy notice covering **staff, payees, and payers** — payers
   are members of the public and are easy to overlook.
2. Register the processing system with the National Privacy Commission if
   required.
3. Confirm with your Data Protection Officer whether the payee TIN
   constitutes sensitive personal information in your use, and configure
   accordingly.
4. Set a retention schedule reconciling RA 10173 with COA record-retention
   requirements.
5. Serve the application over **HTTPS**. Several protections, including
   optional browser-history encryption, depend on a secure context.
6. Establish a process for data subject requests, including how to handle
   one that conflicts with audit retention.
7. Restrict and log access to the database host and backups, which sit
   outside the application's controls.

---

*Questions about this document: azizrajimbunda@gmail.com. Security
vulnerabilities: see [SECURITY.md](SECURITY.md).*
