# Filament Ops — Product Direction

> **Document status:** Living product brief  
> **Product name:** Filament Ops (working name; validate naming, package and trademark availability before public launch)  
> **Repository:** `yusuf-saif/filament-ops`  
> **License:** MIT  
> **Last updated:** 2026-12-02

## 1. Product vision

Filament Ops aims to be the operational command centre for Laravel applications. It helps a team understand whether an application is healthy, notice meaningful failures, investigate what changed, and coordinate a safe response from the tools they already use.

**Positioning:** More than a health-check dashboard. Filament Ops connects application signals to incidents, context, ownership and resolution.

**Working tagline:** Monitor. Detect. Investigate. Resolve.

## 2. The problem

Laravel teams commonly rely on several separate tools for health checks, queues, scheduled tasks, exceptions, logs and performance. These tools are useful, but an operator may still need to move between dashboards and interpret disconnected signals to answer basic questions:

- Is the application healthy right now?
- What failed, when did it begin, and is it still failing?
- Is this a new incident or a repeated symptom?
- Has someone acknowledged it?
- Did the system recover, and what evidence supports that conclusion?

Filament Ops should make these answers accessible inside the Laravel application's Filament admin panel, while remaining useful to teams that do not use Filament through its independent Core package.

## 3. Who it is for

Primary users:

- Laravel developers maintaining production applications.
- Agencies and consultants responsible for several client applications.
- Small product teams without a dedicated Site Reliability Engineering function.
- Operations and support staff who need understandable system status without reading raw logs.

The product should serve both technical operators and less technical administrators. Technical users need detail and traceability; administrators need plain-language explanations and clear next steps.

## 4. Product principles

1. **Actionable over noisy.** Prefer meaningful incidents and trends over a wall of raw metrics.
2. **Explain the signal.** Every status should explain what was checked, what happened, and what the operator can do next.
3. **Safe by default.** Monitoring must not destabilize the application or expose secrets.
4. **Laravel-native.** Use Laravel contracts, events, scheduling, queues, notifications and conventions where practical.
5. **Integrate before rebuilding.** Reuse mature tools such as Spatie Laravel Health, Horizon, Pulse and Telescope through optional adapters where appropriate.
6. **Core is framework-level.** Monitoring and incident logic must not require Filament.
7. **Filament is an adapter.** The UI belongs in its own package and must follow supported Filament APIs.
8. **Central-ready, not central-first.** Keep future multi-application reporting possible without building a hosted platform into the MVP.
9. **Opt-in visibility.** Data collection, notifications and any future external reporting must be explicit and configurable.

## 5. Scope and release strategy

### MVP — local application operations

The first usable release should provide:

- A pluggable health-check contract, registry and runner.
- Native checks for database, cache and storage.
- Queue and scheduler health signals where the configured driver permits reliable checks.
- Exception and failed-job signal collection with redaction.
- Persisted check history with configurable retention.
- Incident creation, deduplication, acknowledgement, resolution and reopening.
- A Filament overview, checks view and incident views.
- Authorization hooks and notification integration.
- Clear installation, configuration, testing and upgrade documentation.

### Later releases

After the local MVP is stable and used by real applications:

- Optional adapters for Spatie Laravel Health, Horizon, Pulse and Telescope.
- Webhook and external dependency checks with strict timeout and SSRF protections.
- More operational trends and resource metrics, where they can be collected reliably.
- A central multi-application reporting service using a versioned, redacted reporting contract.
- Carefully scoped assisted remediation, only after authorization, audit logging and safeguards exist.

### Explicitly out of MVP scope

- A hosted central dashboard or SaaS subscription platform.
- AI diagnosis or autonomous remediation.
- General-purpose log aggregation or full application performance monitoring.
- Arbitrary shell execution, database mutation or unrestricted network probing.
- Reimplementing all capabilities already provided by Laravel's ecosystem.

## 6. Differentiation

Filament Ops should differentiate through the workflow that connects signals to action:

1. **Unified operational view:** present supported health signals together.
2. **Incident lifecycle:** turn repeated failures into a single trackable incident rather than duplicate alerts.
3. **Human-readable guidance:** explain impact and safe investigation steps.
4. **Operational history:** show when a check changed state and how the incident progressed.
5. **Role-aware interface:** give administrators useful summaries without exposing sensitive diagnostic detail.
6. **Multi-app path:** eventually let teams see the status of multiple installations without coupling the local package to a hosted service.

Do not claim that Filament Ops replaces Horizon, Pulse, Telescope or Spatie Health. The intended approach is to complement and connect them.

## 7. Success measures

Use measurable outcomes rather than feature count:

- A new installation can be configured and see its first health result in under 15 minutes, following the documented quick start.
- A failing check creates one incident and repeated failures update that incident rather than creating alert storms.
- A recovered check updates the incident state according to documented rules.
- A user without the required permission cannot view sensitive details or change incident state.
- Monitoring can be disabled and its scheduled work stopped without affecting the host application.
- The supported Laravel, PHP and Filament matrix passes in continuous integration.
- Beta users can explain the status and next action without needing to inspect raw application logs for every event.

## 8. Product decisions that must remain visible

- MIT open-source license.
- Monorepo with separate Core and Filament packages.
- Native Laravel checks first; Spatie integration is optional.
- Initial UI compatibility target: Filament 4 and 5.
- Central monitoring is considered in the architecture but built after the local MVP.
- PHP/Laravel compatibility is a release decision validated by CI, not an assumption based on package constraints.

See [Architecture](docs/ARCHITECTURE.md), [Technical Decisions](docs/DECISIONS.md), [Roadmap](docs/ROADMAP.md) and [Development Guide](docs/DEVELOPMENT.md).

## 9. Decision rule for new features

Before accepting a feature into the MVP, ask:

1. Does it help an operator detect, understand, investigate or resolve an operational issue?
2. Can it be implemented safely with bounded resource use?
3. Does it belong in Core, the Filament adapter or an optional integration?
4. Can an existing Laravel tool provide the capability more reliably?
5. Can we test it across the supported framework versions?

If the answer is unclear, document the proposal and defer it rather than expanding the MVP.
