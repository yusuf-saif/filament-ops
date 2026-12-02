# Architecture

> Status: target architecture for the local MVP. Some components described here are planned and are not yet implemented.

## 1. Architecture goals

- Keep monitoring logic independent from Filament.
- Use Laravel conventions and avoid unnecessary framework abstractions.
- Run checks in scheduled or queued work, not on ordinary admin page requests.
- Normalize signals into a consistent internal model.
- Turn repeated failures into deduplicated incidents.
- Keep persistence, notifications and future reporting replaceable.
- Make monitoring failure non-fatal to the host application.

## 2. Monorepo and package boundaries

```text
filament-ops/
├── packages/
│   ├── core/       # Laravel monitoring engine
│   └── filament/   # Filament panel plugin and UI
├── docs/
└── .github/
```

### Core package — `laravel-ops-core`

Core owns:

- Health-check contracts, results, statuses and registry.
- Check execution, isolation, timeout policy and scheduling command integration.
- Native Laravel checks and event collectors.
- Normalized operational signals.
- Check-run history and incident lifecycle.
- Notification dispatch contracts/integration points.
- Optional integration adapters.
- A future versioned reporting/transport boundary.

Core must not import Filament classes, render Filament components or require a Filament panel to operate.

### Filament package — `filament-ops`

The Filament package owns:

- Filament plugin registration.
- Dashboard pages, widgets, tables, filters and detail views.
- Panel navigation and configurable placement.
- UI-level authorization integration.
- Filament-version-specific adapters if Filament 4 and 5 require different implementations.

It should call Core application services/contracts. It must not duplicate health-check execution or incident business rules.

### Optional integration adapters

Adapters connect third-party Laravel tools to Core's normalized signals or check contracts. They must be optional dependencies and independently configurable. An application should not need Horizon, Pulse, Telescope or Spatie Health to use the native MVP.

## 3. Conceptual flow

```text
Laravel application
      │
      ├── Scheduled checks ──> Check Registry ──> Check Runner
      │                                      │
      ├── Laravel events ──> Signal Collectors │
      │                                      ▼
      │                              Normalized results/signals
      │                                      │
      │                                      ▼
      │                              Persistence layer
      │                                      │
      │                                      ▼
      │                              Incident processor
      │                                │           │
      │                                ▼           ▼
      │                           Notifications  History
      │
      └───────────────────────────────────────────────
                              │
                       Core application services
                              │
                     Filament UI adapter
                              │
                     Admin/operator workflow
```

The diagram is conceptual. The exact service and table names should be finalized alongside migrations and tests.

## 4. Check execution lifecycle

1. The scheduler or an authorized manual command requests a run.
2. The runner obtains enabled checks from the registry.
3. Each check executes with an individual time/resource boundary where practical.
4. A check returns a normalized result: status, summary, safe metadata and measurement time.
5. Exceptions are caught per check so one broken check does not stop all other checks.
6. Results are persisted and compared with previous state.
7. State transitions are passed to the incident processor.
8. Notifications are dispatched according to configured channels, throttling and permissions.

Do not run every check as a side effect of rendering a dashboard. The dashboard reads persisted state and history. A user-triggered run, if supported, must be authorized, rate-limited and clearly distinguished from scheduled execution.

## 5. Initial domain concepts

### Health check

A named, uniquely identified operation that reports the state of one capability, such as database connectivity or storage writability. Checks should be small, deterministic, configurable and independently testable.

### Check result

A normalized result containing at minimum:

- Stable check identifier.
- Status: `healthy`, `warning`, `failed` or `unknown`.
- Human-readable summary.
- Timestamp/duration where available.
- Safe structured metadata.

Do not persist arbitrary exception messages or secrets by default.

### Signal

A normalized event from a source such as a failed job, exception, scheduler heartbeat or third-party adapter. Signals should carry a source, occurrence time, severity/category and redacted context.

### Incident

A trackable operational problem created or updated from one or more failing results/signals. Repeated occurrences with the same stable fingerprint should update an existing active incident rather than creating unlimited duplicates.

Suggested lifecycle:

```text
open ──> acknowledged ──> resolved
  ▲             │             │
  └─────────────┴── reopened ─┘
```

The exact transition rules, actor attribution and audit events must be covered by tests before release.

## 6. Persistence boundaries

Use Core-owned models/migrations for check runs, incidents and incident events when persistence is introduced. Keep the schema minimal and index the fields used for status filtering, time-range queries and fingerprint lookup.

Recommended principles:

- Store normalized summaries and allowlisted metadata, not full log records.
- Apply configurable retention and pruning.
- Use database transactions for incident state changes and event history.
- Avoid storing secrets, authorization headers, cookies, full request bodies or SQL bindings.
- Keep model/table naming configurable only when there is a real integration need; avoid premature configurability.

## 7. Integration strategy

| Tool | Intended relationship |
|---|---|
| Spatie Laravel Health | Optional adapter for importing or displaying existing health checks; do not require it for native checks. |
| Laravel Horizon | Optional queue/workload signals for Horizon-managed queues. |
| Laravel Pulse | Optional links or selected operational signals; do not recreate Pulse analytics. |
| Laravel Telescope | Optional diagnostic deep-links for authorized developers; do not copy sensitive Telescope payloads. |
| Laravel Notifications | Preferred Laravel-native delivery mechanism for incident notifications. |
| Laravel scheduler and events | Native mechanisms for scheduled checks and event-based collection. |

Verify package APIs and version constraints when implementing each adapter. Avoid reaching into undocumented internals.

## 8. Central-ready boundary

Central monitoring is not part of the local MVP. Design Core so a future reporter can export a versioned, redacted snapshot without coupling check execution or incident rules to a hosted endpoint.

Future boundary responsibilities:

- Produce a schema-versioned health/incident summary.
- Redact and minimize data before export.
- Authenticate the receiving installation.
- Retry safely with bounded backoff and idempotency.
- Allow reporting to be disabled independently.
- Never require the central service for local monitoring to work.

Do not implement a network client, remote command execution or central database in the MVP.

## 9. Reliability and performance

- Each check must have a documented timeout or bounded operation.
- A check failure must not crash the runner or host request lifecycle.
- Avoid unbounded queue, log or event payload collection.
- Add indexes for common dashboard queries.
- Paginate incident and history views.
- Prune retained data in bounded batches.
- Make manual execution rate-limited and permission-controlled.
- Avoid running checks on every Filament page load.

## 10. Security and authorization

See [Security Model](SECURITY-MODEL.md). At minimum:

- Deny access unless a user is authorized.
- Separate view, acknowledge, resolve and run-check capabilities where useful.
- Redact before persistence, notification and export.
- Do not expose raw exception messages to general administrators.
- Do not provide arbitrary shell execution or unrestricted internal URL checks.
- Audit incident state changes and any future remediation action.
