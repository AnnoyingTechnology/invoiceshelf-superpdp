# SUPER PDP operating HOWTO

This runbook describes how an InvoiceShelf owner emits, receives, and verifies
electronic invoices with the SUPER PDP module. It also records the limits of the
current `v0.2.2` production preview so that a successful connection is not
mistaken for a complete invoice workflow.

## Current production posture

Keep processing paused until the blockers in [Known preview blockers](#known-preview-blockers)
are resolved. A green connection check proves that the configured credentials
reach a verified SUPER PDP company. It does not poll, prepare, submit, download,
or import an invoice.

The native screen is available to the selected company's owner under
**Settings → SUPER PDP**. It is the primary place to inspect connection state,
processing controls, queue health, totals, failures, and recent exchanges.

## Prerequisites

Before emitting or receiving an invoice:

1. Confirm **Production connected**, **verified**, and **Selected company scope:
   Matched** in **Settings → SUPER PDP**.
2. Keep credentials only in the server `.env`. Never enter them into the browser
   or commit them.
3. Confirm the InvoiceShelf company is bound through
   `SUPERPDP_INVOICESHELF_COMPANY_ID` and has a valid SIREN, VAT identifier when
   VAT applies, and complete postal address.
4. For every B2B customer, populate InvoiceShelf's `tax_id` with a valid
   nine-digit SIREN or fourteen-digit SIRET and maintain a complete billing or
   shipping address.
5. Confirm the recipient has activated a receiving PA/PDP before emission.
6. Confirm the seller is designated for reception in the electronic-invoicing
   directory before expecting incoming invoices. SUPER PDP's production
   guidance describes both conditions:
   <https://www.superpdp.tech/actualites/2026-05-04-super-pdp-ouvre-son-service-en-production/>.
7. Ensure Laravel's scheduler is already running. If the queue connection is
   asynchronous, ensure a worker consumes the configured SUPER PDP queue.

## Emit one invoice deliberately

### 1. Create and preflight the InvoiceShelf invoice

Create the invoice normally in InvoiceShelf and move it to `SENT`. The automated
selector also considers `VIEWED` and `COMPLETED` invoices.

Before any provider call or database write, validate one invoice locally:

```bash
php artisan superpdp:prepare-outgoing \
  --invoice-id=<INVOICE_ID> \
  --output-json \
  --fail-on-invalid
```

Do not proceed while the invoice appears under `invalid` or `failed`. Fix the
InvoiceShelf data or the mapper defect responsible for each reported issue.

### 2. Convert and validate without submitting

This command sends invoice data to SUPER PDP for conversion and validation,
writes the resulting artifact, and records a synchronization row. It does not
submit the invoice to its recipient:

```bash
php artisan superpdp:prepare-outgoing \
  --invoice-id=<INVOICE_ID> \
  --record \
  --convert=cii \
  --validate-converted \
  --allow-api \
  --allow-production \
  --output-json
```

The expected local state is `ready_to_submit`. This means the artifact was
converted and validation passed; it does not mean the invoice was sent.

### 3. Verify the exact submission candidate

Run the local submission checks without calling SUPER PDP:

```bash
php artisan superpdp:submit-outgoing \
  --invoice-id=<INVOICE_ID> \
  --dry-run \
  --output-json
```

Review the InvoiceShelf invoice ID, stable external ID, format, artifact path,
and SHA-256 hash. Resolve every reported failure before submission.

### 4. Submit only with explicit approval

Submission is an external accounting action. Once the exact candidate has been
reviewed, submit it deliberately:

```bash
php artisan superpdp:submit-outgoing \
  --invoice-id=<INVOICE_ID> \
  --allow-api \
  --allow-production \
  --output-json
```

Do not add `--skip-events` during normal operation: the initial lifecycle poll
provides the first remote status immediately after submission.

## Know whether an invoice was submitted

The local and remote states answer different questions:

| Evidence | Meaning |
| --- | --- |
| `prepared` or `converted` | Work is incomplete; the invoice was not submitted. |
| `ready_to_submit` | Conversion and validation passed; the invoice was not submitted. |
| `submitted` plus a remote invoice ID | SUPER PDP accepted the create-invoice API call and returned a durable identifier. |
| `submitted_at` | Local timestamp at which that successful response was recorded. |
| Remote state | Latest lifecycle status reported by SUPER PDP; use it to distinguish API acceptance from later routing, delivery, acceptance, or rejection. |
| `submission_failed` | No successful submission was recorded; inspect the failure before retrying. |

Refresh **Settings → SUPER PDP** after submission. The row must show local state
`Submitted` and a `Remote #…` identifier. Continue polling lifecycle events:

```bash
php artisan superpdp:poll-events \
  --direction=out \
  --allow-production
```

The module persists event IDs and status codes idempotently. A local
`submitted` state proves SUPER PDP accepted the API submission; it is not by
itself proof that the recipient accepted the invoice. SUPER PDP describes
lifecycle-message support here: <https://www.superpdp.tech/fonctionnalites/>.

## Receive invoices

### 1. Discover without persisting

Once directory registration has been confirmed, make the first provider query
as a dry run:

```bash
php artisan superpdp:poll-incoming \
  --dry-run \
  --limit=20 \
  --allow-production
```

This lists remote incoming IDs but does not create synchronization rows or move
the incoming cursor.

### 2. Record incoming metadata

After reviewing the intended starting point, record a controlled page:

```bash
php artisan superpdp:poll-incoming \
  --limit=20 \
  --allow-production
```

Recorded invoices appear in the native screen with direction `Incoming` and
local state `received`.

### 3. Stage the documents

Download and validate the EN16931 representation and Factur-X PDF without
creating an InvoiceShelf accounting record:

```bash
php artisan superpdp:process-incoming \
  --sync-id=<SYNC_ID> \
  --allow-api \
  --allow-production
```

The expected local state is `incoming_staged`. Artifacts are stored under the
configured private incoming-artifact directory.

### 4. Optionally import an InvoiceShelf Expense

Expense import is a separate accounting mutation. Configure and verify all of
these IDs first:

```env
SUPERPDP_INCOMING_COMPANY_ID=
SUPERPDP_INCOMING_EXPENSE_CATEGORY_ID=
SUPERPDP_INCOMING_CREATOR_ID=
SUPERPDP_INCOMING_AUTO_IMPORT=false
```

Then import one reviewed synchronization row explicitly:

```bash
php artisan superpdp:process-incoming \
  --sync-id=<SYNC_ID> \
  --allow-api \
  --allow-production \
  --import-expense
```

The expected state is `imported` with an InvoiceShelf Expense ID. The importer
checks that the company, category, creator, and currency belong together and
fails closed when ownership is ambiguous.

## Automated operation

The intended steady-state cycle discovers eligible outgoing invoices, prepares
and validates them, optionally submits ready artifacts, polls incoming invoices,
stages incoming documents, and refreshes lifecycle events. It is registered
with Laravel's scheduler every five minutes only when processing and scheduled
processing are enabled.

Relevant gates are:

```env
SUPERPDP_ENABLED=true
SUPERPDP_AUTOMATION_ENABLED=true
SUPERPDP_ALLOW_PRODUCTION_AUTOMATION=true
SUPERPDP_AUTO_SUBMIT=false
SUPERPDP_INCOMING_AUTO_IMPORT=false
```

Do not enable these production settings yet. In particular, keep automatic
submission and automatic Expense import false until the prepared artifacts and
incoming ownership configuration have been reviewed.

## Known preview blockers

The following `v0.2.2` gaps must be resolved before scheduled production
processing is enabled:

- outgoing selection has no onboarding cutoff and can select historical
  `SENT`, `VIEWED`, or `COMPLETED` invoices;
- incoming polling has no initialized onboarding cursor and can discover
  historical incoming invoices;
- a single invoice-level VAT rate is supported; ambiguous multiple
  invoice-level VAT rates fail closed until InvoiceShelf can provide a reliable
  per-line allocation;
- customers without a valid SIREN/SIRET fail B2B mapping, as they should;
- the native interface does not yet provide a per-invoice submission action,
  full lifecycle evidence view, incoming document download, or controlled
  Expense-import action.

Until these are fixed, use only deliberate single-invoice commands after review
and leave scheduled production processing paused.

## Failure handling

- `mapping_failed`: correct the InvoiceShelf data or mapper, then update the
  invoice before retrying.
- `conversion_failed`: inspect the provider/network error and retry after the
  configured delay.
- `validation_failed`: do not submit; correct the invoice or mapping.
- `submission_failed`: confirm that no remote ID or `submitted_at` was recorded
  before retrying.
- `incoming_failed`: retry staging after the failure is understood.
- `import_blocked`: correct the company/category/creator/currency ownership
  configuration before attempting Expense import again.

Never interpret an empty activity table as evidence that there are no remote
invoices. It only means no synchronization records matching the selected
company and filters have been recorded locally.
