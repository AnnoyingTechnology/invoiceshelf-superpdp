# Changelog

All notable changes follow [Keep a Changelog](https://keepachangelog.com/) and
the project uses [Semantic Versioning](https://semver.org/).

## [Unreleased]

## [0.3.5] - 2026-08-06

### Fixed

- build outgoing Factur-X from the exact persisted or normally rendered
  InvoiceShelf PDF plus EN16931 data instead of allowing SUPER PDP to replace
  the issuer's visual design;
- retain and hash the InvoiceShelf source PDF as a separately reviewable
  authenticated artifact;
- reject JSON-only Factur-X conversion before any provider request.

### Verified

- a synthetic branded PDF passed SUPER PDP sandbox conversion and validation
  with identical rendered pixels and extracted text, plus an embedded
  `factur-x.xml` attachment; no invoice was submitted.

## [0.3.4] - 2026-08-06

### Added

- resolve buyer routing against SUPER PDP's live French directory during manual
  checks and again before preparation;
- automatically select a sole active recipient, prefer an active bare-SIREN
  address, and expose an InvoiceShelf selector for ambiguous active suffixes.

### Fixed

- stop assuming that every buyer receives invoices at bare `0225:SIREN`;
- distinguish missing and inactive recipient registrations before an invoice is
  marked ready;
- surface provider recipient pre-check errors and narrowly work around SUPER
  PDP's lowercase-suffix pre-check bug only after an exact active directory
  recheck, retaining that bypass in submission evidence.

## [0.3.3] - 2026-08-06

### Added

- add a manual goods/services/mixed billing-framework selector and use the same
  value for local preflight and provider preparation;
- expose actionable SUPER PDP HTTP 400 validation rules in the authenticated
  operator interface.

### Fixed

- include the VAT-total currency, French billing mode, delivery-date fallback,
  and configured PMT/PMD/AAB notes required by SUPER PDP conversion;
- make the local EN16931 check fail when the provider-required billing mode or
  legal notes are missing, instead of incorrectly reporting the invoice ready;
- omit the optional payment-instructions group while SUPER PDP's documented
  payment-account JSON structure converts to an invalid empty BT-84.

## [0.3.2] - 2026-08-05

### Fixed

- disable InvoiceShelf User's automatic currency eager-load when returning the
  minimal Expense-owner list, eliminating the remaining PHP 8.5 deprecation
  warning for owners without a personal currency ID.

## [0.3.1] - 2026-08-05

### Fixed

- avoid eager-loading nullable legacy invoice relationships in the manual
  workspace and incoming evidence paths, preventing PHP 8.5/Laravel deprecation
  warnings without hiding malformed invoices from the local check workflow.

## [0.3.0] - 2026-08-05

### Added

- add the native manual outgoing workflow: local check, provider preparation
  and validation, integrity-checked artifact review, typed submission
  confirmation, and lifecycle evidence refresh;
- add latest-first incoming discovery, selected receive/staging, authenticated
  document downloads, and controlled Expense import with a chosen category and
  owner;
- add owner/company authorization, no-write discovery, idempotency, artifact
  containment, and native-manual-workspace integration coverage.

### Changed

- make manual operations independent of the scheduler and automatic submission
  or import flags;
- rewrite the operating HOWTO around the native manual interface, with the CLI
  retained only as a fallback;
- make repeated successful submission a safe no-op and allow explicit import
  ownership without requiring automatic-import environment IDs.

### Security

- keep provider credentials, raw metadata, and server paths out of browser
  responses;
- require the selected InvoiceShelf company owner for every operation, exact
  invoice-number confirmation for submission, and hash/storage-root checks for
  every artifact download.

## [0.2.2] - 2026-08-05

### Added

- add an operator HOWTO covering deliberate emission, incoming staging,
  Expense import, submission evidence, lifecycle polling, and the production
  preview's current blockers.

### Fixed

- map InvoiceShelf's normal single-rate invoice-level VAT onto EN16931 invoice
  lines and VAT breakdowns without treating missing item-level taxes as zero
  VAT;
- reject ambiguous multiple invoice-level VAT rates instead of inventing a line
  allocation.

## [0.2.1] - 2026-08-05

### Fixed

- distinguish the installed module from its server-side processing gate in the
  native interface;
- explain that an empty activity table is expected while invoice processing is
  paused.

## [0.2.0] - 2026-08-05

### Added

- add a native owner-only SUPER PDP screen under InvoiceShelf Settings;
- show redacted connection state, automation gates, queue health, company-scoped
  synchronization totals, recent activity, and failures;
- add browser asset building and a Chromium smoke test;
- add selected-company persistence and backfill for synchronization rows.

### Changed

- use SUPER PDP's now-functional native invoice `direction` filter;
- require `SUPERPDP_INVOICESHELF_COMPANY_ID` before incoming persistence,
  automated preparation, or outgoing submission;
- scope status/dashboard output to the selected InvoiceShelf company and limit
  the web interface to the selected company's owner.

### Security

- prevent cross-company submission before any SUPER PDP API request;
- exclude stored provider/invoice metadata and OAuth credential values from the
  browser dashboard payload.

## [0.1.1] - 2026-08-05

### Changed

- register the fixed five-minute cadence directly with Laravel's scheduler;
- remove the unnecessary schedule expression environment setting and host cron
  tutorial from module configuration and documentation.

### Fixed

- generate portable SHA-256 sidecars containing the archive filename instead
  of the builder's absolute path.

## [0.1.0] - 2026-08-05

### Added

- strict InvoiceShelf invoice to EN16931 mapping with French SIREN/SIRET checks;
- durable CII, UBL, and Factur-X preparation and remote validation;
- guarded, idempotent queued submission and lifecycle event synchronization;
- paginated incoming discovery, durable artifact staging, and clean-PDF checks;
- explicit opt-in InvoiceShelf Expense import with ownership validation;
- scheduler orchestration, bounded retries, unique jobs, status reporting, and
  production safety gates;
- 33 integration tests across InvoiceShelf 2.1.1 and 2.4.2;
- credential-safe release packaging and operator/publication documentation.

### Verified

- SUPER PDP sandbox authentication, read-only incoming polling, synthetic
  Factur-X generation, and validation with submission disabled.

[Unreleased]: https://github.com/AnnoyingTechnology/invoiceshelf-superpdp/compare/v0.3.5...HEAD
[0.3.5]: https://github.com/AnnoyingTechnology/invoiceshelf-superpdp/compare/v0.3.4...v0.3.5
[0.3.4]: https://github.com/AnnoyingTechnology/invoiceshelf-superpdp/compare/v0.3.3...v0.3.4
[0.3.3]: https://github.com/AnnoyingTechnology/invoiceshelf-superpdp/compare/v0.3.2...v0.3.3
[0.3.2]: https://github.com/AnnoyingTechnology/invoiceshelf-superpdp/compare/v0.3.1...v0.3.2
[0.3.1]: https://github.com/AnnoyingTechnology/invoiceshelf-superpdp/compare/v0.3.0...v0.3.1
[0.3.0]: https://github.com/AnnoyingTechnology/invoiceshelf-superpdp/compare/v0.2.2...v0.3.0
[0.2.2]: https://github.com/AnnoyingTechnology/invoiceshelf-superpdp/compare/v0.2.1...v0.2.2
[0.2.1]: https://github.com/AnnoyingTechnology/invoiceshelf-superpdp/compare/v0.2.0...v0.2.1
[0.2.0]: https://github.com/AnnoyingTechnology/invoiceshelf-superpdp/compare/v0.1.1...v0.2.0
[0.1.1]: https://github.com/AnnoyingTechnology/invoiceshelf-superpdp/compare/v0.1.0...v0.1.1
[0.1.0]: https://github.com/AnnoyingTechnology/invoiceshelf-superpdp/releases/tag/v0.1.0
