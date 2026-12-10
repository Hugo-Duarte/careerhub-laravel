# Architecture Decision Records

Architecture decision records (ADRs) capture CareerHub's significant architectural decisions and the reasons for them. Conventions and day-to-day technical guidance live in [`docs/ARCHITECTURE.md`](../ARCHITECTURE.md); the rules for the AI coding agent live in [`CLAUDE.md`](../../CLAUDE.md).

## Decisions

| ADR                                                      | Title                                    | Status                    |
| -------------------------------------------------------- | ---------------------------------------- | ------------------------- |
| [0001](0001-application-architecture.md)                 | Application Architecture                 | Accepted                  |
| [0002](0002-laravel-first-backend-architecture.md)       | Laravel-First Backend Architecture       | Accepted, amended by 0010 |
| [0003](0003-frontend-architecture.md)                    | Frontend Architecture                    | Accepted, amended by 0010 |
| [0004](0004-database-and-persistence-strategy.md)        | Database and Persistence Strategy        | Accepted                  |
| [0005](0005-authentication-and-security-architecture.md) | Authentication and Security Architecture | Accepted                  |
| [0006](0006-testing-and-continuous-integration.md)       | Testing and Continuous Integration       | Accepted                  |
| [0007](0007-professional-profile-data-architecture.md)   | Professional Profile Data Architecture   | Accepted                  |
| [0008](0008-external-job-provider-integration.md)        | External Job Provider Integration        | Accepted, amended by 0009 |
| [0009](0009-saved-and-manual-jobs.md)                    | Saved and Manual Jobs                    | Accepted                  |
| [0010](0010-proportionate-abstractions.md)               | Proportionate Abstractions               | Accepted                  |
| [0011](0011-deterministic-job-suitability.md)            | Deterministic Job Suitability            | Accepted                  |
| [0012](0012-application-tracking.md)                     | Application Tracking                     | Accepted                  |

### Consolidated pre-MVP baseline

ADRs 0001–0008 form the consolidated pre-MVP architectural baseline. Before the first MVP release, the engineering owner consolidated nineteen individual records (former ADRs 0001–0019, dated 1–2 December 2026) into this set; each record names the former ADRs it consolidates and their dates. The former records remain available in the Git history (`git log --diff-filter=D -- docs/adr` shows the commit that replaced them). ADR numbers in commit messages and pull requests made before the consolidation refer to the former set.

This consolidation was a specifically authorised, one-off restructuring before the first release. It is not a precedent for rewriting accepted decisions.

## Document authority

1. The engineering owner is the final decision authority for the project.
2. Accepted ADRs record the owner's architectural decisions and bind all work. Where a later ADR amends or supersedes an earlier one, the later ADR wins for the parts it names.
3. [`docs/ARCHITECTURE.md`](../ARCHITECTURE.md) describes conventions and summarises the architecture. Where it disagrees with an ADR, the ADR wins and the discrepancy is reported.
4. [`CLAUDE.md`](../../CLAUDE.md) governs how the coding agent works; it does not redefine architecture.
5. The [README](../../README.md) is informational, except for its verified commands.
6. Code is never the authority: code that contradicts an ADR is a defect or an unrecorded decision, and is reported.

An instruction that conflicts with an accepted ADR is a request to change that decision: the conflict is raised and a change is proposed to the owner. Conflicts between ADRs stop the affected work until the owner decides.

## When an ADR is required

Create an ADR when a decision introduces or materially changes:

- system architecture;
- core technology or platform choices;
- architectural dependency boundaries;
- persistence or data architecture;
- authentication or security architecture;
- external integration architecture;
- significant non-functional requirements;
- long-term architectural constraints or trade-offs.

## When an ADR is not required

Class, method and directory naming, coding style, framework helper selection, test data terminology, routine dependency updates, routine implementation techniques, behaviour-preserving refactoring and minor documentation corrections do not need an ADR. Record them in the relevant convention in [`docs/ARCHITECTURE.md`](../ARCHITECTURE.md) or in the pull request.

## Lifecycle

- Statuses: `Proposed`, `Accepted`, `Amended by NNNN`, `Superseded by NNNN`.
- A proposed decision becomes `Accepted` only with the engineering owner's approval.
- Accepted decisions remain authoritative until amended or superseded.
- Editorial corrections and clarifications may be made to an accepted ADR without a new ADR, provided they do not change the decision.
- A material change to an accepted decision must be explicitly approved and recorded through an amending or superseding ADR. The new ADR names the records and parts it changes, and their status lines are annotated accordingly.
- Significant historical decisions remain traceable through these records and the Git history.
- ADRs are not created solely to resolve documentation duplication or administrative inconsistencies.

## Format

One Markdown file per decision, numbered sequentially (`NNNN-short-title.md`), with the sections Status, Date, Context, Decision, Rationale, and Consequences and trade-offs, plus Alternatives considered where meaningful.
