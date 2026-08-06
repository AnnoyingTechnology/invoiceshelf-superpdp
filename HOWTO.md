# SUPER PDP operating HOWTO

This runbook is the normal owner workflow for manually sending, receiving, and
verifying French electronic invoices from InvoiceShelf. The Laravel scheduler
is optional; it can remain disabled.

## Recommended production posture

Enable manual processing while leaving every automatic action off:

```env
SUPERPDP_ENABLED=true
SUPERPDP_AUTOMATION_ENABLED=false
SUPERPDP_AUTO_SUBMIT=false
SUPERPDP_INCOMING_AUTO_IMPORT=false
SUPERPDP_ALLOW_PRODUCTION_AUTOMATION=false
SUPERPDP_BUSINESS_PROCESS_TYPE=S1
SUPERPDP_RECOVERY_COSTS_NOTE="<approved recovery-cost wording>"
SUPERPDP_LATE_PAYMENT_PENALTIES_NOTE="<approved late-payment wording>"
SUPERPDP_EARLY_PAYMENT_DISCOUNT_NOTE="<approved discount or no-discount wording>"
```

After changing server variables, clear InvoiceShelf's cached configuration and
restart PHP-FPM using the host's normal deployment process. **Settings → SUPER
PDP** should show **Manual operations ready**, a matched company scope, and the
expected production or sandbox connection.

These settings allow an authenticated company owner to use the explicit
buttons. They do not register a SUPER PDP schedule, submit invoices in the
background, or create Expenses automatically.

## Prerequisites

Before sending or receiving:

1. Sign in to InvoiceShelf as the selected company's owner and open **Settings
   → SUPER PDP**.
2. Click **Check connection** and confirm the expected environment, remote
   company, and `verified` state.
3. Confirm **Selected company scope: Matched**. The module intentionally binds
   one configured SUPER PDP account to one InvoiceShelf company.
4. Keep credentials only in the server `.env`; the browser never needs or
   receives them.
5. Maintain the seller's valid SIREN, VAT identifier when applicable, and full
   postal address in InvoiceShelf/module configuration.
6. For B2B customers, populate `tax_id` with a valid nine-digit SIREN or
   fourteen-digit SIRET and maintain a full billing or shipping address.
7. Confirm the recipient is reachable through the French electronic-invoicing
   directory before sending, and confirm the seller is designated for reception
   before expecting supplier invoices.
8. Configure the three legal notes from the seller's actual terms. They are
   included in the electronic invoice and must be reviewed as commercial/legal
   content, especially the late-payment rate and any early-payment discount.

## Send one invoice manually

### 1. Select and check the InvoiceShelf invoice

Create the invoice normally and put it in `SENT`, `VIEWED`, or `COMPLETED` state.
It then appears under **Send an InvoiceShelf invoice**.

Choose **Goods (B1)**, **Services (S1)**, or **Mixed (M1)**, then click **Check
invoice**. Invoice mapping is local, then the module performs a read-only lookup
in SUPER PDP's public French directory. It does not write an artifact, create a
synchronization row, or submit anything. Fix every
reported item in InvoiceShelf before continuing. Typical failures are a missing
buyer SIREN/SIRET, incomplete address, inconsistent totals, missing French
legal notes, or an invoice-level VAT allocation that cannot be mapped reliably.

The directory result is handled conservatively:

- one active address is selected automatically;
- an active bare-SIREN address is preferred when several entries exist;
- several active suffixed addresses require an explicit selection followed by
  another check;
- a missing or inactive address blocks preparation.

### 2. Prepare and validate

Choose CII XML, UBL XML, or Factur-X PDF, then click **Prepare & validate** and
confirm the prompt. Factur-X uses the normal InvoiceShelf invoice PDF as its
visible document; SUPER PDP does not generate a replacement invoice design.

This explicit action:

- maps the current InvoiceShelf invoice to EN16931 JSON;
- records the selected French billing framework and the configured PMT, PMD,
  and AAB legal notes;
