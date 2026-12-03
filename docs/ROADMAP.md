# Product Roadmap

> This is a planning baseline, not a delivery promise. The initial estimate assumes approximately 10–15 focused development hours per week and will change as compatibility issues and user feedback emerge.

## Release sequence

### Milestone 0 — Repository and engineering foundation

**Outcome:** A reproducible development environment and automated quality checks.

- [x] Confirm Composer vendor, PHP namespace and package names.
- [x] Replace all scaffold placeholders.
- [x] Validate package manifests and local path repositories.
- [x] Add Pest and Orchestra Testbench.
- [ ] Add formatting and static analysis commands.
- [x] Configure GitHub Actions for supported PHP/Laravel combinations.
- [x] Add package-level test directories and a minimal test application.

**Exit criteria:** A clean checkout can install dependencies and run the test suite in CI.

### Milestone 1 — Stable Core contracts

**Outcome:** A reliable, testable engine for registering and executing checks.

- [x] Finalize HealthCheck contract and result schema.
- [x] Define duplicate check ID behaviour.
- [x] Test all status values and result serialization.
- [x] Test registry registration, lookup and enumeration.
- [x] Test runner isolation when a check throws.
- [x] Define and implement bounded execution strategy.
- [x] Support application-defined checks through configuration or registration API.

**Exit criteria:** Core can execute a set of test checks and return predictable normalized results without a Filament dependency.

### Milestone 2 — Native checks and history

**Outcome:** Operators can see recent application health.

- [ ] Database connectivity check.
- [ ] Cache read/write check using a safe temporary key and cleanup.
- [ ] Storage availability check using a temporary file and cleanup.
- [ ] Queue/failed-job signals with driver-aware behaviour.
- [ ] Scheduler heartbeat and stale-heartbeat detection.
- [ ] Persist check runs.
- [ ] Add retention pruning command.

**Exit criteria:** Checks run on a schedule, results are persisted, and old history is pruned safely.

### Milestone 3 — Incident engine

**Outcome:** Repeated symptoms become manageable incidents.

- [ ] Define incident and incident-event schema.
- [ ] Define severity and lifecycle transitions.
- [ ] Implement stable fingerprints and deduplication.
- [ ] Record first seen, last seen, occurrence count and state changes.
- [ ] Implement acknowledge, resolve and reopen operations.
- [ ] Add notification throttling and recovery notifications.

**Exit criteria:** Automated tests prove deduplication and every allowed lifecycle transition.

### Milestone 4 — Filament operator experience

**Outcome:** Authorized users can understand and manage operational state.

- [ ] Overview page with current status and recent incidents.
- [ ] Checks list and detail/history view.
- [ ] Incidents list, filters and detail/timeline view.
- [ ] Role/permission hooks for viewing and state changes.
- [ ] Panel configuration and navigation options.
- [ ] Filament 4 and 5 compatibility tests.

**Exit criteria:** A demo app can install the plugin and complete the core operator workflow.

### Milestone 5 — Beta hardening and release

**Outcome:** A documented, safe and supportable local MVP.

- [ ] Security and privacy review.
- [ ] Performance tests for large incident histories.
- [ ] Verify retention and failure behaviour.
- [ ] Installation, configuration and upgrade documentation.
- [ ] Demo application and screenshots.
- [ ] Recruit 5–10 beta installations/users.
- [ ] Resolve high-impact feedback and publish a beta release.

**Exit criteria:** Installation and upgrade paths are reproducible; CI is green; known limitations are documented.

## Post-MVP candidates

Prioritize using beta feedback:

- Spatie Laravel Health adapter.
- Horizon, Pulse and Telescope adapters/deep links.
- External endpoint checks with strict SSRF protection.
- More operational trend views.
- Versioned central reporting transport and multi-application dashboard.
- Carefully constrained remediation actions with audit logs and explicit confirmation.

## Suggested 12-week planning baseline

| Weeks | Focus | Deliverable |
|---|---|---|
| 1–2 | Repository foundation | Dependencies, test harness, CI |
| 3–4 | Core engine | Stable contracts, registry, runner |
| 5–6 | Native checks | Database/cache/storage and persisted history |
| 7–8 | Incident engine | Deduplication and lifecycle |
| 9–10 | Filament UI | Overview, checks and incidents |
| 11–12 | Hardening | Security review, docs and beta preparation |

This schedule is deliberately a baseline. Do not sacrifice test coverage or security to meet a calendar estimate.
