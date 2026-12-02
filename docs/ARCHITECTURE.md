# Architecture

## Package boundaries

### `laravel-ops-core`

Framework-level monitoring capabilities. It must not depend on Filament.

Responsibilities:
- Health check contracts and result types.
- Check registration and execution.
- Collectors for Laravel events.
- Persistence and incident lifecycle (to be implemented).
- Optional integration adapters.
- Future reporting/transport abstractions for Central.

### `filament-ops`

Filament panel integration only.

Responsibilities:
- Panel plugin registration.
- Dashboard pages and widgets.
- Incident and check management UI.
- Authorization integration.
- Filament-version-specific presentation adapters, if required.

## Execution model

Health checks should run through scheduled Artisan commands or queued/background execution, never synchronously on ordinary page requests by default.

Event-driven collectors should listen to relevant Laravel events and normalize them into internal signals.

## Central-ready boundary

Central reporting is future work. When implemented, Core should publish normalized, redacted health summaries through a transport contract. The monitoring engine must not depend directly on HTTP transport or a hosted service.

## Reliability and security principles

- Failures in monitoring must not take down the monitored application.
- Bound execution time and payload sizes.
- Redact sensitive values before persistence or transmission.
- Make destructive or potentially duplicate-producing actions explicit and authorized.
- Keep central reporting opt-in.
