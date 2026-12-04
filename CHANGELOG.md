# Changelog

All notable changes to this project will be documented in this file.

The format is based on [Keep a Changelog](https://keepachangelog.com/en/1.1.0/).

## [0.1.0-beta.1] - 2026-12-04

### Added
- **Core Engine (`yusuf-saif/laravel-ops-core`)**:
  - `HealthCheck` contract, `HasTimeout`, `HealthStatus` enum, immutable `CheckResult` DTO, `HealthCheckRegistry` with strict duplicate-ID policy, and `HealthCheckRunner` with `pcntl_alarm` & wall-clock timeout isolation.
  - `MetadataRedactor` for recursive secret key redaction and string truncation.
  - Native checks: `DatabaseCheck`, `CacheCheck`, `StorageCheck`, `QueueBacklogCheck`, `SchedulerHeartbeatCheck`.
  - Opt-in signal collectors: `FailedJobCollector`, `ExceptionCollector`.
  - Artisan commands: `ops:check`, `ops:heartbeat`, `ops:prune`.
  - Incident engine: `ops_incidents` & `ops_incident_events`, `FingerprintGenerator`, `IncidentManager` lifecycle state machine, and `NotificationDispatcher` with severity-based routing and cooldown throttling.
  - Optional zero-hard-dependency adapters for Spatie Laravel Health, Laravel Horizon, Laravel Pulse, and Laravel Telescope.
- **Filament UI Adapter (`yusuf-saif/filament-ops`)**:
  - `FilamentOpsPlugin` with default-deny Gate/closure authorization.
  - `SystemHealthPage`, `HealthChecksPage`, `IncidentResource`, and dashboard widgets (`OpsHealthOverviewWidget`, `LatestCheckRunsWidget`, `ActiveIncidentsWidget`).
