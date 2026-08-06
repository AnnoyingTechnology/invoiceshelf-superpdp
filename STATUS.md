# Implementation status

Last updated: 2026-08-06

## Current position

The development tree now implements the owner-operated workflow end to end in
InvoiceShelf's authenticated **Settings → SUPER PDP** screen. It is not a
separate application and has no separate login.

Manual outgoing operations now include:

- selected-company listing of eligible InvoiceShelf invoices;
- structured EN16931 preflight plus a read-only live recipient-directory check;
- deterministic recipient resolution and an explicit selector when several
  active suffixed addresses make routing ambiguous;
- explicit provider conversion and validation;
- authenticated, hash-checked EN16931/converted-artifact downloads;
- a separate submit action requiring the exact invoice number;
- durable remote invoice ID, submission timestamp, state, and lifecycle events;
- an explicit per-invoice lifecycle refresh.

Manual incoming operations now include:

- latest-first provider discovery without local writes or cursor movement;
- explicit receive/stage of one verified incoming invoice;
- authenticated, hash-checked EN16931 and Factur-X downloads;
- an InvoiceShelf inbox and evidence view;
- deliberate Expense import with an owner-selected company category and member;
- idempotency preventing duplicate Expense creation.

Credentials, provider payloads, and server paths are not returned to the
browser. All operational routes require InvoiceShelf authentication, selected
company membership, and company ownership. Submission is serialized and becomes
a no-op after durable success.

The PHP suite has 64 passing tests. It covers authorization, company isolation,
metadata redaction, local-only discovery, selected receipt without accounting
mutation, typed submission confirmation, duplicate-send prevention, artifact
containment/integrity, explicit Expense ownership, and the existing protocol,
mapping, queue, and automation behavior. The native assets build successfully
and the browser smoke test now requires both dashboard and manual-workspace APIs
plus the outgoing/incoming controls.

## Production posture

The exact `v0.3.5` release ZIP was installed atomically in production on
2026-08-06, with `v0.3.4` retained as
`Modules/SuperPdp.v0.3.4-backup-20260806-pre-v0.3.5`. Earlier deployment backups
are also retained. There were no new migrations. The deployment cleared
InvoiceShelf caches as the domain user and reloaded PHP-FPM.

The production safety posture remains:

- `SUPERPDP_ENABLED=true` for manual operations;
- `SUPERPDP_AUTOMATION_ENABLED=false`;
- `SUPERPDP_AUTO_SUBMIT=false`;
- `SUPERPDP_INCOMING_AUTO_IMPORT=false`;
- `SUPERPDP_ALLOW_PRODUCTION_AUTOMATION=false`;
- no SUPER PDP schedule registered;
- no real invoice submission during rollout verification.

Post-deployment checks found all 12 SUPER PDP routes and no registered SUPER PDP
schedule. The remote identity remains verified in production and matches the
configured company number. The manual workspace loads 50 recent eligible
outgoing candidates, four Expense categories, and one eligible Expense owner.

The first real preparation of InvoiceShelf invoice `93` exposed a gap in
`v0.3.2`: its local check reported ready, but SUPER PDP rejected conversion. The
provider required currency on the VAT-total amount, a French billing mode, and
the PMT/PMD/AAB legal notes. Its converter also generated an invalid empty BT-84
from the documented payment-account JSON shape. The deployed `v0.3.3` fixes the
required mapping, omits that broken optional payment group, adds the billing-mode
selector, and makes local preflight enforce the same requirements.

After deployment, invoice `93` was prepared again as a services invoice (`S1`).
SUPER PDP converted the corrected EN16931 payload to CII and its validation
passed. The synchronization row is `ready_to_submit`; both artifact hashes match,
the previous failure is cleared, and the row has no provider invoice ID or
submission timestamp. The operation did not submit the invoice. The configured
legal-note wording remains an operator review item before the separate **Send**
action.

The operator then explicitly attempted submission. SUPER PDP returned HTTP 400
before creating an invoice because the buyer receives at an active suffixed
directory address while `v0.3.3` had prepared the bare SIREN address. The local
row is `submission_failed` with no provider invoice ID or submission timestamp,
so no successful production submission occurred.

The deployed `v0.3.4` resolves the live directory during both check and
preparation. It automatically selects only deterministic addresses, exposes a
selector for multiple active suffixes, and blocks missing or inactive entries.
Sandbox contract testing also reproduced a SUPER PDP bug that lowercases a valid
uppercase suffix only during synchronous pre-check. A provider-generated,
validated synthetic UBL invoice was accepted in sandbox with a durable ID and
`api:uploaded` when using the documented `disable_pre_check` path. Production
code uses that path only after the exact lowercase rejection and a fresh exact
active-directory match; all other errors fail closed.

