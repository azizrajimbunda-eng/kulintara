# Contributing

Thanks for your interest in Kulintara.

If you are new to the domain, [USER_GUIDE.md](USER_GUIDE.md) explains what
the system does from a user's point of view — useful context before changing
accounting logic.

Participation is governed by our [Code of Conduct](CODE_OF_CONDUCT.md).

Before anything else, please read the regulatory note in [NOTICE](NOTICE).
This is a demonstration prototype of a government accounting system that
has **not** been evaluated or approved by the Commission on Audit. Please
do not open issues or pull requests that present it as production-ready or
COA-compliant.

## Contributor License Agreement

**All contributions require a signed [CLA](CLA.md).**

The Project is released under the AGPL and also offered under separate
commercial terms (see [COMMERCIAL.md](COMMERCIAL.md)). The CLA is what makes
that dual arrangement possible — it grants the maintainer the right to
license contributions under both.

It is the standard [Harmony](https://www.harmonyagreements.org/) Individual
CLA v1.0, used essentially unmodified, so the terms are ones you may already
recognise from other projects. **You keep the copyright in your work**, and
in exchange for the relicensing right, the maintainer is bound to always also
keep your contribution available under the project's open source licence — it
can never be taken proprietary-only.

Signing is one line in your first pull request:

```
I have read the CLA document and I hereby sign the CLA.
```

Pull requests without a signed CLA cannot be merged, regardless of quality.
If that is a dealbreaker for you, please open an issue describing the bug or
idea instead — a well-written issue is a genuinely useful contribution and
carries no such requirement.

## Getting set up

Requires PHP 8.2+ with the `bcmath` and `pdo_pgsql` extensions, Node, and
PostgreSQL. See the README for the full walk-
through; the short version:

```bash
composer install && npm install
cp .env.example .env && php artisan key:generate
createdb barmm_uas
php artisan migrate:fresh --seed
composer run dev
```

## Running the tests

The suite runs on PostgreSQL, the same driver as production. A running
Postgres is required; the `barmm_uas_test` database is created automatically.

```bash
php artisan test
```

Do not switch the suite to SQLite to avoid setting up Postgres. SQLite has
no real `DATE` type, so `date`-cast columns round-trip as `"Y-m-d 00:00:00"`
and date-range filters silently drop same-day boundary rows. That divergence
is exactly the class of bug testing on the production driver is meant to
catch, and it is why the report and index controllers use `whereDate()`
rather than a plain `where()` comparison.

## Before you open a pull request

```bash
vendor/bin/pint        # PHP formatting
npm run lint           # ESLint, with --fix
npm run format         # Prettier over resources/
php artisan test       # full suite must be green
npm run build          # production build must succeed
```

## What makes a good pull request

- **One concern per pull request.** A bug fix and a refactor in the same
  diff are much harder to review and to revert.
- **Add a test for behaviour changes.** Accounting bugs are quiet — a wrong
  figure looks exactly like a right one until someone reconciles it.
- **Match the surrounding code.** Follow the existing naming, comment
  density, and structure rather than introducing a new style.
- **Explain the "why" in the commit message.** The what is visible in the
  diff; the reasoning is not.

## Areas where accuracy matters most

Changes to any of the following deserve extra care and a clear explanation
of the accounting rationale, ideally with a citation to the GAM or the
relevant COA circular:

- Debit/credit posting logic and the JEV lifecycle
- Document numbering and sequence allocation
- Trial balance and ledger aggregation
- Decimal handling — money is handled with bcmath and decimal columns, never
  floats. Please keep it that way.

## Reporting security issues

Please do **not** open a public issue for a security vulnerability. See
[SECURITY.md](SECURITY.md) for how to report it privately.
