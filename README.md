# Filament Ops

An extensible Laravel application monitoring and incident-management toolkit with a native Filament interface.

> Working project name. Confirm GitHub organization, Composer vendor name, package availability, and trademark status before public release.

## Architecture

This repository is a monorepo containing two independently publishable Composer packages:

- `packages/core` — Laravel monitoring engine, contracts, check registry, execution results, and future integrations.
- `packages/filament` — Filament panel plugin and UI adapter.

The Core package must work without Filament. Central monitoring is intentionally deferred until after the standalone MVP, but the architecture keeps transport and reporting concerns outside the monitoring engine.

## Requirements

- PHP 8.2+
- Laravel 11.28+
- Filament 4 or 5 for the UI package
- Composer 2

The exact Laravel/PHP support matrix must be verified in CI before each release.

## Local development

1. Replace `your-vendor` in both package manifests and the root `composer.json` with your Packagist vendor name.
2. Run `composer install`.
3. Add package tests and a Laravel Workbench/Testbench application.
4. Run `composer validate --strict`.
5. Run `composer test` once the test suite is added.

## Package installation (after publication)

```bash
composer require your-vendor/laravel-ops-core
composer require your-vendor/filament-ops
```

Register the plugin on the desired Filament panel:

```php
use YourVendor\FilamentOps\FilamentOpsPlugin;

public function panel(\\Filament\Panel $panel): \\Filament\Panel
{
    return $panel->plugin(FilamentOpsPlugin::make());
}
```

Publish configuration:

```bash
php artisan vendor:publish --tag=filament-ops-config
```

## Current implementation status

This is the initial repository skeleton, not a production-ready monitoring system. The first implementation tasks are listed in `docs/IMPLEMENTATION-PLAN.md`.

## License

MIT. See [LICENSE](LICENSE).

## Project handbook

- [Product direction](DIRECTION.md)
- [Documentation index](docs/INDEX.md)
- [Architecture](docs/ARCHITECTURE.md)
- [Technical decisions](docs/DECISIONS.md)
- [Development guide](docs/DEVELOPMENT.md)
- [Roadmap](docs/ROADMAP.md)
- [Testing strategy](docs/TESTING.md)
- [Security model](docs/SECURITY-MODEL.md)