- stores the EN16931 artifact privately;
- for Factur-X, stores and hashes the exact persisted InvoiceShelf PDF when one
  exists, otherwise the normal InvoiceShelf rendering, and embeds the structured
  invoice into that visual document;
- rechecks that the selected buyer address is still active;
- sends the data to SUPER PDP for conversion and validation;
- stores and hashes the converted artifact;
- creates or updates the company-scoped synchronization record.

It does **not** submit the invoice. A successful result is
`ready_to_submit`. A validation failure is not sendable.

InvoiceShelf does not expose a structured service/delivery date in this mapping,
so the invoice issue date is used as the delivery-date fallback. Confirm it is
appropriate for the invoice before submission. SUPER PDP currently rejects the
documented structured payment-account input during JSON conversion; the module
therefore omits that optional electronic group rather than generating an invalid
BT-84. Verify the reviewed commercial document still carries the intended
payment instructions.

### 3. Review the artifact and evidence

Open **Evidence**. Confirm:

- validation passed;
- the invoice number and counterparty are correct;
- the expected artifact format is available;
- there is no remote invoice ID or submission timestamp yet.

Download the EN16931 JSON and converted artifact from the evidence dialog when a
detail review is needed. Factur-X evidence also offers the exact **InvoiceShelf
PDF** that was supplied as the visual source, so branding and layout can be
compared before submission. Downloads are served through the authenticated
InvoiceShelf session; the server checks selected-company scope, configured
storage containment, and the recorded SHA-256 hash before returning a file.

### 4. Submit explicitly

Click **Send** only after review. The confirmation dialog requires the exact
InvoiceShelf invoice number. The backend verifies that value again before any
provider call.

The action is serialized and idempotent: after a successful provider response,
repeating the same request returns the existing synchronization evidence rather
than creating another remote invoice.

No scheduler or queue worker is required for this manual submission path.

SUPER PDP currently lowercases suffixed recipient identifiers during its
synchronous Peppol pre-check even when the submitted XML retains the directory's
uppercase identifier. If, and only if, that exact rejection occurs and a fresh
directory lookup still contains the exact active address, the module uses SUPER
PDP's documented `disable_pre_check` option for one guarded retry. Evidence
records that bypass. All other recipient and provider errors fail normally.

## Know whether a bill was submitted

Open **Evidence** for the row after submission.

| Evidence | Meaning |
| --- | --- |
| `prepared`, `converted`, or `ready_to_submit` | The invoice was **not** submitted. |
| `submitted` plus a remote invoice ID | SUPER PDP accepted the create-invoice API call and returned a durable identifier. |
| Submission timestamp | The local time at which that successful response was recorded. |
| SUPER PDP state / lifecycle events | The latest downstream status known from the provider. |
| `submission_failed` without remote ID/timestamp | No successful submission was recorded locally; investigate before retrying. |

Click **Refresh lifecycle** to poll events for that specific remote invoice. The
module stores provider event IDs idempotently. `submitted` proves provider API
acceptance; later lifecycle events are the evidence for routing, delivery,
recipient acceptance, or rejection.

## Receive supplier invoices manually

### 1. Discover the newest incoming invoices

Under **Receive supplier invoices**, click **Check for incoming**.

This is a latest-first, no-write provider query. It does not create an Expense,
stage files, or advance the scheduler's historical polling cursor. This avoids a
surprise historical backfill in the normal manual workflow.

An empty result means the latest provider query returned no incoming invoices;
it is distinct from an empty local activity table.

### 2. Receive selected documents

For the intended remote invoice, click **Receive documents** and confirm.

The module verifies that the remote invoice direction is incoming, records one
company-scoped synchronization row, and downloads both:

- the EN16931 JSON envelope;
- the Factur-X PDF.

It validates the PDF marker and records artifact hashes. The expected local
state is `incoming_staged`. Receipt alone does not create an InvoiceShelf
Expense.

### 3. Review or download

The invoice appears in **Received invoice inbox**. Use **EN16931 JSON**,
**Factur-X PDF**, or **Evidence** to review the staged record. The same
authorization, storage-containment, and hash checks used for outgoing downloads
apply here.

