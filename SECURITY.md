# Security Policy

## Scope and status

This is a demonstration prototype. It has not undergone a formal security
audit, nor Commission on Audit evaluation, and is not certified for use as
the official book of accounts of any government agency. Please read
[NOTICE](NOTICE) before deploying it anywhere that matters.

That said, security reports are very welcome — the whole point of releasing
the source is that problems become findable.

## Reporting a vulnerability

**Please do not open a public issue for a security vulnerability.**

Report it privately through GitHub's private vulnerability reporting, via
the **Security** tab of the repository ("Report a vulnerability"). This
keeps the details between you and the maintainer until a fix is available.

If that is unavailable to you, email **azizrajimbunda@gmail.com** with
`SECURITY` in the subject line.

Please include:

- What the issue is and roughly how severe you think it is
- Steps to reproduce, or a proof of concept
- The affected version or commit
- Any suggested fix, if you have one

## What to expect

- An acknowledgement within a few days.
- An assessment of severity and a rough fix timeline once triaged.
- Credit in the release notes when the fix ships, unless you prefer not to
  be named.

Because this is an unfunded prototype maintained by one person, please
treat these as good-faith intentions rather than a contractual SLA.
Organisations needing guaranteed response times should see
[COMMERCIAL.md](COMMERCIAL.md).

## Of particular interest

Given what the software does, reports touching the following are especially
valuable:

- Authentication, session handling, and role-based authorisation gaps —
  particularly any path where a role can reach a module or action it should
  not (accountant, cashier, budget officer, viewer, admin)
- Anything permitting a posted or paid document to be altered or deleted
- Tampering with document number sequences
- SQL injection, mass assignment, or IDOR on any accounting record
- Arithmetic flaws that could misstate a balance

## Out of scope

- Findings that depend on `APP_DEBUG=true`, which must never be enabled in
  production
- Missing hardening on the demo seed data — the seeded accounts use the
  password `password` deliberately and are for local demonstration only
- Denial of service through resource exhaustion on an unprovisioned
  development instance
