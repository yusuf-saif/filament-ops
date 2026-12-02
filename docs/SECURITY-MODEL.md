# Security Model

## 1. Security objective

Filament Ops runs inside the application it monitors. It therefore has access to operational state and may display information about infrastructure failures. The package must minimize the chance that this information becomes a new source of compromise or data exposure.

## 2. Data minimization

Collect only what is needed to identify and investigate an operational issue.

Do not store by default:

- Passwords, API keys, bearer tokens or authorization headers.
- Session cookies or session contents.
- Full HTTP request/response bodies.
- Full SQL statements with bound values.
- Uploaded files or personal/customer records.
- Arbitrary environment variable values.
- Unredacted exception context.

Prefer allowlisted metadata fields and redact sensitive keys before persistence, notification or future export. Redaction must happen before data leaves the process that collected it.

## 3. Authorization

The Filament adapter must integrate with the host application's authorization model. Define separate abilities where appropriate, such as:

- View operational overview.
- View detailed check results.
- View incident details.
- Acknowledge incidents.
- Resolve/reopen incidents.
- Trigger a manual check run.
- Manage monitoring configuration.

Default to deny when authorization is not configured or cannot be evaluated. Do not assume that access to a Filament panel automatically grants access to every operational action.

## 4. Safe execution

- Apply timeouts and bounded work to checks.
- Never execute arbitrary shell commands from user-configurable input.
- Do not expose arbitrary PHP callbacks through an untrusted admin interface.
- Do not permit unrestricted internal URL checks; future URL monitoring must mitigate SSRF, redirects, DNS rebinding and private-network access.
- Use temporary keys/files for cache and storage probes and clean them up.
- Avoid destructive actions in the MVP.

## 5. Incident actions and auditability

Acknowledge, resolve and reopen actions must be authorized and recorded with actor, timestamp and state transition. Future remediation actions require explicit permission, confirmation, a narrow allowlist, audit history and safe failure behaviour. No automatic destructive recovery is in scope for the MVP.

## 6. Notifications and central reporting

Notifications should contain concise, redacted summaries and links back to the authenticated application. Do not include secrets or full diagnostic payloads.

Central reporting is disabled and deferred. When implemented, it must be opt-in, authenticated, encrypted in transit, versioned, redacted, retry-safe and independently disableable. A central service outage must not disable local monitoring.

## 7. Retention and access

Provide configurable retention for stored check history and incident events. Pruning should be bounded and should not delete active incidents unexpectedly. Document which roles can access diagnostic details and how operators can remove retained data.

## 8. Security review checklist

- [ ] Sensitive keys and values are redacted before persistence.
- [ ] UI pages, widgets and actions enforce authorization.
- [ ] Manual check execution is rate-limited and bounded.
- [ ] Check implementations cannot block normal application requests.
- [ ] Notifications contain no secrets or unnecessary personal data.
- [ ] Retention and pruning behaviour is tested.
- [ ] No arbitrary shell execution or unsafe URL probing exists.
- [ ] Dependencies and CI workflow permissions are reviewed.
