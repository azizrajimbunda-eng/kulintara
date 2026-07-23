# Kulintara — User Guide

For the people who will actually use the system: accountants, cashiers,
budget officers, and administrators. It assumes you know government
accounting; it does not assume you know this software.

For the domain model, database schema and posting rules, see
[DESIGN.md](DESIGN.md). For installation, see the [README](README.md).

> **Before you rely on anything here:** Kulintara is a demonstration
> prototype. It has **not** been evaluated or approved by the Commission on
> Audit, and it must not be used to keep an agency's official books. See
> [NOTICE](NOTICE).

---

## 1. Who can do what

Every action is checked on the server against your role. If a menu item is
missing, your role does not have it — the sidebar hides what you cannot
reach.

| | Admin | Accountant | Cashier | Budget Officer | Viewer |
|---|:---:|:---:|:---:|:---:|:---:|
| Journal entry vouchers (create, post, reverse) | ● | ● | | | |
| Obligation requests — ORS | ● | ● | | ● | |
| Disbursement vouchers — prepare, submit, approve | ● | ● | | | |
| Disbursement vouchers — record payment | ● | ● | ● | | |
| Official receipts, deposits, RCD | ● | ● | ● | | |
| Reports — trial balance, ledger, journals | ● | ● | ● | ● | ● |
| Masterfiles, users, accounting periods | ● | | | | |

Accounts are created by an administrator. There is no self-registration.

---

## 2. Administrator setup

Do this once, before anyone records a transaction.

1. **Agency profile** — Admin → Agency. The name, address and signatories
   here print on every voucher and report.
2. **Accounting periods** — Admin → Periods. A period must be **open** for
   its month before any journal entry dated in that month can be posted.
   This is the main control that stops backdated entries into a closed
   month.
3. **Chart of accounts** — Admin → Accounts. Seeded with the UACS revised
   chart. Only accounts marked *postable* can be charged on a document line.
4. **Fund clusters, bank accounts, payees** — Admin → the corresponding
   pages. At least one active fund cluster is required; reports and exports
   will refuse to run without one.
5. **Users** — Admin → Users. Assign the narrowest role that lets someone do
   their job.

---

## 3. Collections: money coming in

### 3.1 Issue an official receipt

Collections → Official Receipts → New.

Choose the fund cluster, payer and date, then add one line per account being
credited. The OR number is assigned automatically and is **gapless within
its fund cluster and period** — you cannot choose or skip one.

A receipt is **issued** the moment it is saved.

**Cancelling.** An issued OR can be cancelled only while it has **not yet
been included in a deposit**. Once deposited, it is locked — cancel or amend
the deposit first.

### 3.2 Deposit the collections

Collections → Deposits → New.

Pick the bank account and date, then select the undeposited official
receipts making up the deposit. The total is computed from the receipts you
select; you do not type it.

A deposit starts as **draft**. Review it, then **finalize** it. Only a draft
deposit can be finalized or deleted — once finalized it is a permanent
record.

### 3.3 Report of Collections and Deposits

Collections → RCD. Choose a fund cluster and date range. Printable.

---

## 4. Disbursements: money going out

### 4.1 Obligation Request and Status (ORS)

Disbursements → Obligation Requests → New. *Budget officers work here.*

Enter the payee, fund cluster, date and particulars, then the charge lines.
The ORS number is assigned automatically.

An ORS begins as **draft**:

- **Obligate** it to commit the funds. Only a draft can be obligated.
- **Edit or delete** only while it is still a draft.
- **Cancel** from either draft or obligated.

Fund cluster and date are frozen once the number is issued, because the
number encodes both.

### 4.2 Disbursement Voucher (DV)

Disbursements → Disbursement Vouchers → New. *Accountants work here.*

Link the DV to its obligation request, enter the gross amount and any
deductions (withholding tax, GSIS, Pag-IBIG, retentions). The net amount is
computed for you.

The DV moves through four states, and each transition is enforced:

| State | What you can do |
|---|---|
| **draft** | Edit, delete, submit for approval, cancel |
| **for_approval** | Approve, cancel |
| **approved** | Record payment, cancel |
| **paid** | Nothing — final |

