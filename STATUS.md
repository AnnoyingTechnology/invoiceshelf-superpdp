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
the development host. The PHP suite currently has 39 passing tests, including
authorization, cross-company isolation, metadata redaction, and prevention of
cross-company submission before an API call.

The clean InvoiceShelf 2.1.1 / 2.4.2 matrix, UI rebuild, secret scan, and exact
ZIP inspection pass in CI. Version `0.2.0` is the first preview artifact that
includes the native operations screen.

## Production gate

Do not deploy the module against a production SUPER PDP company until the exact
release artifact passes CI and a staged installation review. Production
credentials must be added directly to the server environment by the instance
owner and must never be committed or entered into the browser interface.

Deployment should proceed in stages:

1. install and migrate with every automation and mutation flag disabled;
2. verify the selected InvoiceShelf company and remote SUPER PDP company using
   the read-only interface;
3. enable polling and preparation while submission and Expense import remain
   disabled;
4. review prepared artifacts and observed failures;
5. enable production submission only with explicit owner approval.
