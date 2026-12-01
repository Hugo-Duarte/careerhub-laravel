# 0004. PostgreSQL 18 with pgvector in Docker for local development

- Status: Accepted
- Date: 2026-12-01

## Context

PostgreSQL with pgvector is the approved database; local infrastructure runs in Docker.

## Decision

- `docker-compose.yml` runs `pgvector/pgvector:0.8.7-pg18` (exact tag).
- The port is published on loopback only: `127.0.0.1:${POSTGRES_PORT:-5432}:5432`.
- Data persists in the named volume `pgdata` mounted at `/var/lib/postgresql`. PostgreSQL 18 images keep `PGDATA` at `/var/lib/postgresql/18/docker`; the pre-18 mount point `/var/lib/postgresql/data` is incorrect for 18+.
- Credentials come from the git-ignored root `.env` (placeholders in `.env.example`).
- `docker/postgres/init/01-create-test-database.sh` creates `careerhub_test` on first initialisation of an empty volume.
- The `vector` extension is available but is not enabled until AI features are scheduled.

## Consequences

- The database is not reachable from the LAN.
- If the volume already exists without `careerhub_test`, the test database must be created manually (recreating the volume is destructive and needs approval).
