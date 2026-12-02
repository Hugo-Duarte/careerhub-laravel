# Architecture Decision Records

One file per decision, numbered sequentially (`NNNN-short-title.md`). Accepted records are not rewritten; a change of direction is a new ADR that supersedes the old one.

| ADR                                                   | Title                                                         | Status   |
| ----------------------------------------------------- | ------------------------------------------------------------- | -------- |
| [0001](0001-record-architecture-decisions.md)         | Record architecture decisions                                 | Accepted |
| [0002](0002-api-only-backend-and-independent-spa.md)  | API-only Laravel backend and independent React SPA            | Accepted |
| [0003](0003-clean-architecture-layering.md)           | Clean Architecture layering in the backend                    | Accepted |
| [0004](0004-postgresql-18-with-pgvector-in-docker.md) | PostgreSQL 18 with pgvector in Docker for local development   | Accepted |
| [0005](0005-dedicated-test-database-and-guard.md)     | Dedicated test database protected by a bootstrap guard        | Accepted |
| [0006](0006-sanctum-spa-cookie-authentication.md)     | Sanctum SPA cookie authentication via a same-origin dev proxy | Accepted |
| [0007](0007-frontend-stack.md)                        | Frontend stack                                                | Accepted |
| [0008](0008-testing-strategy-and-ci.md)               | Testing strategy and CI                                       | Accepted |
| [0009](0009-dependency-versions-and-lockfiles.md)     | Dependency versions and lockfiles                             | Accepted |
| [0010](0010-frontend-feature-based-architecture.md)   | Frontend feature-based architecture                           | Accepted |
| [0011](0011-mvp-authentication.md)                    | MVP authentication                                            | Accepted |
| [0012](0012-production-configuration-guard.md)        | Production configuration guard and private response handling  | Accepted |
| [0013](0013-professional-profile.md)                  | Professional profile                                          | Accepted |
| [0014](0014-login-rate-limit-reset-on-success.md)     | Reset the per-email login limit after a successful sign-in    | Accepted |

ADR 0010 supersedes only the frontend directory conventions of ADR 0007 and the API client location in ADR 0006; their other decisions remain in force.
