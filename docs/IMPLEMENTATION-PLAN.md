# Filament Ops — Initial Implementation Plan

## Phase 0: Repository setup

- [x] Confirm GitHub organization and Composer vendor name.
- [x] Replace `your-vendor` and `YourVendor` placeholders.
- [ ] Confirm package names are available on Packagist.
- [x] Add MIT copyright holder.
- [x] Add contribution guide and security policy.
- [x] Add Laravel Workbench or Orchestra Testbench test harness.
- [ ] Add Pest/PHPUnit, Pint, PHPStan/Larastan.
- [x] Add CI matrix for Filament 4 and Filament 5.

## Phase 1: Core contracts

- [x] Finalize `HealthCheck` contract.
- [x] Finalize `CheckResult` and `HealthStatus`.
- [x] Implement registry duplicate-ID policy.
- [x] Implement check runner with per-check exception isolation.
- [x] Add check execution timeout strategy.
- [x] Add tests for healthy, warning, failed, unknown, and thrown exceptions.
- [x] Add custom check registration from application configuration.

## Phase 2: Native checks

- [x] Database connectivity check.
- [x] Cache read/write check.
- [x] Storage availability and write check.
- [x] Queue backlog check with driver-aware capabilities.
- [x] Failed-job event collector.
- [x] Scheduler heartbeat command and stale-heartbeat check.
- [x] Exception event collector with redaction.
- [x] Persist check runs and implement retention pruning.

## Phase 3: Incident engine

- [x] Define incident model and lifecycle.
- [x] Create stable incident fingerprinting.
- [x] Deduplicate repeated failures.
- [x] Record incident events and status transitions.
- [x] Add acknowledgement and resolution actions.
- [x] Add notification throttling and recovery notifications.

## Phase 4: Filament adapter

- [ ] Add panel plugin registration.
- [ ] Build overview page and widgets.
- [ ] Build checks table and detail view.
- [ ] Build incidents table and detail view.
- [ ] Add permissions and policy hooks.
- [ ] Test Filament 4 and 5 separately.

## Phase 5: Optional integrations

- [ ] Spatie Laravel Health adapter.
- [ ] Laravel Horizon adapter.
- [ ] Laravel Pulse adapter.
- [ ] Telescope diagnostic links.
- [ ] Verify each adapter is optional and version-guarded.

## Phase 6: Beta and release

- [ ] Build demo Laravel application.
- [ ] Write installation and configuration docs.
- [ ] Add upgrade and compatibility guide.
- [ ] Recruit 5–10 beta testers.
- [ ] Resolve security and performance findings.
- [ ] Publish packages to Packagist.
- [ ] Submit the Filament plugin directory listing.

## Architecture guardrails

1. Core must not depend on Filament.
2. Health checks must not run on ordinary web requests by default.
3. Monitoring failures must not crash the monitored application.
4. Store normalized, redacted metadata—not arbitrary secrets or full request payloads.
5. Central reporting remains disabled until a later release.
6. Optional integrations must never be hard dependencies of Core.
