# InvoiceShelf SUPER PDP

[![CI](https://github.com/AnnoyingTechnology/invoiceshelf-superpdp/actions/workflows/ci.yml/badge.svg)](https://github.com/AnnoyingTechnology/invoiceshelf-superpdp/actions/workflows/ci.yml)

An update-safe InvoiceShelf module for exchanging French electronic invoices
through [SUPER PDP](https://www.superpdp.tech/). It keeps all integration code,
state, scheduling, and migrations under `Modules/SuperPdp`; no InvoiceShelf core
file is patched.

The integration is implemented and exercised against the SUPER PDP sandbox,
including a native InvoiceShelf operations screen. Version `v0.3.4` provides the
complete manual send/receive workflow while leaving scheduled
processing and every automatic mutation independently disabled. No production
invoice has been submitted by this implementation. Source and preview releases
are published at
[AnnoyingTechnology/invoiceshelf-superpdp](https://github.com/AnnoyingTechnology/invoiceshelf-superpdp).

Use [`HOWTO.md`](HOWTO.md) for the emission, reception, and submission-evidence
workflow. Current readiness and production gates are tracked in
[`STATUS.md`](STATUS.md).

## What it does

- maps eligible InvoiceShelf invoices to strict EN16931 data;
- converts them to CII or UBL, or combines the InvoiceShelf visual PDF with the
  structured data as Factur-X, and validates the result through SUPER PDP;
- stores artifacts durably, checks their hashes, and submits each invoice at
  most once from the local workflow;
- polls remote invoice events without confusing local processing state with
  remote lifecycle status;
- discovers incoming invoices across paginated direction-filtered results;
- downloads and validates the EN16931 envelope and Factur-X artifact;
- optionally imports a staged incoming invoice as one InvoiceShelf Expense;
- runs manually, inline for diagnostics, or through Laravel's scheduler and
  queue;
- exposes redacted operational status commands and owner-authenticated API
  endpoints;
- adds an owner-only SUPER PDP screen to InvoiceShelf Settings for local invoice
  checks, preparation/validation, artifact review, explicitly confirmed
  submission, lifecycle evidence, incoming discovery/receipt/download, and
  controlled Expense import.

## Compatibility

| InvoiceShelf | Status | Notes |
| --- | --- | --- |
| 2.1.1 / Laravel 11 / PHP 8.2+ | Tested | Current development host; PHP 8.5 was used for verification. |
| 2.4.2 / Laravel 13 / PHP 8.4+ | Tested | The exact release ZIP was installed in a clean 2.4.2 checkout; migrations, command discovery, and all module tests passed on PHP 8.4. |
| 3.x | Not supported yet | Its module API, directory layout, Registry integration, and signed marketplace contract differ from 2.x. |

The published preview channel targets InvoiceShelf 2.x. See
[`PUBLISHING.md`](PUBLISHING.md) for the GitHub and 3.x strategy.

## Safety defaults

Every mutating or automated feature is disabled by default:

- `SUPERPDP_ENABLED=false`
- `SUPERPDP_AUTOMATION_ENABLED=false`
- `SUPERPDP_AUTO_SUBMIT=false`
- `SUPERPDP_INCOMING_AUTO_IMPORT=false`
- `SUPERPDP_ALLOW_PRODUCTION_AUTOMATION=false`

Manual API commands require an explicit `--allow-api` switch where applicable.
Commands verify the remote company and refuse production unless the matching
`--allow-production` switch is passed. Scheduled production automation requires
both that command switch and the persistent production-automation setting.

Outgoing preparation and submission use stable external identifiers, unique
jobs, an application lock, persisted state, and artifact hash verification.
These checks address the high-consequence case of submitting the same accounting
document twice without adding speculative machinery to recoverable local steps.

## Installation

From a GitHub release asset whose ZIP root contains `SuperPdp/`:

```bash
cd /path/to/InvoiceShelf
unzip /path/to/invoiceshelf-superpdp-<version>.zip -d Modules
php artisan module:migrate SuperPdp --force
php artisan module:enable SuperPdp
php artisan config:clear
```

For this development copy the module is already located at
`Modules/SuperPdp`. Run the migration and enable commands only when the local
module registry requires them.

Do not install a release over an existing module directory without a backup or
an atomic deployment step. Database migrations are forward-only; disabling the
module does not delete synchronization or expense data.

## Configuration

Copy the SUPER PDP section from [`.env.example`](.env.example) into the host
InvoiceShelf `.env`. Never commit the populated file.

At minimum, configure:

```env
SUPERPDP_ENABLED=false
SUPERPDP_BASE_URL=https://api.superpdp.tech
SUPERPDP_CLIENT_ID=
SUPERPDP_CLIENT_SECRET=
SUPERPDP_INVOICESHELF_COMPANY_ID=
SUPERPDP_COMPANY_NUMBER_SCHEME=fr_siren
SUPERPDP_COMPANY_NUMBER=
SUPERPDP_BUSINESS_PROCESS_TYPE=S1
SUPERPDP_RECOVERY_COSTS_NOTE=
SUPERPDP_LATE_PAYMENT_PENALTIES_NOTE=
SUPERPDP_EARLY_PAYMENT_DISCOUNT_NOTE=
SUPERPDP_SELLER_ELECTRONIC_ADDRESS_SCHEME=0225
SUPERPDP_SELLER_ELECTRONIC_ADDRESS_VALUE=
QUEUE_CONNECTION=database
```

The client also accepts `SUPERPDP_ACCESS_TOKEN` for a deliberately
externally-managed token. When both are absent it can use the legacy
`PDP_CLIENT_ID`, `PDP_CLIENT_SECRET`, and `PDP_COMPANY` names, but new installs
should use the `SUPERPDP_*` names.

The default `0225` electronic-address scheme carries a French SIREN. A 14-digit
SIRET is normalized to its first nine digits; malformed values fail closed.
`SUPERPDP_INVOICESHELF_COMPANY_ID` binds synchronization rows and the native
operations screen to one InvoiceShelf company. It must be set before any remote
manual operation, polling, or automation is enabled.

The billing framework is selected per manual operation in the native screen:
`B1` for goods, `S1` for services, or `M1` for a mixed invoice. The environment
value is its default and is also used by optional automation. The three French
legal-note values become invoice terms, so configure them from the seller's
approved terms rather than copying generic wording. The local check fails when
any of them is blank.

After changing the environment:

```bash
php artisan config:clear
php artisan superpdp:status
php artisan superpdp:status --remote
```

The status output reports whether credentials are configured but never returns
them. The equivalent authenticated API endpoint is
`GET /api/v1/superpdp/status`; append `?remote=1` for the read-only connectivity
check.

## Native InvoiceShelf interface

Company owners can open **Settings → SUPER PDP**. The module registers this as a
child of InvoiceShelf's existing authenticated Settings route; it does not add a
second application or login. The page uses the selected-company header already
managed by InvoiceShelf and shows only synchronization rows belonging to that
company.

The screen displays redacted credential presence, endpoint and remote
environment checks, all automation gates, queue health, direction/status totals,
recent synchronization rows, and truncated failure messages. It also provides
the normal manual operating path:

1. select its goods, services, or mixed billing framework and check both its
   EN16931 data and live recipient-directory routing;
2. explicitly transmit it for conversion and validation, then download/review
   the generated EN16931 and CII/UBL/Factur-X artifacts;
3. type the exact invoice number before the separately enabled **Send** action;
4. inspect the returned remote ID, submission time, and lifecycle events;
5. discover the newest incoming invoices without moving the scheduler cursor,
   receive selected documents, download them, and deliberately import one as an
   Expense with a chosen category and owner.

Provider payloads, storage paths, client IDs, secrets, and access tokens are not
sent to the browser. Artifact downloads are selected-company scoped, confined to
the configured private storage roots, and hash-checked immediately before being
served. The interface never writes `.env` or toggles automation settings.

### Authentication model

SUPER PDP's [OpenAPI](https://api.superpdp.tech/openapi/superpdp.json) describes client credentials for accessing the API
client's own company data, which fits a self-hosted, bring-your-own-credentials
installation. Authorization Code OAuth is required for a publisher-controlled
client that onboards other users or companies. That multi-tenant onboarding
flow is not implemented; do not share one client secret across module installs.

## Optional queue and scheduler

The manual interface does not require scheduled SUPER PDP processing. It works
with `SUPERPDP_AUTOMATION_ENABLED=false`, `SUPERPDP_AUTO_SUBMIT=false`, and
`SUPERPDP_INCOMING_AUTO_IMPORT=false`.

When automation is deliberately enabled, the module registers `superpdp:run`
every five minutes with Laravel's existing scheduler. Use the existing
InvoiceShelf scheduler and queue worker; the configured queue defaults to
`default`.

```bash
php artisan queue:work --queue=default --tries=3
```

Then enable automation in stages:

```env
SUPERPDP_ENABLED=true
SUPERPDP_AUTOMATION_ENABLED=true
SUPERPDP_AUTO_SUBMIT=false
SUPERPDP_INCOMING_AUTO_IMPORT=false
SUPERPDP_QUEUE=default
```

First let preparation, polling, and staging run while inspecting
`superpdp:status`. Enable `SUPERPDP_AUTO_SUBMIT` only after prepared sandbox
artifacts are correct. Expense import should remain off until the three incoming
ownership IDs below have been verified:

```env
SUPERPDP_INCOMING_COMPANY_ID=
SUPERPDP_INCOMING_EXPENSE_CATEGORY_ID=
SUPERPDP_INCOMING_CREATOR_ID=
SUPERPDP_INCOMING_AUTO_IMPORT=false
```

The importer verifies that the company, category, creator, and currency belong
together. An ambiguous invoice remains staged with `import_blocked`; it is not
silently assigned to an arbitrary ledger account.

## Commands

| Command | Purpose |
| --- | --- |
| `superpdp:status {--remote}` | Redacted local health and optional remote connectivity. |
| `superpdp:smoke {--validate=}` | Configuration smoke check and optional file validation. |
| `superpdp:prepare-outgoing` | Inspect/map invoices; optionally record, convert, and validate. |
| `superpdp:submit-outgoing` | Dry-run or submit already validated local artifacts. |
| `superpdp:poll-incoming` | Discover incoming invoices; `--dry-run` does not persist. |
| `superpdp:process-incoming` | Stage incoming artifacts and optionally import an Expense. |
| `superpdp:poll-events` | Synchronize remote lifecycle events. |
| `superpdp:download-invoice` | Download one remote representation. |
| `superpdp:run` | Dispatch one guarded automation cycle; `--inline` is diagnostic. |
| `superpdp:sandbox-cycle --no-submit` | Generate and validate a synthetic sandbox invoice without submitting it. |

Use `php artisan help <command>` for all filters and safety switches.

Examples:

```bash
php artisan superpdp:prepare-outgoing --invoice-id=123 --record
php artisan superpdp:prepare-outgoing --invoice-id=123 --record \
  --convert=cii --validate-converted --allow-api
php artisan superpdp:submit-outgoing --invoice-id=123 --dry-run
php artisan superpdp:poll-incoming --dry-run --limit=20
php artisan superpdp:process-incoming --sync-id=7 --allow-api
php artisan superpdp:process-incoming --sync-id=7 --allow-api --import-expense
```

## State and artifacts

Local outgoing states include `prepared`, `converted`, `ready_to_submit`,
`validation_failed`, `conversion_failed`, `submission_failed`, and `submitted`.
The latest SUPER PDP lifecycle value is stored separately in `remote_status`.

Incoming states include `received`, `incoming_staged`, `incoming_failed`,
`import_blocked`, and `imported`. The module creates at most one Expense per
incoming sync row.

Artifacts default to:

- `storage/app/superpdp/outgoing`
- `storage/app/superpdp/incoming`
- `storage/app/superpdp/sandbox`

They contain accounting data and must be covered by the host's backup, access
control, retention, and incident-response policies. The module writes through a
temporary file followed by an atomic rename and uses mode `0640` where the
filesystem supports it.

## Tests

Run the module-owned integration runner from the InvoiceShelf root:

```bash
php Modules/SuperPdp/Tests/run.php
vendor/bin/pint --test Modules/SuperPdp
composer validate Modules/SuperPdp/composer.json --no-check-publish
```

The 64-test suite covers mapping and identifier compliance, conversion and validation,
artifact integrity, submission idempotency, retry state, incoming pagination,
clean-PDF rejection, explicit Expense ownership and idempotency, queue dispatch,
production gates, event ordering, manual read-only discovery, selected receive,
typed submission confirmation, owner authorization, company isolation,
provider-metadata isolation, and credential redaction. The browser smoke test in
`Tests/ui-smoke.mjs` also exercises both native APIs and the rendered controls in
Chromium.

The customer PDF supplied for local evaluation is not part of the repository or
test fixtures. It begins with an HTTP response envelope before the PDF marker;
the clean-PDF test uses synthetic bytes to cover that failure without publishing
customer data.

## Known boundaries

- InvoiceShelf 3.x requires a dedicated port and marketplace manifest.
- The module polls; it does not expose a SUPER PDP webhook receiver.
- Server environment changes remain outside the interface. Invoice submission
  and Expense import are deliberate, separately confirmed operator actions.
- The SUPER PDP JSON-to-CII converter currently rejects its documented payment
  account structure as an empty BT-84. Preparation therefore omits the optional
  payment-instructions group instead of emitting an invalid account. Keep
  payment details in the reviewed commercial invoice and re-enable structured
  payment data only after a provider contract test passes.
- Buyer routing is resolved from the live French directory. A sole active entry
  is deterministic; an active bare-SIREN entry is preferred; multiple suffixed
  entries require an explicit UI choice; and inactive or missing entries block
  preparation. SUPER PDP currently lowercases suffixes in its synchronous
  Peppol pre-check. The submission service retries without that provider check
  only when the rejected lowercase address exactly matches a freshly verified
  active directory entry, and records the bypass in evidence.
- Outgoing Factur-X preparation never asks SUPER PDP to invent the visible
  invoice. It stores and hashes the existing persisted InvoiceShelf invoice PDF
  when available, otherwise renders the normal InvoiceShelf template, and sends
  that exact visual PDF together with EN16931 data through the provider's
  multipart conversion. Evidence exposes both the InvoiceShelf source PDF and
  the resulting validated Factur-X.
- Automatic Expense creation is intentionally opt-in and records the gross
  amount with the original invoice attached; richer tax-ledger posting is left
  to an explicit accounting design.
- No production invoice has been sent by this implementation.

## Sandbox notes

On 2026-08-05 the configured account was read successfully as a verified
`sandbox` company. A read-only incoming poll completed, and
`superpdp:sandbox-cycle --no-submit` generated a synthetic Factur-X PDF and
received a passing validation report. A subsequent sandbox-only cycle submitted
another SUPER PDP-generated synthetic invoice and immediately synchronized its
first `api:uploaded` event. No real customer document was uploaded, and no
production company was called.

On 2026-08-06 a second sandbox contract probe used provider-generated synthetic
invoice content with an active suffixed French-directory recipient. It reproduced
SUPER PDP's lowercase-suffix pre-check rejection. The documented
`disable_pre_check` path then accepted the same validated UBL artifact and
returned a durable sandbox invoice ID with `api:uploaded`. Normal production
submission retains the pre-check unless the exact, narrowly tested condition is
met after a fresh directory lookup.

On 2026-08-06 a branded-PDF contract probe exercised SUPER PDP's multipart
Factur-X conversion without submission. The returned PDF passed provider
validation, retained the source page pixel-for-pixel and with the same extracted
text hash, and contained the embedded `factur-x.xml` attachment.
