# Development Guide

This guide describes the intended local workflow. Commands may need small adjustments once the final Composer vendor and test harness are configured.

## 1. Prerequisites

- PHP 8.2 or newer.
- Composer 2.
- Git.
- A supported Laravel application/test environment.
- A database supported by the Laravel version under test (SQLite is useful for fast automated tests).

Check your environment:

```bash
php -v
composer --version
git status
```

## 2. Confirm package identity before installing

The starter intentionally contains `your-vendor` and `YourVendor` placeholders. Do not publish or attempt a public installation until these are replaced consistently.

Search for remaining placeholders:

```bash
grep -RInE 'your-vendor|YourVendor|your_vendor' \
  composer.json packages README.md docs .github 2>/dev/null
```

Choose a Composer vendor and PHP namespace with care. Composer vendor names are lowercase; PHP namespaces use valid PascalCase segments. Update every Composer package name, path-repository version map, dependency reference, PSR-4 mapping, service provider class and documentation example together.

## 3. Install local path packages

The root Composer project uses path repositories so the two packages can be developed together. After replacing placeholders and confirming the manifests:

```bash
composer validate --strict
composer update
```

Use `composer update` for the initial local dependency resolution. Commit `composer.lock` for reproducible development if the root project is intended to be used as the shared development environment. Do not commit `vendor/`.

## 4. Suggested development tools

Select and pin compatible versions when adding the test harness:

- Pest for readable tests.
- Orchestra Testbench for Laravel package testing.
- Laravel Pint for formatting.
- PHPStan or Larastan for static analysis once the package structure is stable.

Avoid adding all tools before confirming their compatibility with the selected Laravel/PHP matrix.

## 5. Package development rules

- Put framework-level monitoring behaviour in `packages/core`.
- Put Filament pages, widgets, tables and panel configuration in `packages/filament`.
- Keep third-party integrations optional.
- Prefer constructor injection and small services over global helpers in domain logic.
- Keep check IDs stable and unique.
- Return structured `CheckResult` values; do not leak raw exceptions to the UI.
- Add tests with each behaviour, not at the end of a milestone.
- Keep public APIs small until there is a real use case for expansion.

## 6. Typical workflow

```bash
git pull --rebase origin main
# make one focused change
composer validate --strict
composer test
composer format
git status
git add .
git commit -m "Add database health check"
git push -u origin <your-branch>
```

Use a feature branch and pull request for non-trivial changes. Do not use `git add .` blindly if local logs, environment files or generated files may be present; inspect `git status` first.

## 7. Before opening a pull request

- [ ] The change has a focused scope.
- [ ] Tests cover normal, failure and edge cases.
- [ ] Formatting and static analysis pass where configured.
- [ ] No secrets, production data or unredacted logs are included.
- [ ] Public API or configuration changes are documented.
- [ ] Compatibility impact is stated.
- [ ] The relevant roadmap/documentation is updated.

## 8. Current repository status

The repository begins as a scaffold. It contains basic contracts, DTOs, a registry and a runner, but does not yet contain the complete test harness, native check suite, migrations, incident processor or finished Filament dashboard. Treat roadmap items as planned until the code and tests prove otherwise.
