# Contributing

Contributions are welcome when they preserve the module-only, update-safe
architecture and its fail-safe defaults.

## Development

Install the repository as `Modules/SuperPdp` in a disposable supported
InvoiceShelf checkout, then run:

```bash
php Modules/SuperPdp/Tests/run.php
vendor/bin/pint --test Modules/SuperPdp
composer validate Modules/SuperPdp/composer.json --no-check-publish
```

Pull requests should include regression coverage for behavior changes and state
which InvoiceShelf versions were exercised. Do not enable production automation
or call a production SUPER PDP company from tests.

## Sensitive data

Never commit or attach credentials, access tokens, populated `.env` files,
customer invoices, generated accounting artifacts, or production API responses.
Use synthetic fixtures that contain no personal or customer information.

## Design threshold

Extra complexity should address a plausible, consequential failure or a real
security/compliance boundary. Prefer simple observability, bounded retry, and
explicit recovery for low-consequence failures. Duplicate external submissions,
credential disclosure, accounting mutation, and irreversible data loss warrant
stronger controls and deterministic tests.
