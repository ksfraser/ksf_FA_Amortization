# ksf_FA_Amortization

FrontAccounting module for the amortization loan register — FA adapter over
`ksfraser/ksf-amortization` standalone business logic.

Published as `ksfraser/ksf-fa-amortization`.

## Structure

| Path | Purpose |
|------|---------|
| `hooks.php` | FA hooks: security areas, schema install, capability discovery |
| `index.php` | Single front controller (protected by `.htaccess`) |
| `.htaccess` | Rewrite all requests to `index.php` |
| `pages/loans.php` | Loan register summary table (paged) |
| `pages/loan_entry.php` | New-loan entry form + amortization schedule view |
| `sql/*.sql` | Per-table schema (`0_` hardcoded prefix) |
| `src/Ksfraser/FrontAccounting/Amortization/` | FA adapter: App shell, front controller, repository, service |
| `tests/Unit/` | PHPUnit suite |
| `ProjectDcs/` | BABOK/PMBOK work products |
| `_init/config` | gzip-compressed FA control file |

## Requirements

- FrontAccounting 2.4.x
- PHP 7.3+ (container: 7.4.33)
- `ksfraser/ksf-amortization` ^1.0
- `ksfraser/ksf-fa-common` ^1.0
- `ksfraser/html` ^1.0
- `ksfraser/exceptions` ^1.3

## Install

```bash
composer install --no-dev
```

Activate the module via FA's Extensions page. Schema is installed in
`activate_extension()` through `update_databases()` → `db_import()`.

## Test

```bash
composer test
# or: vendor/bin/phpunit --configuration phpunit.xml
```

## Security

`SS_ksf_FA_Amortization = 202 << 8`
- `SA_AMORTIZATION_VIEW` (bit 1) — view loans
- `SA_AMORTIZATION_MANAGE` (bit 2) — create loans

## Conventions

- PHP 7.3 compatible.
- `declare(strict_types=1);` in every file.
- Table names hardcoded with `0_` prefix (FA resolves to `TB_PREF`).
- One `.sql` file per table; `db_import()` with filename (not string).
- `uninstall.sql` files present (drops commented out by default).
- `page_security` set on all page scripts; `add_access_extensions()` called.

## Versioning

SemVer `MAJOR.MINOR.PATCH`. Tag releases:
```
git tag -a v1.0.0 -m "Initial release"
git push origin v1.0.0
```
