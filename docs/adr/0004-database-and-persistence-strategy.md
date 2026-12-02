# 0004. Database and Persistence Strategy

- Status: Accepted
- Date: 2026-12-02 (consolidated pre-MVP baseline)
- Consolidates: former ADR 0004 (2026-12-01) and the enum persistence decision of former ADR 0013 (2026-12-02)

## Context

CareerHub needs a relational database for profiles and the remaining MVP features, with vector search available for planned AI features. Local infrastructure runs in Docker, while Laravel and React run on the host.

## Decision

- **PostgreSQL 18** is the database. Locally, `docker-compose.yml` runs `pgvector/pgvector:0.8.7-pg18` (exact tag).
- The port is published on **loopback only**: `127.0.0.1:${POSTGRES_PORT:-5432}:5432`.
- Data persists in the named volume `pgdata` mounted at `/var/lib/postgresql`. PostgreSQL 18 images keep `PGDATA` at `/var/lib/postgresql/18/docker`; the pre-18 mount point `/var/lib/postgresql/data` is incorrect for 18+.
- Credentials come from the git-ignored root `.env`, with placeholders in `.env.example`.
- Separate `careerhub` and `careerhub_test` databases. `docker/postgres/init/01-create-test-database.sh` creates `careerhub_test` on first initialisation of an empty volume. Test isolation is defined in ADR 0006.
- **pgvector is available but not enabled.** The `vector` extension is enabled only when AI features are scheduled; no embeddings or vector search exist.
- **Schema changes are Laravel migrations.** Tables are added with the features that need them, not speculatively.
- **Integrity is enforced in the database** as well as in the domain: foreign keys, unique indexes and named `CHECK` constraints. Transactions are used where a write spans several rows or tables.
- **Fixed value sets are PHP backed enums stored as strings**, guarded by named `CHECK` constraints (jsonb `<@` containment for arrays). Adding a value is a migration that replaces the constraint.
- Eloquent models and queries stay in Infrastructure (ADR 0002).

## Rationale

- PostgreSQL with pgvector was approved as the project database at the outset. The data model relies on its constraints, jsonb support and transactions, and pgvector keeps a future vector-search option inside the same database.
- Loopback binding keeps the development database off the local network.
- `CHECK` constraints keep enum changes to an ordinary migration.

## Alternatives considered

- **Native PostgreSQL `ENUM` types:** not used; string columns with named `CHECK` constraints are changed by replacing the constraint.

## Consequences and trade-offs

- The database is not reachable from the LAN.
- If the volume already exists without `careerhub_test`, the test database must be created manually; recreating the volume is destructive and needs approval.
