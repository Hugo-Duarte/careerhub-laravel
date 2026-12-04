# 0008. External Job Provider Integration

- Status: Accepted; amended by [0009](0009-saved-and-manual-jobs.md) ("Storage and caching restrictions": snapshots of saved jobs)
- Date: 2026-12-02 (consolidated pre-MVP baseline)
- Consolidates: former ADR 0018 (2026-12-02)

## Context

Signed-in users need to search for jobs and read job details inside CareerHub. Reed's Jobseeker API is the approved provider. Its public documentation lists endpoints, Basic authentication with the key as username, search parameters, a 100-result page limit and response fields in prose only. It does not document JSON keys, date formats, whether descriptions are HTML, enum literals, error codes, rate limits or terms of use. Provider data is untrusted. Persistence, saved jobs, suitability and AI are out of scope for this decision.

## Decision

### Provider-independent boundary

- The capability is named `Jobs` in both applications.
- Application defines `JobProviderContract` (`search(criteria, offset, limit)`, `find(jobId)`), job DTOs and failure exceptions extending `JobProviderException`. Use cases depend only on these.
- Domain adds only the `SalaryPeriod` enum and shares `ContractType` and `WorkingHours` with profiles. There are no job entities: the data is read-only and has no business rules yet.

### Reed adapter and response mapping

- `Infrastructure/Integrations/Reed/JobProvider` uses Laravel's HTTP client, with `Mappers/JobMapper` converting Reed payloads into application DTOs. Reed terminology (`resultsToSkip`, `temp`, `dd/mm/yyyy` dates, `salaryType` strings, the "blank job") stays in this namespace.
- Mapping is defensive: a missing or malformed id, title or result list is an invalid response; optional fields that are missing or malformed become null. Missing currency, salary period or annual amounts are never inferred. HTML descriptions and text are converted to plain text; only absolute https URLs are kept.
- Reed answers an unknown job id with `400 {"message": "The request is invalid."}`; only that exact response is treated as not found, and any other `400` is an invalid response. The documented "blank job" is treated as not found only when both `jobId` and `jobTitle` are present, the id is 0 or null and the title is empty or null; any other incomplete details response is invalid.

### Backend-only credentials

- The API key (`REED_API_KEY`) stays server-side and is never sent to the browser, logged or included in responses.
- The base URL is fixed to `https://www.reed.co.uk/api/1.0`. A configured `REED_API_BASE_URL` is honoured only in the `testing` environment and only for a loopback host, for the full-stack stub; any other value is refused.

### Input validation

- Search criteria are validated by a Form Request before reaching the provider: at least one of keywords or location is required, every filter has explicit bounds, and integers are validated as digit-only strings before being cast into typed DTO values. The Form Request and its tests define the field-level rules.
- Job ids are checked against a strict pattern before any request is made.
- Results are paginated at 25 per page, with at most 100 pages per search.

### Failure handling and rate limiting

- 10 s timeout, 5 s connect timeout, redirects disabled, and no automatic retries in the backend, including after a provider `429`.
- Provider timeouts, connection failures, `5xx`, `429`, rejected credentials, a missing key and an untrusted base URL return `503` with a generic message, with the provider's `Retry-After` forwarded when it is a plain number of seconds. Malformed responses, redirects and other unexpected statuses return `502`.
- Provider bodies, statuses and credentials never reach the client. The adapter logs the operation and status only, and these exceptions are not reported again by the exception handler.
- Job routes require authentication and are limited to 30 requests per minute per user.
- In the SPA, a job query is retried automatically at most once, only after a `503` that carries a `Retry-After` of at most 30 seconds, and only after waiting that long. Other failures are left to the user, and the search and retry actions stay disabled until a `Retry-After` period has passed.

### Untrusted job content

Provider text is rendered as React text, never as HTML. External links are rendered only for https URLs, with `rel="noopener noreferrer nofollow"`.

### Storage and caching restrictions

Reed data is not written to the database, the Laravel cache or browser storage. The one exception is the snapshot stored when a user saves a job, allowed by [ADR 0009](0009-saved-and-manual-jobs.md#provider-snapshots); search results and job details remain unstored. The SPA holds results only in the in-memory React Query cache, which is cleared on logout and on any `401` (ADR 0005). Responses keep `Cache-Control: no-store, private`.

### Provider attribution

Job details include `source_name` and the listing URL, and the SPA links to the original listing. CareerHub states that it is independent of Reed.

### Testing

Backend tests use `Http::fake()` with fictional Reed-shaped mock responses; the frontend uses MSW and mocked Playwright routes; the full-stack suite runs the real adapter against a local stub server. No test calls Reed (ADR 0006).

## Rationale

- A provider-independent contract keeps Reed's undocumented and untrusted formats inside one adapter, so other providers can be added later without changing use cases.
- Generic errors, a per-user throttle, a page cap and limited client retries protect the shared provider key and avoid leaking provider details.
- Not storing provider data avoids depending on storage permissions that have not been confirmed.

## Consequences and trade-offs

- Search and details response formats were confirmed against owner-supplied samples, which are not stored in the repository. The `400` response for an unknown job was reported by the owner; its HTTP status is assumed. The blank job and the other provider error statuses remain assumptions until checked. If they differ, only the Reed mapper and its mock responses change.
- Reed repeats the listing URL as `externalUrl` for jobs applied for on Reed, so that case is not shown as an external application.
- Reed's application counts are not exposed: a sample details response reported `applicationCount: 0` for a job whose search result showed 28 applications. Showing a count needs a reliable source first.
- **Outstanding:** Reed's terms of use, rate limits and data-handling rules are not published on the developer page and must be confirmed by the engineering owner before live use. Until then, the no-storage decision stands, apart from the saved-job snapshots accepted in ADR 0009.
- Saving jobs or caching results later needs a new decision covering storage permissions. ADR 0009 is that decision for saved jobs; caching results still needs one.
- The per-user throttle and the page cap limit load on the shared provider key, at the cost of not exposing more than 2,500 results per search.
