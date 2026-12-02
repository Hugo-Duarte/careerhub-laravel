# Architecture Decision Records

One file per decision, numbered sequentially (`NNNN-short-title.md`). Statuses are `Proposed`, `Accepted`, `Amended by NNNN` and `Superseded by NNNN`. The body of an accepted record is never rewritten; a change of direction is a new ADR, and only the status line of the record it amends or supersedes is annotated (ADR 0016).

| ADR                                                          | Title                                                         | Status                                     |
| ------------------------------------------------------------ | ------------------------------------------------------------- | ------------------------------------------ |
| [0001](0001-record-architecture-decisions.md)                | Record architecture decisions                                 | Accepted; amended by 0016                  |
| [0002](0002-api-only-backend-and-independent-spa.md)         | API-only Laravel backend and independent React SPA            | Accepted                                   |
| [0003](0003-clean-architecture-layering.md)                  | Clean Architecture layering in the backend                    | Accepted; amended by 0015, 0017, 0019      |
| [0004](0004-postgresql-18-with-pgvector-in-docker.md)        | PostgreSQL 18 with pgvector in Docker for local development   | Accepted                                   |
| [0005](0005-dedicated-test-database-and-guard.md)            | Dedicated test database protected by a bootstrap guard        | Accepted                                   |
| [0006](0006-sanctum-spa-cookie-authentication.md)            | Sanctum SPA cookie authentication via a same-origin dev proxy | Accepted; superseded in part by 0010, 0011 |
| [0007](0007-frontend-stack.md)                               | Frontend stack                                                | Accepted; superseded in part by 0010       |
| [0008](0008-testing-strategy-and-ci.md)                      | Testing strategy and CI                                       | Accepted                                   |
| [0009](0009-dependency-versions-and-lockfiles.md)            | Dependency versions and lockfiles                             | Accepted                                   |
| [0010](0010-frontend-feature-based-architecture.md)          | Frontend feature-based architecture                           | Accepted                                   |
| [0011](0011-mvp-authentication.md)                           | MVP authentication                                            | Accepted; amended by 0014, 0015, 0017      |
| [0012](0012-production-configuration-guard.md)               | Production configuration guard and private response handling  | Accepted                                   |
| [0013](0013-professional-profile.md)                         | Professional profile                                          | Accepted                                   |
| [0014](0014-login-rate-limit-reset-on-success.md)            | Reset the per-email login limit after a successful sign-in    | Accepted                                   |
| [0015](0015-contract-and-implementation-naming.md)           | Contract and implementation naming                            | Accepted                                   |
| [0016](0016-architecture-governance-and-agent-compliance.md) | Architecture governance and agent compliance                  | Accepted; amended by 0019                  |
| [0017](0017-class-naming-conventions.md)                     | Class naming conventions                                      | Accepted                                   |
| [0018](0018-job-search-through-an-external-provider.md)      | Job search through an external provider                       | Accepted                                   |
| [0019](0019-laravel-first-clean-architecture.md)             | Laravel-first Clean Architecture                              | Accepted                                   |

The status line of each record states exactly which parts are amended or superseded.
