# Testing Strategy

## 1. Testing goals

Tests should prove that monitoring is predictable, isolated, secure and compatible with supported Laravel and Filament versions. Prefer testing behaviour through public contracts rather than private implementation details.

## 2. Test layers

### Unit tests — Core

Cover:

- `HealthStatus` values and comparisons.
- `CheckResult` construction, defaults and serialization.
- Registry registration, lookup, ordering and duplicate IDs.
- Runner result collection and per-check exception isolation.
- Fingerprint generation and incident deduplication when implemented.
- Incident transition rules and audit-event creation.
- Redaction and metadata allowlisting.

### Laravel integration tests — Core

Use Orchestra Testbench or a small Laravel Workbench app to cover:

- Service provider registration and config publishing.
- Container bindings and check registration.
- Database/cache/storage checks against test services.
- Migrations and model relationships.
- Scheduled command execution and retention pruning.
- Laravel event listener registration.

### Filament tests

Cover:

- Plugin registration on a panel.
- Page and widget discovery/registration.
- Authorized users can view permitted resources.
- Unauthorized users cannot view details or invoke actions.
- Acknowledge/resolve actions call Core services and create audit events.
- Filament 4 and 5 separately in CI.

### End-to-end/manual verification

Maintain a small demo Laravel application to verify:

- Fresh installation.
- Panel registration.
- First scheduled check run.
- Incident creation, acknowledgement, resolution and reopening.
- Notifications and retention.
- Disabled monitoring behaviour.

## 3. Required edge cases

- A check throws an exception.
- A check returns malformed or incomplete metadata.
- Two checks register the same ID.
- A check takes longer than its allowed execution window.
- The persistence database is unavailable.
- A notification channel fails.
- A repeated failure arrives during an active incident.
- A check recovers after an incident is acknowledged.
- An old incident is pruned or retained according to policy.
- An unauthorized user attempts a manual run or incident action.
- Sensitive values appear in exception context or metadata.

## 4. Test data and privacy

- Use synthetic data only.
- Never commit production logs, customer records, access tokens, cookies or credentials.
- Assert that redaction removes known sensitive keys and values.
- Keep fixtures small and deterministic.

## 5. CI expectations

The CI workflow should eventually test the declared support matrix, not just the developer's local environment. At minimum, run:

```bash
composer validate --strict
composer test
composer format -- --test
```

Add static analysis once configured. Pin actions to maintained versions and review workflow permissions. The exact matrix must be documented in the release compatibility guide.

## 6. Definition of done

A feature is not complete until:

- Its behaviour is covered by appropriate tests.
- Failure and authorization paths are tested.
- Sensitive data handling is reviewed.
- Public API/configuration changes are documented.
- CI passes on the supported matrix.
