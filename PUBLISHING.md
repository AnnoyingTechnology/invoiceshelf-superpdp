# Publication plan

The public source repository is
[`AnnoyingTechnology/invoiceshelf-superpdp`](https://github.com/AnnoyingTechnology/invoiceshelf-superpdp).
This document records the chosen release contract and the checks required for
future versions.

## Recommendation

Publish the contents of `Modules/SuperPdp` as the root of a dedicated GitHub
repository. Use Git tags and GitHub Releases for source history, review, issues,
and versioned installation assets. The installable ZIP must contain a single
top-level `SuperPdp/` directory; GitHub's automatic source archives do not have
that shape, so attach the artifact produced by `tools/build-release.sh`.

Start with an InvoiceShelf 2.x release channel. A practical sequence is:

1. `0.1.x`: backend-focused sandbox preview.
2. `0.2.x`: native InvoiceShelf operations-screen preview with owner-only,
   selected-company observability.
3. `0.3.x`: complete manual check/prepare/review/send/receive/import workflow.
4. `0.9.x`: release candidate after documented upgrade/rollback testing.
5. `1.0.0`: after an authorized production pilot and operator runbook review.

Do not advertise InvoiceShelf 3.x support from the same artifact yet.

## Publication decisions

- GitHub repository: `AnnoyingTechnology/invoiceshelf-superpdp`.
- Composer package: `annoyingtechnology/invoiceshelf-superpdp`.
- License: AGPL-3.0-only, aligned with the host license file and the emerging
  InvoiceShelf 3.x marketplace contract.
- Current support posture: public native manual-operations preview (`v0.3.3`
  pre-release).
- Authentication: every self-hosted installation brings its own SUPER PDP API
  client; no publisher credential is shared.
- Production automation remains disabled by default. An authorized staged pilot
  now has the exact `v0.3.0` artifact installed with all scheduled and automatic
  actions off; general production support is not claimed until the pilot
  completes.
- The native interface is required in every production candidate; CLI and JSON
  observability alone are insufficient.

## Authentication implications

For a self-hosted module where the operator supplies a client belonging to its
own SUPER PDP company, the official OpenAPI documents the client-credentials
flow used by this code.

If a single publisher-owned API client onboards unrelated InvoiceShelf users,
the module needs Authorization Code OAuth instead. That requires callback routes,
state/PKCE protection where supported, encrypted per-company token storage,
refresh/revocation handling, a consent UI, and multi-company isolation. It should
be implemented as a separate, tested feature rather than sharing one secret in
`.env` across customers.

## Compatibility findings

### InvoiceShelf 2.x

The current stable 2.4.2 tree still uses the Nwidart-compatible module layout
present in the development host. Its installer extracts an archive and copies
its root into `Modules/`, which is why the release asset must contain
`SuperPdp/module.json`, not files directly at the ZIP root.

The code has been runtime-tested on InvoiceShelf 2.1.1. The exact locally built
release ZIP was also installed into disposable, clean InvoiceShelf 2.1.1 and
2.4.2 checkouts: all application and module migrations completed, command
discovery worked, and the module test suite passed. That clean-host exercise runs
in release CI so compatibility cannot drift.

### InvoiceShelf 3.x

The current 3.x development branch uses `invoiceshelf/modules` 3.2, an `app/`
module layout, Registry-based settings/menu integration, and a signed marketplace
contract. Marketplace packages declare schema version, slug, version, license,
InvoiceShelf/PHP/module-API compatibility, dependency policy, migration policy,
and asset metadata. The marketplace verifies a signed manifest and artifact
hash before installation.

A 3.x port should therefore live on its own compatibility branch until it can
share business services safely. Adding unverified 3.x fields to the 2.x package
would create a false compatibility signal without improving the current release.

## Release checklist

Before every tag:

1. Run the test, formatter, and manifest checks documented in `README.md`.
2. Run the suite in clean supported InvoiceShelf versions and databases.
3. Scan the entire history and working tree for secrets, `.env` files, access
   tokens, invoices, PDFs, and generated artifacts.
4. Confirm all automation flags in `.env.example` remain false.
5. Build the ZIP and inspect its file list and hashes.
6. Install that exact ZIP in a disposable host, migrate, enable, run status, and
   exercise the no-submit sandbox cycle.
7. Tag the reviewed commit using semantic versioning.
8. Attach the ZIP plus SHA-256 checksum to a GitHub Release and record upgrade
   or migration notes.

Never use the real customer invoice as a public fixture. Synthetic examples
should cover malformed wrappers and accounting edge cases.

## Current CI boundaries

The GitHub Actions workflow remains deliberately small and enforces useful
release boundaries:

- secret scanning and forbidden-artifact checks;
- PHP syntax, Pint, and the module runner;
- clean-host tests for the supported InvoiceShelf matrix;
- reproducible ZIP construction and inspection;
- release artifact checksum generation on version tags.

Do not add automatic repository creation, marketplace upload, production API
calls, or production deployment. Those remain explicit owner-approved actions.

## Marketplace path

GitHub Releases are sufficient for direct 2.x distribution. Listing in an
InvoiceShelf-operated marketplace is a separate publisher relationship and may
require their API token, review, metadata, signing, and release process.

For 3.x, the signed marketplace contract should be implemented only from the
official stable specification available at porting time. A generic GitHub ZIP is
not a substitute for that trust chain.
