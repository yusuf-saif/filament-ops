# Upgrading Filament Ops

## Versioning & Breaking-Change Policy

Filament Ops follows Semantic Versioning (`MAJOR.MINOR.PATCH`).
- `0.1.x` is the initial beta series. Minor releases may introduce additive schema columns or configuration keys with sensible defaults.
- Breaking changes to `HealthCheck`, `CheckResult`, or `ops_*` database schemas will be documented here with migration instructions.

## Upgrading to `0.1.0-beta.1`

Initial beta release. Run:

```bash
composer require yusuf-saif/laravel-ops-core:^0.1 yusuf-saif/filament-ops:^0.1
php artisan migrate
```
