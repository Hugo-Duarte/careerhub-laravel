# 0001. Record architecture decisions

- Status: Accepted; amended by [ADR 0016](0016-architecture-governance-and-agent-compliance.md) (ADR lifecycle)
- Date: 2026-12-01

## Context

CareerHub is built in a short MVP timebox with AI-assisted delivery. The engineering owner keeps responsibility for architectural decisions and needs a durable, reviewable record of what was approved and why.

## Decision

Record each significant architectural decision as an individual Markdown ADR under `docs/adr/`, numbered sequentially, with Context, Decision and Consequences sections. Accepted ADRs are not rewritten; a superseding decision gets a new ADR that references the old one.

## Consequences

- Decisions are reviewed in pull requests alongside the code they affect.
- Contributors and Claude Code read the ADRs before proposing changes.