**Recording payment** is the cashier's step: Disbursements → the approved DV
→ record payment, entering the payment date and reference. A DV can be
cancelled at any point *before* it is paid.

---

## 5. The general ledger

### 5.1 How entries reach the books

Nothing posts to the ledger automatically on save. Source documents
**generate a draft journal entry voucher**, which an accountant reviews and
posts:

```
Official receipt  ─┐
Deposit           ─┼─→  draft JEV  ─→  review  ─→  POST  ─→  ledger
Disbursement voucher ─┘
```

You can also create a JEV directly — General Ledger → Journal Entry
Vouchers → New — for adjusting, closing and correcting entries.

### 5.2 Posting

Open the draft JEV and **post** it. Posting checks three things and refuses
if any fails:

1. **Debits must equal credits.** Exactly — the system uses precise decimal
   arithmetic, never floating point, so a one-centavo difference is a real
   difference and will be rejected.
2. **The accounting period must be open** for the JEV's date. If it is
   closed you will see *"Accounting period … is not open for posting."* Ask
   an administrator to reopen it, or redate the entry.
3. **Every account must be postable** and active.

Once posted, a JEV **cannot be edited or deleted**. This is deliberate.

### 5.3 Correcting a posted entry

Use **reverse**, not deletion. Open the posted JEV, choose reverse, and give
a reason — it is required and becomes part of the record.

Reversing creates a **new** JEV with debits and credits swapped, linked back
to the original. Both remain in the ledger. The audit trail is append-only:
nothing is ever silently removed, and an auditor can always see what was
recorded, what corrected it, and why.

Then post a fresh, correct entry.

---

## 6. Reports

Reports → Trial Balance · General Ledger · Journals. Every role can read
these, including viewers.

| Report | Filters |
|---|---|
| **Trial Balance** | Fund cluster, as-of month. Only posted entries. Accounts netting to zero are hidden. |
| **General Ledger** | Account, fund cluster, date range. Running balance honouring the account's normal balance, with an opening figure carried in. |
| **Journals** | Journal type (GJ, CRJ, CDJ, CkDJ), fund cluster, month. |

Each report offers **Print** and **Export CSV**.

### 6.1 Reading an exported CSV

Every export has a **Row Type** column as its first field:

| Row Type | Meaning |
|---|---|
| `detail` | A real account line or posting |
| `total` | The report's totals row |
| `beginning` / `ending` | Ledger opening and closing balances |

**Filter to `detail` before summing a column in a spreadsheet.** Summing the
whole column counts the totals row as if it were another transaction and
returns roughly double the true figure.

Exports open cleanly in Excel and LibreOffice, including non-ASCII payee
names.

If an export returns *not found*, you have not selected an account (general
ledger) or there is no active fund cluster. The export refuses rather than
handing you a file of zeros that would read as a genuine statement of no
activity.

### 6.2 Date ranges

A general ledger request is capped at **366 days**. Ask for a wider span and
the start date is moved forward to the limit; the dates shown on the page
are the ones actually used.

---

## 7. Messages you may see

| Message | What it means |
|---|---|
| *Only draft … can be edited / deleted* | The document has moved past draft. Cancel or reverse it instead. |
| *Accounting period … is not open for posting* | Ask an administrator to open that month, or redate the entry. |
| *Deposited official receipts cannot be cancelled* | Amend or cancel the deposit first. |
| *Debits and credits must balance* | The entry does not balance to the centavo. |
| Report page shows *no fund clusters* | An administrator must create and activate at least one. |

---

## 8. Principles worth knowing

- **Document numbers are gapless.** They are allocated per fund cluster and
  period under a database lock, so two people saving at the same instant
  cannot receive the same number. A missing number is therefore evidence,
  not a glitch.
- **Money is never approximated.** All amounts are exact decimals. The
  system will not quietly round a difference away.
- **Posted records are permanent.** Corrections are made by reversal, never
  by editing history.
- **Your role is enforced on the server.** Hiding a menu item is
  presentation; the permission check is the actual control.