### 4. Import deliberately as an Expense

Select an InvoiceShelf **Expense category** and **Expense owner**, then click
**Import as Expense** and confirm.

The importer checks that:

- the synchronization row belongs to the selected company;
- the category belongs to that company;
- the chosen owner is a member of that company;
- the incoming currency exists and matches the company currency;
- the document is invoice type `380` with a positive total;
- the staged Factur-X PDF is readable.

It creates at most one Expense for the incoming synchronization row and attaches
the Factur-X PDF as the receipt. A repeated import returns the existing Expense
link rather than creating a duplicate.

Automatic Expense-import IDs in `.env` are not required for this manual path.

## Failure handling

- `mapping_failed` or a failed local check: correct the InvoiceShelf data, then
  check again.
- `preparation_failed`: the invoice was not submitted; inspect the error and
  retry preparation after correcting the provider/network/data issue.
- `validation_failed`: do not submit; correct the invoice or mapper input.
- `submission_failed`: verify that no remote ID or submission timestamp exists,
  then retry the same prepared synchronization row.
- `incoming_failed`: retry **Receive documents** after the download/data issue is
  understood.
- `import_blocked`: correct the category, owner, currency, type, or document
  problem before importing again.

Do not infer remote state from a blank local table. Use **Check for incoming** or
**Refresh lifecycle** for an explicit provider read.

### InvoiceShelf fails immediately after login

If the admin shell loads but `GET /api/v1/bootstrap` returns HTTP 500, diagnose
the InvoiceShelf bootstrap before investigating SUPER PDP routes. In particular:

1. verify that `storage` and `bootstrap/cache` are writable by the PHP-FPM domain
   user, including files and nested cache directories;
2. run all Artisan deployment and diagnostic commands as that domain user, not
   as root, so newly generated logs, sessions, and caches remain writable;
3. run `composer check-platform-reqs` and confirm the server PHP version is
   supported by the installed InvoiceShelf dependency lock;
4. check authenticated users for a null or invalid `currency_id` and reconcile
   it with the selected company's configured currency;
5. replay the failing route through nginx with the actual authenticated session,
   rather than relying only on a direct controller or CLI test;
6. do not work around a host-wide compatibility problem by weakening production
   error handling or globally changing InvoiceShelf's User queries in the
   module.

For the current host, the safe form is:

```bash
sudo -u accounting-julienarnaud-fr php artisan optimize:clear
```

After any root-level deployment operation, explicitly recheck ownership before
reloading PHP-FPM.

On the current production baseline, PHP 8.5 is outside the locked dependency
platform (`nette/schema` supports PHP 8.1–8.4). The preferred durable fix is PHP
8.4 or a separately staged InvoiceShelf/dependency upgrade.

## Optional scheduled processing

Scheduling is a separate operating mode, not a prerequisite for the manual
buttons. If it is ever enabled, InvoiceShelf's existing Laravel scheduler runs
`superpdp:run` every five minutes and the configured queue must be consumed.

Historical outgoing selection and incoming-cursor onboarding require deliberate
review before scheduled production processing is enabled. Keep these flags off
when using the manual workflow:

```env
SUPERPDP_AUTOMATION_ENABLED=false
SUPERPDP_AUTO_SUBMIT=false
SUPERPDP_INCOMING_AUTO_IMPORT=false
SUPERPDP_ALLOW_PRODUCTION_AUTOMATION=false
```

## CLI fallback

The owner interface is the normal path. The module commands remain available
for diagnostics and recovery:

```bash
php artisan superpdp:status --remote
php artisan superpdp:prepare-outgoing --invoice-id=<ID> --output-json --fail-on-invalid
php artisan superpdp:submit-outgoing --invoice-id=<ID> --dry-run --output-json
php artisan superpdp:poll-incoming --dry-run --limit=20 --allow-production
php artisan superpdp:poll-events --direction=out --allow-production
```

Provider-writing CLI actions retain their explicit `--allow-api` and
`--allow-production` gates. Normal operation should not require shell commands.
