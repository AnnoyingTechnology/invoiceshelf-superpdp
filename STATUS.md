# Implementation status

Last updated: 2026-08-05

## Current position

The SUPER PDP protocol integration, durable synchronization state, guarded
automation, sandbox verification, release packaging, and native InvoiceShelf
operations screen are implemented. The screen is a child of InvoiceShelf's
existing authenticated Settings layout, is owner-only, and scopes rows to the
selected company. It has no separate login and never receives provider
credentials or stored invoice payloads.

The interface displays connection/environment state, automation gates, queue
health, incoming/outgoing totals, recent synchronization rows, and actionable
failures. A Chromium smoke test has exercised the rendered route and its API on
the development host. The PHP suite currently has 41 passing tests, including
authorization, cross-company isolation, metadata redaction, and prevention of
cross-company submission before an API call.

The clean InvoiceShelf 2.1.1 / 2.4.2 matrix, UI rebuild, secret scan, and exact
ZIP inspection pass in CI. Version `0.2.0` is the first preview artifact that
includes the native operations screen.

## Production pilot

Stage 1 of the authorized production pilot was completed on 2026-08-05. The
exact `v0.2.2` release artifact is installed. The module is enabled in
InvoiceShelf, its additive migrations are applied, and the configured client
reaches a verified production SUPER PDP company. The owner-only dashboard
returns the configured InvoiceShelf company with no credential or metadata
fields. There are no sync rows or failures.

The base processing gate is enabled, but scheduled processing, automatic
submission, incoming Expense import, and production automation permission all
remain false. No SUPER PDP schedule is registered. No production invoice data
has been sent to the provider, polled, imported, or submitted. Production
credentials were added directly to the server environment and are not committed
or exposed to the browser.

The owner completed the visual review of **Settings → SUPER PDP** in the normal
InvoiceShelf session on 2026-08-05. The screen reported a verified production
connection, matched company scope, disabled automation gates, and no exchange
activity. Version `v0.2.1` was then deployed to replace the misleading module
status wording with explicit processing state and an explanatory paused-state
message. Version `v0.2.2` added normal InvoiceShelf invoice-level VAT support;
a no-write, no-API preflight of the current production invoice now passes with
no mapping issues. Provider-side preparation or polling remains the next
explicit owner decision; submission and Expense import must remain disabled.

Deployment should proceed in stages:

1. completed: install and migrate with every automation and mutation flag
   disabled;
2. completed: verify the selected InvoiceShelf company and remote SUPER PDP
   company using the read-only interface, including the owner's visual review;
3. enable polling and preparation while submission and Expense import remain
   disabled;
4. review prepared artifacts and observed failures;
5. enable production submission only with explicit owner approval.