After the `v0.3.4` deployment, invoice `93` was prepared once more as `S1` using
the sole active suffixed recipient returned by the live directory. SUPER PDP
conversion and validation passed, both local hashes verify, and a submission
dry-run finds the one expected ready artifact. The row is `ready_to_submit` with
no provider invoice ID or submission timestamp. This deployment and preparation
did not submit the invoice; a fresh explicit **Send** confirmation remains
required.

The owner then used that explicit confirmation. SUPER PDP accepted production
invoice `93` at the correct active recipient address without the guarded
pre-check bypass. Durable local evidence includes the provider invoice ID and
submission timestamp. Provider events progressed through submitted, sent,
received, and made-available French statuses, with PPF validation and Flow 1
events. This is the first production invoice deliberately sent by the module.

The deployed `v0.3.5` corrects a separate Factur-X presentation regression.
Outgoing Factur-X now uses the exact persisted InvoiceShelf PDF when available,
otherwise the normal InvoiceShelf rendering, as the multipart visual source.
The source PDF is stored, hashed, and downloadable alongside the resulting
hybrid document. JSON-only Factur-X conversion is rejected. A synthetic branded
sandbox contract test returned a provider-valid Factur-X with identical pixels,
the same extracted text, and an embedded `factur-x.xml`; it did not submit an
invoice.

After deployment, the new PDF-source service rendered invoice `93` in memory as
a clean, hash-verifiable InvoiceShelf PDF using its configured template. The
existing submitted synchronization row, provider ID, and submission timestamp
remained unchanged. This check did not prepare, convert, or submit anything.

On 2026-08-06 the first authenticated browser bootstrap after deployment
returned HTTP 500 before the SUPER PDP screen could load. Two production faults
were found. The owner account had a null `users.currency_id`; it was reconciled
to the company's configured EUR currency (ID 3), and all remaining users were
checked. More importantly, earlier root-run Artisan diagnostics had created a
root-owned Laravel log and cache paths. The PHP-FPM domain user could neither
write the cache nor log the resulting exception.

Ownership of `storage` and `bootstrap/cache` was restored to the domain user,
Laravel caches were cleared as that user, and PHP-FPM was restarted. A request
replayed through nginx with the owner's exact active file session then returned
HTTP 200. The domain pool's `error_reporting` was also restored from `E_ALL` to
the production-compatible `E_ALL & ~E_DEPRECATED` while this unsupported PHP 8.5
runtime remains in use. No invoice or synchronization data was changed.

The host currently provides PHP 8.5.7 only. `composer check-platform-reqs`
reports that the installed dependency lock is not PHP 8.5-compatible
(`nette/schema` supports PHP 8.1–8.4), and the CLI exposes further dependency
deprecations. The ownership and data repairs restore this instance, but the
durable host-level remediation is to run the locked InvoiceShelf application on
PHP 8.4 or complete a separately tested InvoiceShelf/dependency upgrade. The
module will not add a global User-model override for a host-runtime
incompatibility.

The release commit passed CI on InvoiceShelf 2.1.1/PHP 8.3 and InvoiceShelf
2.4.2/PHP 8.4, including 49 module tests, formatting, native-asset reproduction,
private-artifact scanning, and ZIP verification:
<https://github.com/AnnoyingTechnology/invoiceshelf-superpdp/actions/runs/31041006846>.
The final `v0.3.2` patch passed the same matrix and package checks:
<https://github.com/AnnoyingTechnology/invoiceshelf-superpdp/actions/runs/31041784545>.
The `v0.3.3` preparation-contract release passed the same matrix with 52 module
tests and the reproducible package/private-artifact checks:
<https://github.com/AnnoyingTechnology/invoiceshelf-superpdp/actions/runs/31080541984>.
The `v0.3.4` recipient-routing release passed the same matrix with 59 module
tests, native-asset reproduction, secret scanning, and ZIP verification:
<https://github.com/AnnoyingTechnology/invoiceshelf-superpdp/actions/runs/31082540797>.
The `v0.3.5` Factur-X presentation release passed the same matrix with 64 module
tests and the same formatting, native-asset, secret, and package checks:
<https://github.com/AnnoyingTechnology/invoiceshelf-superpdp/actions/runs/31089200620>.

## Operational next steps

1. the owner can open **Evidence** for submitted invoice `93` and use **Refresh
   lifecycle** to retain later provider events;
2. use **Check invoice** freely; it performs local validation and a read-only
   public-directory lookup;
3. review and configure the seller's real PMT, PMD, and AAB wording before
   submitting any prepared electronic invoice;
4. treat **Prepare & validate**, **Receive documents**, **Import as Expense**,
   and **Send** as separate explicit production decisions;
5. keep scheduler onboarding cutoffs on the future-automation list; they are not
   blockers for the requested manual workflow;
6. move production to a PHP version supported by the installed InvoiceShelf
   dependency lock, preferably PHP 8.4, before treating PHP 8.5 compatibility as
   solved.

One production invoice has been deliberately submitted by the owner. Installing
or verifying a release must never submit another invoice automatically.
