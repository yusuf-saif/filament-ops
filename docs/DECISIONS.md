# Technical Decision Record

This document records decisions that shape the product. Change a decision through a pull request that explains the reason, alternatives and migration impact.

## Accepted decisions

### DEC-001 — MIT license

**Decision:** Release the open-source packages under the MIT license.

**Reason:** A permissive license lowers adoption friction for Laravel agencies and product teams. Confirm copyright holder details in `LICENSE` before public release.

### DEC-002 — Monorepo with separate Composer packages

**Decision:** Maintain Core and Filament packages in one repository, each with its own Composer manifest.

**Reason:** Shared development and coordinated releases, while allowing the monitoring engine to be installed without Filament.

### DEC-003 — Native checks first, optional Spatie adapter

**Decision:** Build a small native check foundation first. Integrate Spatie Laravel Health optionally rather than making it a required dependency.

**Reason:** A first-party experience should work out of the box, while existing users can reuse their current checks.

### DEC-004 — Filament 4 and 5 initial UI target

**Decision:** Target Filament 4 and 5 for the first UI release.

**Reason:** Support both current application cohorts if the maintenance and CI burden remains manageable. Verify compatibility with a real CI matrix; do not infer compatibility from Composer constraints alone.

### DEC-005 — Central monitoring after the local MVP

**Decision:** Keep a future reporting boundary in mind from day one, but build local monitoring and incident management first.

**Reason:** The local product must be useful and reliable without a hosted dependency. Central reporting should be justified by actual usage and beta feedback.

### DEC-006 — Core has no Filament dependency

**Decision:** The Core package must not depend on or reference Filament classes.

**Reason:** Core should be usable in console-only applications, APIs and other admin interfaces.

### DEC-007 — Scheduled checks, persisted dashboard state

**Decision:** Health checks run through scheduled/background execution. Dashboard pages read persisted results by default.

**Reason:** Avoid slow or side-effect-heavy checks during ordinary admin page rendering.

## Open decisions

Do not silently guess these. Resolve them before the relevant implementation or release:

- Final Composer vendor and PHP namespace (currently scaffold placeholders remain).
- Final public product/package naming and trademark/package-name availability.
- Exact PHP and Laravel support matrix for the first release.
- Whether the persistence layer uses the host application's default database connection only or supports a dedicated connection.
- Exact incident severity model and lifecycle transition rules.
- Whether queue and scheduler checks are included in the first public MVP or follow database/cache/storage checks.
- Exact test framework/tooling versions and CI matrix.
- Notification defaults and throttling policy.

## How to add a decision

Use this format:

```markdown
### DEC-008 — Short title

**Status:** Proposed | Accepted | Superseded

**Context:** What problem are we deciding?

**Decision:** What are we choosing?

**Alternatives:** What else did we consider?

**Consequences:** What becomes easier, harder or constrained?
```
