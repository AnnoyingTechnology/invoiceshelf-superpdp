# Implementation status

Last updated: 2026-08-05

## Current position

The development tree now implements the owner-operated workflow end to end in
InvoiceShelf's authenticated **Settings → SUPER PDP** screen. It is not a
separate application and has no separate login.

Manual outgoing operations now include:

- selected-company listing of eligible InvoiceShelf invoices;
- local-only structured EN16931 preflight;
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

The PHP suite has 49 passing tests. It covers authorization, company isolation,
metadata redaction, local-only discovery, selected receipt without accounting
mutation, typed submission confirmation, duplicate-send prevention, artifact
containment/integrity, explicit Expense ownership, and the existing protocol,
mapping, queue, and automation behavior. The native assets build successfully
and the browser smoke test now requires both dashboard and manual-workspace APIs
plus the outgoing/incoming controls.

## Production posture

Production currently has the exact `v0.2.2` release installed. It has verified
credentials, a matched InvoiceShelf company scope, and passing local EN16931
preflight for the current invoice after the VAT/SIREN fixes. That installed
release does not yet contain the manual-operation controls described above.

The next release/deployment must install this development tree before the owner
expects those buttons. Deployment verification must remain non-submitting:

- `SUPERPDP_ENABLED=true` for manual operations;
- `SUPERPDP_AUTOMATION_ENABLED=false`;
- `SUPERPDP_AUTO_SUBMIT=false`;
- `SUPERPDP_INCOMING_AUTO_IMPORT=false`;
- `SUPERPDP_ALLOW_PRODUCTION_AUTOMATION=false`;
- no SUPER PDP schedule registered;
- no real invoice submission during rollout verification.

After deployment, the owner should be able to refresh the native screen, check
an InvoiceShelf invoice locally, prepare/review it deliberately, and decide
separately whether to send. Incoming discovery/receipt/import follows the same
manual separation. Scheduler onboarding cutoffs are therefore not blockers for
the requested manual workflow; they remain prerequisites only for future
scheduled production processing.

## Remaining release work

1. run formatting, clean-host CI, secret/artifact scans, and release packaging;
2. publish a new GitHub release containing the manual operations;
3. deploy that exact ZIP atomically to production and run migrations/cache
   clearing without changing credentials or automation flags;
4. exercise authenticated UI/API reads and the local invoice check only;
5. obtain the owner's explicit decision before any real provider preparation,
   receipt, Expense import, or invoice submission.

No production invoice has been submitted by this implementation.
