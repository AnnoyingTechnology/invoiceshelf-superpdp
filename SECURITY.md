# Security policy

## Supported versions

Until a stable release exists, security fixes are applied to the latest `0.x`
preview only.

## Reporting a vulnerability

Use GitHub's private vulnerability reporting at
<https://github.com/AnnoyingTechnology/invoiceshelf-superpdp/security/advisories/new>.
Do not open a public issue for a vulnerability before a coordinated fix is
available.

Never include live SUPER PDP credentials, bearer tokens, customer invoices, or
other accounting data in a report. Replace sensitive fields with synthetic
values and describe how maintainers can reproduce the issue safely.

Operational credential exposure should also be handled immediately at the
source: revoke or rotate the affected SUPER PDP client secret/token and review
the host logs and synchronization state.
