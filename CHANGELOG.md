# Changelog

All notable changes follow [Keep a Changelog](https://keepachangelog.com/) and
the project uses [Semantic Versioning](https://semver.org/).

## [Unreleased]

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

[Unreleased]: https://github.com/AnnoyingTechnology/invoiceshelf-superpdp/compare/v0.1.1...HEAD
[0.1.1]: https://github.com/AnnoyingTechnology/invoiceshelf-superpdp/compare/v0.1.0...v0.1.1
[0.1.0]: https://github.com/AnnoyingTechnology/invoiceshelf-superpdp/releases/tag/v0.1.0
