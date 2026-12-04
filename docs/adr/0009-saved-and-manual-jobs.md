# 0009. Saved and Manual Jobs

- Status: Accepted
- Date: 2026-12-03 (revised the same day, before implementation was committed, with the engineering owner's approval: provider-independent saving endpoint)
- Amends: ADR 0008, "Storage and caching restrictions", only to allow provider snapshots of saved jobs

## Context

Users need a list of jobs they are interested in: jobs found through the job provider, and jobs found elsewhere and entered by hand. Suitability assessment and application tracking, the next MVP features, read these jobs and need stable data such as salary, location, contract type and working hours.

ADR 0008 forbids storing provider data and requires a new decision before jobs are saved. Reed's published website terms permit copying material from the website for private or domestic purposes and prohibit commercial or business use. They do not specifically address storing or retaining data obtained through the Jobseeker API, and no API-specific terms have been found. The engineering owner has decided (2026-12-03) to store snapshots of saved Reed jobs for the user's own personal job search, relying on the private-use permission and accepting that API-specific permission is unconfirmed.

## Decision

### One saved-jobs capability for both sources

- A saved job belongs to one user and has a source: `manual` or a provider (`reed`). Both sources share the `saved_jobs` table and one API.
- `SavedJob` is a domain entity in `Domain/Jobs`, with a `JobSource` enum. Its invariants: a non-empty title; a salary minimum not above its maximum; only absolute https URLs; text within length limits.
- The capability stays `Jobs` in the backend (ADR 0008). In the SPA it is the `saved-jobs` feature, separate from the read-only search feature.

### Manual jobs

Manual jobs are created, edited and deleted by the user through the API and validated by Form Requests. They have no provider job id and no snapshot timestamp. They are the user's own data and are not restricted.

### Provider snapshots

- Saving a provider job stores a snapshot: the normalised fields of the application's `JobDetailDto`, never the raw provider payload. It records the provider job id and the time the snapshot was captured.
- Salary amounts, currency, period and annual amounts are stored exactly as the DTO carries them, including nulls. Nothing missing is inferred, converted or defaulted.
- The client sends only the source and the provider job id. The backend fetches the job from that source's provider and stores what the provider returned, so content attributed to a provider never comes from the browser.
- A snapshot is read-only: it is not refreshed from the provider and cannot be edited (`PUT` returns `409`). Users can delete it. The SPA shows the source, the capture date and the link to the original listing.
- Saving checks, in order: authentication, the job routes' per-user rate limit (ADR 0008), job id validation, and whether the user has already saved the job (`409`). Only then is the provider called, so duplicate saves do not use provider quota.
- A unique index on `(user_id, source, provider_job_id)` remains the guard against concurrent saves; a violation is also returned as `409`.
- A provider job that no longer exists returns `404`. Other provider failures behave as in ADR 0008 (`503` or `502`, generic messages).

### Several providers

Reed is the only provider today, but the saved-jobs API and use cases do not assume it:

- A provider job is identified by its source and its provider job id together, because ids from different providers can coincide.
- Each `JobProviderContract` implementation reports its source. The application's `JobProviderRegistry` returns the provider for a source.
- Adding a provider means adding its adapter and registering it, and also extending the closed source vocabulary: a new `JobSource` case, its display name in the saved-job resources, and a migration that replaces the `saved_jobs_source_valid` constraint. Registering an adapter alone is not enough. The use cases, routes and SPA do not change.
- Request validation accepts only the sources of registered providers; `manual` and unknown sources are rejected with `422`.
- Job search and job detail responses include the job's `source`, which the SPA sends back unchanged when saving. Search itself stays single-provider (ADR 0008); searching several providers at once needs its own decision.

### API

`GET /api/saved-jobs` (paginated), `POST /api/saved-jobs` (manual), `POST /api/saved-jobs/imports` (`source` and `job_id`), `GET /api/saved-jobs/{id}`, `PUT /api/saved-jobs/{id}` (manual only) and `DELETE /api/saved-jobs/{id}` (`204`). All require authentication. Every query is scoped to the authenticated user, and another user's job returns `404`, so its existence is not disclosed.

### Persistence

The `saved_jobs` table has a foreign key to `users` with cascading delete and named `CHECK` constraints for `source`, `contract_type`, `working_hours` and `salary_period` (ADR 0004). Another `CHECK` requires a provider row to have a provider job id and a capture time, and a `manual` row to have neither (nor an application URL). The unique index on `(user_id, source, provider_job_id)` applies per provider.

### Unchanged from ADR 0008

Search results and job details are still not written to the database, the Laravel cache or browser storage, and responses keep `Cache-Control: no-store, private`. Snapshots of saved jobs are the only provider data this decision allows to be stored.

## Rationale

- Snapshots give suitability and application tracking stable input, and keep a saved job after its listing expires.
- Fetching provider content on the server keeps the provider attribution trustworthy.
- A single table keeps listing, suitability and tracking independent of where a job came from.

## Alternatives considered

- **Store only a reference and fetch details on every view:** uses provider quota on every view, loses jobs when listings expire, and gives suitability no stable input.
- **Manual jobs only:** avoids storing provider data, but users would have to copy each provider job by hand.
- **Client-supplied snapshot:** rejected, because the browser could store arbitrary content attributed to the provider.
- **A provider-specific endpoint such as `POST /api/saved-jobs/reed`:** rejected by the engineering owner, because it puts provider terminology in the public API and would need a new endpoint and SPA change for every provider.
- **Restricting snapshots to the test environment until API permissions are confirmed:** considered and rejected by the engineering owner, because saving provider jobs is core to the personal job search.

## Consequences and trade-offs

- **Accepted risk:** Reed's storage and retention permissions for API data are unconfirmed; snapshots rely on the website terms' private-use permission. If Reed's API terms are found to prohibit storage, snapshots must be removed or restricted through an amending decision.
- This decision is approved on the basis that CareerHub is a private, personal job-search application. Any commercial or business use, any public service, and any transmission of provider content to an external AI provider must be reviewed separately and needs a new decision.
- Real provider data is never committed to the repository or used in public demonstrations, test fixtures or mock responses (ADR 0006).
- Snapshots can become out of date; the capture date and the link to the original listing make that visible.
